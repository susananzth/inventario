<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Gateways;

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use App\Modules\Fiscal\Application\DTOs\FiscalPayload;
use App\Modules\Fiscal\Application\DTOs\FiscalPayloadLine;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Fiscal\Application\DTOs\VoidingPayload;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Emisión a través del OSE/PSE Nubefact (API JSON). Nubefact firma, envía a SUNAT y guarda
 * el XML y el CDR; aquí se guardan sus enlaces.
 *
 * Campos y códigos según el manual JSON oficial de Nubefact (v3.1). Falta probarlo con una
 * cuenta de demostración real (https://demo.nubefact.com/api/v1/<ruta>).
 */
final class NubefactGateway implements FiscalGateway
{
    /** Nubefact responde con este código si el comprobante ya fue registrado antes. */
    private const int ALREADY_EXISTS = 23;

    /** Error interno de Nubefact: se reintenta. */
    private const int INTERNAL_ERROR = 40;

    private const array DOCUMENT_TYPES = [
        DocumentType::Factura->value => 1,
        DocumentType::Boleta->value => 2,
        DocumentType::CreditNote->value => 3,
        DocumentType::DebitNote->value => 4,
    ];

    private const array CURRENCIES = ['PEN' => 1, 'USD' => 2, 'EUR' => 3, 'GBP' => 4];

    public function send(FiscalPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        $response = $this->post($credentials, $this->documentBody($payload));

        // Un reintento de algo que ya llegó: se consulta en vez de duplicar.
        if ($response instanceof Response && (int) $response->json('codigo') === self::ALREADY_EXISTS) {
            $response = $this->post($credentials, [
                'operacion' => 'consultar_comprobante',
                'tipo_de_comprobante' => self::DOCUMENT_TYPES[$payload->documentType->value],
                'serie' => $payload->series,
                'numero' => $payload->number,
            ]);
        }

        return $this->documentResult($response);
    }

    public function void(VoidingPayload $payload, FiscalCredentials $credentials): GatewayResult
    {
        return $this->voidingResult($this->post($credentials, [
            'operacion' => 'generar_anulacion',
            'tipo_de_comprobante' => self::DOCUMENT_TYPES[$payload->documentType->value],
            'serie' => $payload->series,
            'numero' => $payload->number,
            'motivo' => $payload->reason,
            'codigo_unico' => '',
        ]));
    }

    public function voidStatus(VoidingPayload $payload, string $ticket, FiscalCredentials $credentials): GatewayResult
    {
        return $this->voidingResult($this->post($credentials, [
            'operacion' => 'consultar_anulacion',
            'tipo_de_comprobante' => self::DOCUMENT_TYPES[$payload->documentType->value],
            'serie' => $payload->series,
            'numero' => $payload->number,
        ]));
    }

    /** @return array<string, mixed> */
    public function documentBody(FiscalPayload $payload): array
    {
        $money = fn (int $cents): float => round($cents / 100, 2);

        $body = [
            'operacion' => 'generar_comprobante',
            'tipo_de_comprobante' => self::DOCUMENT_TYPES[$payload->documentType->value],
            'serie' => $payload->series,
            'numero' => $payload->number,
            'sunat_transaction' => 1,
            'cliente_tipo_de_documento' => $payload->customer->docType,
            'cliente_numero_de_documento' => $payload->customer->docNumber,
            'cliente_denominacion' => $payload->customer->name,
            'cliente_direccion' => (string) $payload->customer->address,
            'fecha_de_emision' => $payload->issuedAt->format('d-m-Y'),
            'moneda' => self::CURRENCIES[$payload->currency] ?? 1,
            'tipo_de_cambio' => $payload->exchangeRate !== null ? round($payload->exchangeRate, 3) : '',
            'porcentaje_de_igv' => $payload->lines[0]->taxPercent ?? 18.0,
            'total_gravada' => $money($payload->taxedAmount),
            'total_igv' => $money($payload->taxAmount),
            'total' => $money($payload->totalAmount),
            'enviar_automaticamente_a_la_sunat' => true,
            'enviar_automaticamente_al_cliente' => false,
            'items' => array_map(fn (FiscalPayloadLine $line) => [
                'unidad_de_medida' => $line->unitCode,
                'codigo' => $line->code,
                'descripcion' => $line->description,
                'cantidad' => $line->quantity,
                'valor_unitario' => $line->unitValue,
                'precio_unitario' => $line->unitPrice,
                'descuento' => '',
                'subtotal' => $money($line->baseAmount),
                'tipo_de_igv' => 1,
                'igv' => $money($line->taxAmount),
                'total' => $money($line->baseAmount + $line->taxAmount),
            ], $payload->lines),
        ];

        if ($payload->onCredit && $payload->reference === null) {
            $due = $payload->dueDate ?? $payload->issuedAt->modify('+30 days');
            $body['venta_al_credito'] = [['cuota' => 1, 'fecha_de_pago' => $due->format('d-m-Y'), 'importe' => $money($payload->totalAmount)]];
        }

        if ($payload->reference !== null) {
            $body['documento_que_se_modifica_tipo'] = self::DOCUMENT_TYPES[$payload->reference->documentType->value];
            $body['documento_que_se_modifica_serie'] = $payload->reference->series;
            $body['documento_que_se_modifica_numero'] = $payload->reference->number;
            $key = $payload->documentType === DocumentType::CreditNote ? 'tipo_de_nota_de_credito' : 'tipo_de_nota_de_debito';
            $body[$key] = (int) $payload->reference->reasonCode;
        }

        return $body;
    }

    /** @param array<string, mixed> $body */
    private function post(FiscalCredentials $credentials, array $body): Response|string
    {
        try {
            return Http::withHeaders(['Authorization' => 'Token token="'.$credentials->oseToken.'"'])
                ->acceptJson()->asJson()->timeout(30)
                ->post((string) $credentials->oseUrl, $body);
        } catch (Throwable $e) {
            return 'No se pudo conectar con el OSE: '.$e->getMessage();
        }
    }

    private function documentResult(Response|string $response): GatewayResult
    {
        if (is_string($response) || $response->serverError()) {
            return GatewayResult::retry(is_string($response) ? $response : 'El OSE no respondió ('.$response->status().').');
        }

        if ($response->json('errors') !== null) {
            return $this->errorResult($response);
        }

        $links = array_filter([
            'pdf' => $response->json('enlace_del_pdf'),
            'xml' => $response->json('enlace_del_xml'),
            'cdr' => $response->json('enlace_del_cdr'),
        ]);
        $code = (string) $response->json('sunat_responsecode');

        if ($response->json('aceptada_por_sunat') === true) {
            return new GatewayResult(
                status: (int) $code >= 4000 ? FiscalStatus::Observed : FiscalStatus::Accepted,
                code: $code !== '' ? $code : '0',
                description: (string) $response->json('sunat_description'),
                notes: array_filter([(string) $response->json('sunat_note')]),
                cdr: $response->json('cdr_zip_base64') ?: null,
                hash: $response->json('codigo_hash'),
                links: $links,
            );
        }

        // Sin código de SUNAT: el OSE aún no obtuvo respuesta y lo seguirá intentando.
        if ($code === '') {
            return GatewayResult::retry((string) ($response->json('sunat_soap_error') ?: 'SUNAT aún no responde al OSE.'));
        }

        return new GatewayResult(FiscalStatus::Rejected, $code, (string) $response->json('sunat_description'), links: $links);
    }

    /**
     * 40: error interno de Nubefact, se reintenta. Los demás (token, ruta, formato, plazo,
     * cuenta suspendida) no se arreglan solos: se corrige y se reenvía con el mismo número.
     */
    private function errorResult(Response $response): GatewayResult
    {
        $code = (int) $response->json('codigo');
        $message = $code.' - '.$response->json('errors');

        return $code === self::INTERNAL_ERROR
            ? GatewayResult::retry($message, (string) $code)
            : new GatewayResult(FiscalStatus::Failed, (string) $code, (string) $response->json('errors'));
    }

    private function voidingResult(Response|string $response): GatewayResult
    {
        if (is_string($response) || $response->serverError()) {
            return GatewayResult::retry(is_string($response) ? $response : 'El OSE no respondió ('.$response->status().').');
        }

        if ($response->json('errors') !== null) {
            return $this->errorResult($response);
        }

        $code = (string) $response->json('sunat_responsecode');
        $ticket = (string) ($response->json('sunat_ticket_numero') ?: 'ose');
        $status = match (true) {
            $response->json('aceptada_por_sunat') === true => FiscalStatus::Accepted,
            $code === '' => FiscalStatus::Pending,
            default => FiscalStatus::Rejected,
        };

        return new GatewayResult($status, $code ?: null, (string) $response->json('sunat_description'), ticket: $ticket);
    }
}
