<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

use App\Modules\Fiscal\Application\DTOs\FiscalParty;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\FiscalPayloadLine;
use App\Modules\Fiscal\Application\DTOs\FiscalReference;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Shared\Application\Contracts\ExchangeRateProvider;
use App\Shared\Application\DTOs\FiscalReturnData;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Application\DTOs\FiscalSaleLine;
use App\Shared\Domain\ValueObjects\CustomerDocument;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Convierte una venta en un comprobante cuyos montos cuadran al céntimo.
 *
 * El descuento global se reparte entre las líneas en proporción a su importe, el impuesto se
 * separa por línea y la diferencia de redondeo (un céntimo) va a la línea más grande, de modo
 * que la suma de las líneas es exactamente la cabecera y la cabecera es exactamente la venta.
 */
final readonly class PayloadBuilder
{
    public const string GENERIC_CUSTOMER = 'CLIENTES VARIOS';

    public function __construct(
        private AmountInWords $words,
        private ExchangeRateProvider $rates,
    ) {}

    /**
     * Comprobante de la venta, nota de crédito de una devolución o nota de débito escrita a mano.
     */
    public function build(
        FiscalDocument $document,
        FiscalSaleData $sale,
        FiscalSetting $settings,
        string $ruc,
        ?FiscalReturnData $return = null,
    ): FiscalPayload {
        [$lines, $total, $fixedTax, $issuedAt] = match (true) {
            $document->manual_lines !== null => [$this->manualLines($document), null, null, DateTimeImmutable::createFromInterface($document->issued_at)],
            $return !== null => [$return->lines, $this->returnedTotal($sale, $return), null, $return->issuedAt],
            default => [$sale->lines, $sale->totalAmount, $sale->taxAmount, $sale->issuedAt],
        };

        $lines = array_values(array_filter($lines, fn (FiscalSaleLine $line) => $line->lineAmount > 0));
        $weights = array_map(fn (FiscalSaleLine $l) => $l->lineAmount, $lines);
        $grossAmounts = $this->distribute($total ?? array_sum($weights), $weights);
        $payloadLines = $this->lines($lines, $grossAmounts, $sale->taxRate, $fixedTax);

        $taxAmount = array_sum(array_map(fn (FiscalPayloadLine $l) => $l->taxAmount, $payloadLines));
        $taxedAmount = array_sum(array_map(fn (FiscalPayloadLine $l) => $l->baseAmount, $payloadLines));
        $isNote = $document->document_type->isNote();

        return new FiscalPayload(
            documentType: $document->document_type,
            series: $document->series,
            number: $document->number,
            issuedAt: $issuedAt->setTimezone(new DateTimeZone(config('fiscal.timezone', 'America/Lima'))),
            currency: $sale->currency,
            emitter: $this->emitter($settings, $ruc),
            customer: new FiscalParty(
                docType: $document->customer_doc_type,
                docNumber: $document->customer_doc_number,
                name: $document->customer_name,
                address: $document->seriesPrefix() === 'F' ? $sale->customerAddress : null,
            ),
            lines: $payloadLines,
            taxedAmount: $taxedAmount,
            taxAmount: $taxAmount,
            totalAmount: $taxedAmount + $taxAmount,
            amountInWords: $this->words->format($taxedAmount + $taxAmount, $sale->currency),
            onCredit: ! $isNote && $sale->onCredit,
            dueDate: $isNote ? null : $sale->dueDate,
            reference: $isNote && $document->reference !== null ? new FiscalReference(
                documentType: $document->reference->document_type,
                series: $document->reference->series,
                number: $document->reference->number,
                reasonCode: (string) $document->note_reason_code,
                reason: (string) $document->note_reason,
            ) : null,
            exchangeRate: $sale->currency === 'PEN' ? null : $this->rates->rate($sale->currency, 'PEN', $issuedAt),
        );
    }

    public function emitter(FiscalSetting $settings, string $ruc): FiscalParty
    {
        return new FiscalParty(
            docType: CustomerDocument::RUC,
            docNumber: $ruc,
            name: (string) $settings->legal_name,
            tradeName: $settings->trade_name,
            address: $settings->address,
            ubigeo: $settings->ubigeo,
            department: $settings->department,
            province: $settings->province,
            district: $settings->district,
        );
    }

    /**
     * Lo devuelto vale lo que se reembolsó (Sales ya le aplicó el descuento de la venta); sin
     * ese dato, se aplica aquí la misma proporción.
     */
    private function returnedTotal(FiscalSaleData $sale, FiscalReturnData $return): int
    {
        if ($return->refundAmount !== null) {
            return $return->refundAmount;
        }

        $listed = array_sum(array_map(fn (FiscalSaleLine $l) => $l->lineAmount, $sale->lines));
        $returned = array_sum(array_map(fn (FiscalSaleLine $l) => $l->lineAmount, $return->lines));

        return $listed > 0 ? (int) round($returned * $sale->totalAmount / $listed) : 0;
    }

    /** @return FiscalSaleLine[] */
    private function manualLines(FiscalDocument $document): array
    {
        return array_map(
            fn (array $line, int $i) => new FiscalSaleLine('ND'.($i + 1), $line['description'], 1, (int) $line['amount']),
            $document->manual_lines ?? [],
            array_keys($document->manual_lines ?? []),
        );
    }

    /**
     * @param  FiscalSaleLine[]  $lines
     * @param  int[]  $grossAmounts
     * @return FiscalPayloadLine[]
     */
    private function lines(array $lines, array $grossAmounts, float $rate, ?int $fixedTax): array
    {
        $bases = [];
        $taxes = [];

        foreach ($grossAmounts as $i => $gross) {
            $bases[$i] = (int) round($gross / (1 + $rate));
            $taxes[$i] = $gross - $bases[$i];
        }

        // Si la venta ya fijó su impuesto, el céntimo que falte o sobre lo absorbe la línea mayor.
        $residual = $fixedTax !== null ? $fixedTax - array_sum($taxes) : 0;
        if ($residual !== 0 && $grossAmounts !== [] && abs($residual) <= count($grossAmounts)) {
            $largest = array_keys($grossAmounts, max($grossAmounts), true)[0];
            $taxes[$largest] += $residual;
            $bases[$largest] -= $residual;
        }

        $result = [];
        foreach ($lines as $i => $line) {
            $result[] = new FiscalPayloadLine(
                code: $line->code,
                description: $line->description,
                unitCode: $line->unitCode,
                quantity: $line->quantity,
                unitValue: round($bases[$i] / 100 / $line->quantity, 10),
                unitPrice: round($grossAmounts[$i] / 100 / $line->quantity, 10),
                baseAmount: $bases[$i],
                taxAmount: $taxes[$i],
                taxPercent: round($rate * 100, 2),
            );
        }

        return $result;
    }

    /**
     * Reparte un total entre pesos enteros sin perder céntimos (método del mayor resto).
     *
     * @param  int[]  $weights
     * @return int[]
     */
    private function distribute(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        if ($sum === 0) {
            return array_map(fn () => 0, $weights);
        }

        $shares = [];
        $remainders = [];
        foreach ($weights as $i => $weight) {
            $exact = $total * $weight / $sum;
            $shares[$i] = (int) floor($exact);
            $remainders[$i] = $exact - $shares[$i];
        }

        arsort($remainders);
        $left = $total - array_sum($shares);
        foreach (array_keys($remainders) as $i) {
            if ($left <= 0) {
                break;
            }
            $shares[$i]++;
            $left--;
        }

        return $shares;
    }
}
