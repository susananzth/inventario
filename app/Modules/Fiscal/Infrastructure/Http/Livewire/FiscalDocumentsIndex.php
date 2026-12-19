<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Http\Livewire;

use App\Modules\Fiscal\Application\Jobs\SendFiscalDocumentJob;
use App\Modules\Fiscal\Application\Services\FiscalDocumentService;
use App\Modules\Fiscal\Domain\Enums\DebitNoteReason;
use App\Modules\Fiscal\Domain\Enums\DocumentType;
use App\Modules\Fiscal\Domain\Enums\FiscalStatus;
use App\Modules\Fiscal\Domain\Models\FiscalDocument;
use App\Shared\Infrastructure\Support\RequiresPermission;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Boletas, facturas y notas de la empresa: estado ante SUNAT, descargas, reintentos, baja y
 * nota de débito.
 */
#[Layout('components.layouts.app')]
final class FiscalDocumentsIndex extends Component
{
    use RequiresPermission;
    use WithPagination;

    public string $search = '';

    /** Comprobante sobre el que se abre el diálogo de baja o de nota de débito. */
    #[Locked]
    public ?int $selectedId = null;

    public string $action = '';

    public bool $showDialog = false;

    public string $voidReason = '';

    public string $debitReason = '01';

    public string $debitDescription = '';

    public string $debitAmount = '';

    public function mount(): void
    {
        $this->requirePermission('fiscal.documents.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function open(int $documentId, string $action): void
    {
        $this->requirePermission('fiscal.documents.manage');
        abort_unless(in_array($action, ['void', 'debit'], true), 404);

        $this->selectedId = FiscalDocument::query()->findOrFail($documentId)->id;
        $this->action = $action;
        $this->showDialog = true;
        $this->reset('voidReason', 'debitDescription', 'debitAmount');
        $this->debitReason = DebitNoteReason::LateInterest->value;
        $this->resetErrorBag();
    }

    public function close(): void
    {
        $this->selectedId = null;
        $this->action = '';
        $this->showDialog = false;
    }

    public function void(FiscalDocumentService $service): void
    {
        $this->requirePermission('fiscal.documents.manage');

        try {
            $service->void($this->selected(), $this->voidReason);
        } catch (ValidationException $e) {
            $this->addError('dialog', collect($e->errors())->flatten()->first());

            return;
        }

        $this->close();
        session()->flash('success', 'Baja enviada a SUNAT. El estado se actualiza cuando responda.');
    }

    public function debit(FiscalDocumentService $service): void
    {
        $this->requirePermission('fiscal.documents.manage');

        $reason = DebitNoteReason::tryFrom($this->debitReason);
        $amount = (int) round((float) str_replace(',', '.', $this->debitAmount) * 100);

        try {
            if ($reason === null) {
                throw ValidationException::withMessages(['debit' => 'Elige el motivo.']);
            }
            $note = $service->issueDebitNote($this->selected(), $reason, $this->debitDescription, $amount);
        } catch (ValidationException $e) {
            $this->addError('dialog', collect($e->errors())->flatten()->first());

            return;
        }

        $this->close();
        session()->flash('success', 'Nota de débito '.$note->fullNumber().' enviada.');
    }

    /** Reenvía con el mismo número un comprobante que no llegó, o emite otro si fue rechazado. */
    public function retry(int $documentId, FiscalDocumentService $service): void
    {
        $this->requirePermission('fiscal.documents.manage');
        $document = FiscalDocument::query()->findOrFail($documentId);

        if ($document->status === FiscalStatus::Failed && $document->document_type->isNote()) {
            $document->update(['status' => FiscalStatus::Pending]);
            dispatch(new SendFiscalDocumentJob($document->id, $document->company_id));
        } elseif ($document->sale_id !== null && ! $document->document_type->isNote()
            && in_array($document->status, [FiscalStatus::Failed, FiscalStatus::Rejected], true)) {
            $service->retryForSale($document->sale_id);
        } else {
            return;
        }

        session()->flash('success', 'Comprobante enviado de nuevo.');
    }

    public function render()
    {
        $term = trim($this->search);

        $documents = FiscalDocument::query()
            ->with(['reference', 'voiding'])
            ->when($term !== '', function ($query) use ($term): void {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $query->where(function ($q) use ($like, $term): void {
                    $q->where('customer_name', 'like', $like)
                        ->orWhere('customer_doc_number', 'like', $like)
                        ->orWhere('series', 'like', $like);
                    if (ctype_digit($term)) {
                        $q->orWhere('number', (int) $term);
                    }
                });
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.fiscal.documents', [
            'documents' => $documents,
            'debitReasons' => DebitNoteReason::cases(),
            'canManage' => (bool) auth()->user()?->hasPermissionTo('fiscal.documents.manage'),
            'types' => DocumentType::class,
        ]);
    }

    private function selected(): FiscalDocument
    {
        return FiscalDocument::query()->findOrFail($this->selectedId);
    }
}
