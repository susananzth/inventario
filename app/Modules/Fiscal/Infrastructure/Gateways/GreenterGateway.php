<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Gateways;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalParty;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\DTOs\VoidingPayload;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use DateTime;
use DateTimeZone;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Response\SummaryResult;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\Document;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\Note;
use Greenter\Model\Sale\SaleDetail;
use Greenter\Model\Summary\Summary;
use Greenter\Model\Summary\SummaryDetail;
use Greenter\Model\Voided\Voided;
use Greenter\Model\Voided\VoidedDetail;
use Throwable;

/**
 * Emisión directa a SUNAT con Greenter (UBL 2.1, firma con el certificado de la empresa).
 */
final class GreenterGateway implements FiscalGateway
{
    /** Operación gravada onerosa (catálogo 07). */
    private const string TAXED = '10';

    public function send(FiscalPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        $xml = null;

        try {
            $see = GreenterFactory::create($credentials);
            $document = $this->toDocument($payload);
            $xml = $see->getXmlSigned($document);
            $result = $see->sendXml($document::class, $document->getName(), (string) $xml);
        } catch (Throwable $e) {
            return GatewayResult::retry('No se pudo conectar con SUNAT: '.$e->getMessage(), xml: $xml);
        }

        $hash = $this->digest($xml);

        if ($result === null || ! $result->isSuccess()) {
            return $this->fromError((string) $result?->getError()?->getCode(), (string) $result?->getError()?->getMessage(), $xml, $hash);
        }

        if (! $result instanceof BillResult || $result->getCdrResponse() === null) {
            return GatewayResult::retry('SUNAT no devolvió la constancia (CDR).', xml: $xml);
        }

        $cdr = $result->getCdrResponse();
        $code = (int) $cdr->getCode();
        $status = match (true) {
            $code === 0 => FiscalStatus::Accepted,
            $code >= 4000 => FiscalStatus::Observed,
            default => FiscalStatus::Rejected,
        };

        return new GatewayResult(
            status: $status,
            code: (string) $cdr->getCode(),
            description: $cdr->getDescription(),
            notes: array_values($cdr->getNotes() ?? []),
            xml: $xml,
            cdr: $result->getCdrZip() !== null ? base64_encode($result->getCdrZip()) : null,
            hash: $hash,
        );
    }

    public function void(VoidingPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        $xml = null;

        try {
            $see = GreenterFactory::create($credentials);
            $document = $this->toVoiding($payload);
            $xml = $see->getXmlSigned($document);
            $result = $see->sendXml($document::class, $document->getName(), (string) $xml);
        } catch (Throwable $e) {
            return GatewayResult::retry('No se pudo conectar con SUNAT: '.$e->getMessage(), xml: $xml);
        }

        if ($result === null || ! $result->isSuccess()) {
            return $this->fromError((string) $result?->getError()?->getCode(), (string) $result?->getError()?->getMessage(), $xml, null);
        }

        $ticket = $result instanceof SummaryResult ? $result->getTicket() : null;

        return $ticket === null
            ? GatewayResult::retry('SUNAT no devolvió el ticket de la baja.', xml: $xml)
            : new GatewayResult(FiscalStatus::Pending, null, 'Baja recibida, en proceso', [], $xml, ticket: $ticket);
    }

    public function voidStatus(VoidingPayload $payload, string $ticket, FiscalCredentials $credentials): GatewayResult
    {
        try {
            $result = GreenterFactory::create($credentials)->getStatus($ticket);
        } catch (Throwable $e) {
            return GatewayResult::retry('No se pudo consultar el ticket: '.$e->getMessage());
        }

        // 98: SUNAT todavía procesa la baja.
        if ($result->getCode() === '98') {
            return new GatewayResult(FiscalStatus::Pending, '98', 'En proceso');
        }

        if (! $result->isSuccess() || $result->getCdrResponse() === null) {
            return $this->fromError((string) $result->getError()?->getCode(), (string) $result->getError()?->getMessage(), null, null);
        }

        $cdr = $result->getCdrResponse();

        return new GatewayResult(
            status: $cdr->isAccepted() ? FiscalStatus::Accepted : FiscalStatus::Rejected,
            code: (string) $cdr->getCode(),
            description: $cdr->getDescription(),
            notes: array_values($cdr->getNotes() ?? []),
            cdr: $result->getCdrZip() !== null ? base64_encode($result->getCdrZip()) : null,
        );
    }

