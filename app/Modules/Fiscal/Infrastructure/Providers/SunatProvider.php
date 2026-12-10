<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Providers;

use App\Modules\Sales\Domain\Models\Sale;
use App\Shared\Application\Contracts\FiscalProviderInterface;
use DateTime;
use Exception;
use Greenter\Model\Client\Client;
use Greenter\Model\Company\Address;
use Greenter\Model\Company\Company;
use Greenter\Model\Response\BillResult;
use Greenter\Model\Sale\FormaPagos\FormaPagoContado;
use Greenter\Model\Sale\Invoice;
use Greenter\Model\Sale\Legend;
use Greenter\Model\Sale\SaleDetail;
use Greenter\See;

final readonly class SunatProvider implements FiscalProviderInterface
{
    private See $see;

    public function __construct()
    {
        // Initializing Greenter See instance for SUNAT BETA
        // In a real scenario, credentials should come from config('fiscal.sunat')
        $this->see = GreenterFactory::create();
    }

    public function emit(Sale $sale): array
    {
        try {
            $isInvoice = $sale->customer_id !== null; // Just a business assumption for MVP

            // Create Greenter Invoice/Boleta
            $invoice = new Invoice;
            // Factura (01) or Boleta (03)
            $docType = $isInvoice ? '01' : '03';

            $serie = $isInvoice ? 'F001' : 'B001';
            // We use the Sale ID as sequential for testing purposes
            $correlativo = str_pad((string) $sale->id, 8, '0', STR_PAD_LEFT);
            $docNumber = "{$serie}-{$correlativo}";

            $invoice->setUblVersion('2.1')
                ->setTipoOperacion('0101')
                ->setTipoDoc($docType)
                ->setSerie($serie)
                ->setCorrelativo($correlativo)
                ->setFechaEmision(new DateTime)
                ->setFormaPago(new FormaPagoContado)
                ->setTipoMoneda($sale->total->currency === 'PEN' ? 'PEN' : 'USD');

            // Dummy Company for MVP execution (Greenter requirement)
            $company = new Company;
            $company->setRuc('20000000001')
                ->setRazonSocial('INVEXPYME SAC')
                ->setNombreComercial('INVEXPYME')
                ->setAddress((new Address)->setUbigueo('150101')->setDepartamento('LIMA')->setProvincia('LIMA')->setDistrito('LIMA')->setDireccion('Av. Falsa 123'));
            $invoice->setCompany($company);

            // Dummy Client
            $client = new Client;
            $client->setTipoDoc('1') // DNI
                ->setNumDoc('00000000')
                ->setRznSocial('CLIENTE GENERICO');
            $invoice->setClient($client);

            $invoice->setMtoOperGravadas($sale->subtotal->toFloat())
                ->setMtoIGV($sale->tax_amount->toFloat())
                ->setTotalImpuestos($sale->tax_amount->toFloat())
                ->setValorVenta($sale->subtotal->toFloat())
                ->setMtoImpVenta($sale->total->toFloat());

            $details = [];
            foreach ($sale->items as $item) {
                // Determine item properties
                $detail = new SaleDetail;
                $detail->setCodProducto($item->variant->sku ?? '001')
                    ->setUnidad('NIU')
                    ->setCantidad((float) $item->quantity)
                    ->setDescripcion($item->variant?->product->name ?? 'Producto')
                    ->setMtoBaseIgv($item->subtotal->toFloat())
                    ->setPorcentajeIgv(18.00)
                    ->setIgv(0.00)
                    ->setTipAfeIgv('10') // Gravado - Operación Onerosa
                    ->setTotalImpuestos(0.00)
                    ->setMtoValorVenta($item->subtotal->toFloat())
                    ->setMtoValorUnitario($item->unit_price->toFloat() / 1.18) // Assuming price included IGV
                    ->setMtoPrecioUnitario($item->unit_price->toFloat());
                $details[] = $detail;
            }
            $invoice->setDetails($details);

            $legend = new Legend;
            $legend->setCode('1000')->setValue('SON CIENTOS DE SOLES');
            $invoice->setLegends([$legend]);

            // Call to emit to SUNAT
            $res = $this->see->send($invoice);

            if (! $res->isSuccess()) {
                $errorMsg = $res->getError()->getCode().' - '.$res->getError()->getMessage();

                return [
                    'success' => false,
                    'error' => $errorMsg,
                    'raw_response' => null,
                ];
            }

            // Return success with CDR message
            return [
                'success' => true,
                'number' => $docNumber,
                'type' => $docType,
                'error' => null,
                'raw_response' => $res instanceof BillResult ? $res->getCdrResponse()?->getDescription() : null,
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
