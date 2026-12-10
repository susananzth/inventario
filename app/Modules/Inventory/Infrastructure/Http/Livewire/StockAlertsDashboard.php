<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Http\Livewire;

use App\Modules\Inventory\Application\Actions\GetStockAction;
use App\Modules\Inventory\Domain\Models\StockAlert;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class StockAlertsDashboard extends Component
{
    public function mount(): void
    {
        if (! auth()->user()?->hasPermissionTo('inventory.alerts.view')) {
            abort(403);
        }
    }

    public function render(GetStockAction $stockAction)
    {
        $alerts = StockAlert::with(['branch', 'variant.product'])->get();

        $triggeringAlerts = [];

        foreach ($alerts as $alert) {
            $stock = $stockAction->execute($alert->branch_id, $alert->variant_id);

            if ($stock <= $alert->min_stock) {
                $triggeringAlerts[] = [
                    'rule' => $alert,
                    'current_stock' => $stock,
                    'type' => 'min', // danger
                ];
            } elseif ($alert->max_stock && $stock >= $alert->max_stock) {
                $triggeringAlerts[] = [
                    'rule' => $alert,
                    'current_stock' => $stock,
                    'type' => 'max', // warning
                ];
            }
        }

        return view('livewire.inventory.stock-alerts-dashboard', [
            'alerts' => collect($triggeringAlerts),
        ]);
    }
}