    /** RA para series F; RC con estado 3 (anulado) para series B. */
    public function toVoiding(VoidingPayload $payload): Voided|Summary
    {
        // Greenter pasa las fechas a la hora de Lima: se fijan a mediodía de ese día en Lima.
        $lima = new DateTimeZone(config('fiscal.timezone', 'America/Lima'));
        $issuedOn = new DateTime($payload->issuedOn->format('Y-m-d').' 12:00:00', $lima);
        $documentDate = new DateTime($payload->documentIssuedAt->setTimezone($lima)->format('Y-m-d').' 12:00:00', $lima);

        if ($payload->type === 'RA') {
            return (new Voided)
                ->setCorrelativo((string) $payload->sequence)
                ->setFecGeneracion($documentDate)
                ->setFecComunicacion($issuedOn)
                ->setCompany($this->company($payload->emitter))
                ->setDetails([(new VoidedDetail)
                    ->setTipoDoc($payload->documentType->value)
                    ->setSerie($payload->series)
                    ->setCorrelativo((string) $payload->number)
                    ->setDesMotivoBaja($payload->reason)]);
        }

        $detail = (new SummaryDetail)
            ->setTipoDoc($payload->documentType->value)
            ->setSerieNro($payload->series.'-'.$payload->number)
            ->setEstado('3')
            ->setClienteTipo($payload->customerDocType)
            ->setClienteNro($payload->customerDocNumber)
            ->setTotal(round($payload->totalAmount / 100, 2))
            ->setMtoOperGravadas(round($payload->taxedAmount / 100, 2))
            ->setMtoIGV(round($payload->taxAmount / 100, 2))
            ->setPorcentajeIgv($payload->taxPercent);

        if ($payload->reference !== null) {
            $detail->setDocReferencia((new Document)
                ->setTipoDoc($payload->reference->documentType->value)
                ->setNroDoc($payload->reference->code()));
        }

        return (new Summary)
            ->setCorrelativo(str_pad((string) $payload->sequence, 3, '0', STR_PAD_LEFT))
            ->setFecGeneracion($documentDate)
            ->setFecResumen($issuedOn)
            ->setMoneda($payload->currency)
            ->setCompany($this->company($payload->emitter))
            ->setDetails([$detail]);
    }

