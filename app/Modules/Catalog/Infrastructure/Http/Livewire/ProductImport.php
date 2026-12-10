<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Http\Livewire;

use App\Modules\Catalog\Application\Actions\ImportProductsCsvAction;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Importación de productos desde CSV: primero se revisa fila por fila, luego se confirma. */
#[Layout('components.layouts.app')]
final class ProductImport extends Component
{
    use RequiresPermission;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    /** Filas ya validadas por el servidor; el navegador no puede cambiarlas. */
    #[Locked]
    public array $valid = [];

    #[Locked]
    public array $errorsByLine = [];

    public bool $analyzed = false;

    public ?string $result = null;

    public function mount(): void
    {
        $this->requirePermission('catalog.products.create');
    }

    public function analyze(ImportProductsCsvAction $action): void
    {
        $this->requirePermission('catalog.products.create');
        $this->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']], [], ['file' => 'archivo']);

        $report = $action->analyze($this->file->getRealPath());
        $this->valid = $report['valid'];
        $this->errorsByLine = $report['errors'];
        $this->analyzed = true;
        $this->result = null;
    }

    public function import(ImportProductsCsvAction $action): void
    {
        $this->requirePermission('catalog.products.create');

        if ($this->valid === []) {
            return;
        }

        $count = $action->import($this->valid);
        $this->result = "Se importaron {$count} productos.";
        $this->reset('file', 'valid', 'errorsByLine', 'analyzed');
    }

    public function render()
    {
        return view('livewire.catalog.product-import');
    }
}
