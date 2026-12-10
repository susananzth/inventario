<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Application\Services;

use App\Modules\Fiscal\Application\DTOs\FiscalParty;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\FiscalPayloadLine;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Modules\Fiscal\Domain\Models\FiscalSetting;
use App\Shared\Application\DTOs\FiscalSaleData;
use App\Shared\Application\DTOs\FiscalSaleLine;
use App\Shared\Domain\ValueObjects\CustomerDocument;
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

    public function __construct(private AmountInWords $words) {}

    public function build(FiscalDocument $document, FiscalSaleData $sale, FiscalSetting $settings, string $ruc): FiscalPayload
    {
        $lines = array_values(array_filter($sale->lines, fn (FiscalSaleLine $line) => $line->lineAmount > 0));
        $grossAmounts = $this->distribute($sale->totalAmount, array_map(fn (FiscalSaleLine $l) => $l->lineAmount, $lines));
        $payloadLines = $this->lines($lines, $grossAmounts, $sale);

        $taxAmount = array_sum(array_map(fn (FiscalPayloadLine $l) => $l->taxAmount, $payloadLines));
        $taxedAmount = array_sum(array_map(fn (FiscalPayloadLine $l) => $l->baseAmount, $payloadLines));

        return new FiscalPayload(
            documentType: $document->document_type,
            series: $document->series,
            number: $document->number,
            issuedAt: $sale->issuedAt->setTimezone(new DateTimeZone(config('fiscal.timezone', 'America/Lima'))),
            currency: $sale->currency,
            emitter: new FiscalParty(
                docType: CustomerDocument::RUC,
                docNumber: $ruc,
                name: (string) $settings->legal_name,
                tradeName: $settings->trade_name,
                address: $settings->address,
                ubigeo: $settings->ubigeo,
                department: $settings->department,
                province: $settings->province,
                district: $settings->district,
            ),
            customer: new FiscalParty(
                docType: $document->customer_doc_type,
                docNumber: $document->customer_doc_number,
                name: $document->customer_name,
                address: $document->document_type === DocumentType::Factura ? $sale->customerAddress : null,
            ),
            lines: $payloadLines,
            taxedAmount: $taxedAmount,
            taxAmount: $taxAmount,
            totalAmount: $taxedAmount + $taxAmount,
            amountInWords: $this->words->format($taxedAmount + $taxAmount, $sale->currency),
            onCredit: $sale->onCredit,
            dueDate: $sale->dueDate,
        );
    }

    /**
     * @param  FiscalSaleLine[]  $lines
     * @param  int[]  $grossAmounts
     * @return FiscalPayloadLine[]
     */
    private function lines(array $lines, array $grossAmounts, FiscalSaleData $sale): array
    {
        $rate = $sale->taxRate;
        $bases = [];
        $taxes = [];

        foreach ($grossAmounts as $i => $gross) {
            $bases[$i] = (int) round($gross / (1 + $rate));
            $taxes[$i] = $gross - $bases[$i];
        }

        // La venta ya fijó su impuesto: el céntimo que falte o sobre lo absorbe la línea mayor.
        $residual = $sale->taxAmount - array_sum($taxes);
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
