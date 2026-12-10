<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Gateways;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use DateTime;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\Cuota;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\FormaPagos\FormaPagoCredito;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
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
            $invoice = $this->toInvoice($payload);
            $xml = $see->getXmlSigned($invoice);
            $result = $see->sendXml(Invoice::class, $invoice->getName(), (string) $xml);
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

    public function toInvoice(FiscalPayload $payload): Invoice
    {
        $money = fn (int $cents): float => round($cents / 100, 2);

        $invoice = (new Invoice)
            ->setUblVersion('2.1')
            ->setTipoOperacion('0101')
            ->setTipoDoc($payload->documentType->value)
            ->setSerie($payload->series)
            ->setCorrelativo($payload->correlative())
            ->setFechaEmision(DateTime::createFromImmutable($payload->issuedAt))
            ->setTipoMoneda($payload->currency)
            ->setCompany($this->company($payload))
            ->setClient((new Client)
                ->setTipoDoc($payload->customer->docType)
                ->setNumDoc($payload->customer->docNumber)
                ->setRznSocial($payload->customer->name)
                ->setAddress($payload->customer->address !== null ? (new Address)->setDireccion($payload->customer->address) : null))
            ->setMtoOperGravadas($money($payload->taxedAmount))
            ->setMtoIGV($money($payload->taxAmount))
            ->setTotalImpuestos($money($payload->taxAmount))
            ->setValorVenta($money($payload->taxedAmount))
            ->setSubTotal($money($payload->totalAmount))
            ->setMtoImpVenta($money($payload->totalAmount))
            ->setLegends([(new Legend)->setCode('1000')->setValue($payload->amountInWords)]);

        if ($payload->onCredit) {
            $due = DateTime::createFromImmutable($payload->dueDate ?? $payload->issuedAt->modify('+30 days'));
            $invoice->setFormaPago(new FormaPagoCredito($money($payload->totalAmount), $payload->currency))
                ->setCuotas([(new Cuota)->setMoneda($payload->currency)->setMonto($money($payload->totalAmount))->setFechaPago($due)]);
        } else {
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

    private function company(FiscalPayload $payload): Company
    {
        $emitter = $payload->emitter;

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
