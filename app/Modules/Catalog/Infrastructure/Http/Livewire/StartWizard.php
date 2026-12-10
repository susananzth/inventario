<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\LoadSampleCatalogAction;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Sales\Domain\Models\CashRegisterSession;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Asistente de inicio: tres pasos para vender el primer día (negocio, productos, caja). */
#[Layout('components.layouts.app')]
final class StartWizard extends Component
{
    use RequiresPermission;

    public ?string $loaded = null;

    public function mount(): void
    {
        $this->requirePermission('catalog.products.view');
    }

    public function loadSamples(string $rubro, LoadSampleCatalogAction $action): void
    {
        $this->requirePermission('catalog.products.create');

        if (! array_key_exists($rubro, LoadSampleCatalogAction::RUBROS)) {
            return;
        }

        $count = $action->execute($rubro);
        $this->loaded = $count > 0
            ? "Listo: se cargaron {$count} productos de ejemplo. Puedes editarlos o borrarlos."
            : 'Esos productos de ejemplo ya estaban cargados.';
    }

    public function render()
    {
        return view('livewire.catalog.start-wizard', [
            'hasProducts' => Product::query()->exists(),
            'hasOpenSession' => CashRegisterSession::where('user_id', auth()->id())->whereNull('closed_at')->exists(),
            'rubros' => LoadSampleCatalogAction::RUBROS,
        ]);
    }
}
