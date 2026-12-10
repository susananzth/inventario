<?php

declare(strict_types=1);

namespace App\Modules\Sales\Application\Actions;

use App\Modules\Catalog\Domain\Models\Variant;
use App\Modules\Promotions\Domain\Models\Combo;
use App\Modules\Sales\Application\DTOs\CartCalculationRequest;
use App\Modules\Sales\Application\DTOs\CartItemToCalculate;
use App\Modules\Sales\Application\DTOs\PricedCart;
use App\Modules\Sales\Application\DTOs\PricedCartLine;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Validation\ValidationException;

/**
 * Pone precio a un carrito a partir de lo único que el cliente puede decir:
 * qué producto y cuántas unidades. Precios, descuentos, impuesto y total salen
 * siempre de la base de datos y de la configuración de la empresa.
 */
final class PriceCartAction
{
    public const MAX_QUANTITY = 100000;

    public function __construct(
        private readonly CalculateCartTotalsAction $calculator,
        private readonly CompanySettingsProvider $settings,
    ) {}

    /**
     * @param  array<array-key, array{type?: mixed, id?: mixed, quantity?: mixed}>  $cart
     *
     * @throws ValidationException si falta precio, el producto no existe o la cantidad es inválida
     */
    public function execute(array $cart, ?string $couponCode = null): PricedCart
    {
        $settings = $this->settings->current();
        $lines = [];
        $toCalculate = [];

        foreach ($cart as $key => $entry) {
            $type = $entry['type'] ?? null;
            $id = (int) ($entry['id'] ?? 0);
            $quantity = (float) ($entry['quantity'] ?? 0);

            if (! in_array($type, ['variant', 'combo'], true) || $id <= 0) {
                throw ValidationException::withMessages(['cart' => 'El carrito tiene un producto no válido.']);
            }

            if ($quantity <= 0 || $quantity > self::MAX_QUANTITY) {
                throw ValidationException::withMessages(['cart' => 'La cantidad debe ser mayor que cero.']);
            }

            [$name, $sku, $unitPrice] = $type === 'variant'
                ? $this->resolveVariant($id)
                : $this->resolveCombo($id);

            if ($unitPrice->currency !== $settings->currency) {
                throw ValidationException::withMessages([
                    'cart' => "«{$name}» tiene precio en {$unitPrice->currency} y la tienda vende en {$settings->currency}.",
                ]);
            }

            $lines[] = new PricedCartLine(
                key: (string) $key,
                type: $type,
                id: $id,
                name: $name,
                sku: $sku,
                quantity: $quantity,
                unitPrice: $unitPrice,
                lineTotal: $unitPrice->multiply($quantity),
            );

            $toCalculate[] = new CartItemToCalculate(
                variantId: $type === 'variant' ? $id : null,
                comboId: $type === 'combo' ? $id : null,
                quantity: $quantity,
                unitPrice: $unitPrice,
            );
        }

        $totals = $this->calculator->execute(
            new CartCalculationRequest($toCalculate, $couponCode),
            $settings->taxRate,
            $settings->pricesIncludeTax,
            $settings->currency,
        );

        return new PricedCart($lines, $totals);
    }

    /** @return array{0: string, 1: string, 2: Money} */
    private function resolveVariant(int $id): array
    {
        $variant = Variant::with('product')->find($id);

        if (! $variant || ! $variant->product) {
            throw ValidationException::withMessages(['cart' => 'Un producto del carrito ya no existe.']);
        }

        if ($variant->price === null || $variant->price->amount <= 0) {
            throw ValidationException::withMessages([
                'cart' => "«{$variant->product->name}» no tiene precio. Ponle un precio en Productos para poder venderlo.",
            ]);
        }

        return [$variant->product->name, (string) $variant->sku, $variant->price];
    }

    /** @return array{0: string, 1: string, 2: Money} */
    private function resolveCombo(int $id): array
    {
        $combo = Combo::where('is_active', true)->find($id);

        if (! $combo) {
            throw ValidationException::withMessages(['cart' => 'Un combo del carrito ya no está disponible.']);
        }

        if ($combo->price === null || $combo->price->amount <= 0) {
            throw ValidationException::withMessages(['cart' => "El combo «{$combo->name}» no tiene precio."]);
        }

        return [$combo->name, (string) $combo->sku, $combo->price];
    }
}
