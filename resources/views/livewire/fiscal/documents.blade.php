@php
    $badge = fn ($status) => match ($status) {
        \App\Modules\Fiscal\Domain\Enums\FiscalStatus::Accepted, \App\Modules\Fiscal\Domain\Enums\FiscalStatus::Observed => 'bg-success-soft text-success border-success/20',
        \App\Modules\Fiscal\Domain\Enums\FiscalStatus::Pending => 'bg-warning-soft text-warning border-warning/20',
        \App\Modules\Fiscal\Domain\Enums\FiscalStatus::Voided => 'bg-surface-muted text-text-muted border-border',
        default => 'bg-danger-soft text-danger border-danger/20',
    };
    $money = fn ($doc) => \App\Shared\Infrastructure\Support\MoneyFormatter::format(\App\Shared\Domain\ValueObjects\Money::of($doc->total_amount, $doc->currency));
@endphp
<div class="max-w-5xl mx-auto">
    <div class="mb-6 border-b border-border pb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-text">Comprobantes</h1>
            <p class="text-sm text-text-muted">Boletas, facturas y notas enviadas a SUNAT.</p>
        </div>
        <div class="w-full sm:w-72">
            <x-ui.form.input wire:model.live.debounce.400ms="search" type="search" placeholder="Cliente, documento o número" aria-label="Buscar comprobante" />
        </div>
    </div>

    @if (session()->has('success'))
        <div class="mb-4 rounded-lg bg-success-soft p-4 text-sm text-text border border-success/30">{{ session('success') }}</div>
    @endif

    <ul class="space-y-3">
        @forelse ($documents as $doc)
            <li class="rounded-xl border border-border bg-surface-elevated p-4 shadow-sm" wire:key="doc-{{ $doc->id }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-bold text-text">{{ $doc->document_type->label() }} <span class="font-mono">{{ $doc->fullNumber() }}</span></p>
                        <p class="text-sm text-text-muted">{{ $doc->issued_at->timezone(config('fiscal.timezone'))->format('d/m/Y H:i') }} · {{ $doc->customer_name }}
                            @if ($doc->customer_doc_number !== '-') ({{ $doc->customer_doc_number }}) @endif
                        </p>
                        @if ($doc->reference)
                            <p class="text-sm text-text-muted">Modifica {{ $doc->reference->fullNumber() }} · {{ $doc->note_reason }}</p>
                        @endif
                    </div>
                    <div class="text-right">
                        <p class="font-bold text-text">{{ $money($doc) }}</p>
                        <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold border {{ $badge($doc->status) }}" title="{{ $doc->response_description }}">
                            {{ $doc->status->label() }}
                        </span>
                        @if ($doc->voiding && $doc->status !== \App\Modules\Fiscal\Domain\Enums\FiscalStatus::Voided)
                            <p class="mt-1 text-xs text-text-muted">Baja: {{ $doc->voiding->status->label() }}</p>
                        @endif
                    </div>
                </div>

                @if (in_array($doc->status->value, ['failed', 'rejected'], true) && $doc->response_description)
                    <p class="mt-2 text-sm text-danger">{{ $doc->response_code }} {{ $doc->response_description }}</p>
                @endif

                <div class="mt-3 flex flex-wrap gap-2 text-sm">
                    @if ($doc->xml || ($doc->links['xml'] ?? null))
                        <a href="{{ route('fiscal.document-file', [$doc->id, 'xml']) }}" class="rounded-lg border border-border px-3 py-2 text-brand">XML</a>
                    @endif
                    @if ($doc->cdr || ($doc->links['cdr'] ?? null))
                        <a href="{{ route('fiscal.document-file', [$doc->id, 'cdr']) }}" class="rounded-lg border border-border px-3 py-2 text-brand">CDR</a>
                    @endif
                    @if ($doc->links['pdf'] ?? null)
                        <a href="{{ $doc->links['pdf'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-border px-3 py-2 text-brand">PDF</a>
                    @endif
                    @if ($canManage)
                        @if (in_array($doc->status->value, ['failed', 'rejected'], true))
                            <button type="button" wire:click="retry({{ $doc->id }})" class="rounded-lg border border-border px-3 py-2 font-semibold text-text">
                                {{ $doc->status->value === 'rejected' ? 'Emitir de nuevo' : 'Reintentar' }}
                            </button>
                        @endif
                        @if ($doc->status->isValid() && (! $doc->voiding || in_array($doc->voiding->status->value, ['failed', 'rejected'], true)))
                            <button type="button" wire:click="open({{ $doc->id }}, 'void')" class="rounded-lg border border-border px-3 py-2 font-semibold text-danger">Dar de baja</button>
                            @unless ($doc->document_type->isNote())
                                <button type="button" wire:click="open({{ $doc->id }}, 'debit')" class="rounded-lg border border-border px-3 py-2 font-semibold text-text">Nota de débito</button>
                            @endunless
                        @endif
                    @endif
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-border p-6 text-center text-text-muted">Todavía no hay comprobantes.</li>
        @endforelse
    </ul>

    <div class="mt-4">{{ $documents->links() }}</div>

    <x-ui.dialog wire:model="showDialog" title="{{ $action === 'debit' ? 'Nota de débito' : 'Dar de baja' }}" maxWidth="lg">
        @if ($action === 'void')
            <div class="space-y-4">
                <p class="text-sm text-text-muted">La baja anula el comprobante ante SUNAT (hasta {{ config('fiscal.void_deadline_days') }} días después de emitido). No devuelve stock ni dinero: para eso registra una devolución.</p>
                <x-ui.form.input wire:model="voidReason" maxlength="100" label="Motivo" placeholder="Error en los datos del cliente" />
                @error('dialog') <p class="rounded-lg bg-danger-soft p-3 text-sm font-bold text-danger">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" wire:click="close">Cancelar</x-ui.button>
                    <x-ui.button type="button" variant="primary" wire:click="void" wire:loading.attr="disabled">Dar de baja</x-ui.button>
                </div>
            </div>
        @elseif ($action === 'debit')
            <div class="space-y-4">
                <x-ui.form.select wire:model="debitReason" label="Motivo">
                    @foreach ($debitReasons as $reason)
                        <option value="{{ $reason->value }}">{{ $reason->label() }}</option>
                    @endforeach
                </x-ui.form.select>
                <x-ui.form.input wire:model="debitDescription" maxlength="250" label="Concepto" />
                <x-ui.form.input wire:model="debitAmount" type="number" step="0.01" min="0.01" inputmode="decimal" label="Monto con impuesto" />
                @error('dialog') <p class="rounded-lg bg-danger-soft p-3 text-sm font-bold text-danger">{{ $message }}</p> @enderror
                <div class="flex justify-end gap-2">
                    <x-ui.button type="button" variant="secondary" wire:click="close">Cancelar</x-ui.button>
                    <x-ui.button type="button" variant="primary" wire:click="debit" wire:loading.attr="disabled">Emitir nota</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.dialog>
</div>