    /** Factura o boleta (Invoice) o nota de crédito o débito (Note), en UBL 2.1. */
    public function toDocument(FiscalPayload $payload): Invoice|Note
    {
        $money = fn (int $cents): float => round($cents / 100, 2);

        if ($payload->reference !== null) {
            $invoice = (new Note)
                ->setTipDocAfectado($payload->reference->documentType->value)
                ->setNumDocfectado($payload->reference->code())
                ->setCodMotivo($payload->reference->reasonCode)
                ->setDesMotivo($payload->reference->reason)
                ->setValorVenta($money($payload->taxedAmount))
                ->setSubTotal($money($payload->totalAmount));
        } else {
            $invoice = (new Invoice)
                ->setTipoOperacion('0101')
                ->setValorVenta($money($payload->taxedAmount))
                ->setSubTotal($money($payload->totalAmount));
        }

        $invoice
            ->setUblVersion('2.1')
            ->setTipoDoc($payload->documentType->value)
            ->setSerie($payload->series)
            ->setCorrelativo($payload->correlative())
            ->setFechaEmision(DateTime::createFromImmutable($payload->issuedAt))
            ->setTipoMoneda($payload->currency)
            ->setCompany($this->company($payload->emitter))
            ->setClient((new Client)
                ->setTipoDoc($payload->customer->docType)
                ->setNumDoc($payload->customer->docNumber)
                ->setRznSocial($payload->customer->name)
                ->setAddress($payload->customer->address !== null ? (new Address)->setDireccion($payload->customer->address) : null))
            ->setMtoOperGravadas($money($payload->taxedAmount))
            ->setMtoIGV($money($payload->taxAmount))
            ->setTotalImpuestos($money($payload->taxAmount))
            ->setMtoImpVenta($money($payload->totalAmount))
            ->setLegends([(new Legend)->setCode('1000')->setValue($payload->amountInWords)]);

        // Las notas no llevan forma de pago.
        if ($invoice instanceof Invoice && $payload->onCredit) {
            $due = DateTime::createFromImmutable($payload->dueDate ?? $payload->issuedAt->modify('+30 days'));
            $invoice->setFormaPago(new FormaPagoCredito($money($payload->totalAmount), $payload->currency))
                ->setCuotas([(new Cuota)->setMoneda($payload->currency)->setMonto($money($payload->totalAmount))->setFechaPago($due)]);
        } elseif ($invoice instanceof Invoice) {
            $invoice->setFormaPago(new FormaPagoContado);
        }

        $details = [];
        foreach ($payload->lines as $line) {
            $details[] = (new SaleDetail)
                ->setCodProducto($line->code)
                ->setUnidad($line->unitCode)
                ->setCantidad($line->quantity)
                ->setDescripcion($line->description)
                ->setMtoValorUnitario($line->unitValue)
                ->setMtoPrecioUnitario($line->unitPrice)
                ->setMtoBaseIgv($money($line->baseAmount))
                ->setMtoValorVenta($money($line->baseAmount))
                ->setPorcentajeIgv($line->taxPercent)
                ->setIgv($money($line->taxAmount))
                ->setTotalImpuestos($money($line->taxAmount))
                ->setTipAfeIgv(self::TAXED);
        }

        return $invoice->setDetails($details);
    }

    private function company(FiscalParty $emitter): Company
    {
        return (new Company)
            ->setRuc($emitter->docNumber)
            ->setRazonSocial($emitter->name)
            ->setNombreComercial($emitter->tradeName ?: $emitter->name)
            ->setAddress((new Address)
                ->setUbigueo($emitter->ubigeo ?: '150101')
                ->setDepartamento($emitter->department ?: '')
                ->setProvincia($emitter->province ?: '')
                ->setDistrito($emitter->district ?: '')
                ->setDireccion($emitter->address ?: '-')
                ->setCodLocal('0000'));
    }

    /**
     * 0100–0999: SUNAT no pudo atender → se reintenta. 1000–1999: el comprobante tiene un
     * error de forma y no se registró → se corrige y se reenvía con el mismo número.
     * 2000–3999: rechazado → el número queda usado. Sin código numérico: fallo de red.
     */
    private function fromError(string $code, string $message, ?string $xml, ?string $hash): GatewayResult
    {
        $numeric = ctype_digit($code) ? (int) $code : null;

        return match (true) {
            $numeric === null, $numeric < 1000 => GatewayResult::retry(trim($code.' '.$message), $code, $xml),
            $numeric < 2000 => new GatewayResult(FiscalStatus::Failed, $code, $message, [], $xml, null, $hash),
            $numeric < 4000 => new GatewayResult(FiscalStatus::Rejected, $code, $message, [], $xml, null, $hash),
            default => new GatewayResult(FiscalStatus::Observed, $code, $message, [], $xml, null, $hash),
        };
    }

    private function digest(?string $xml): ?string
    {
        return $xml !== null && preg_match('/<ds:DigestValue>([^<]+)<\/ds:DigestValue>/', $xml, $m) === 1 ? $m[1] : null;
    }
}
