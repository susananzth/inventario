<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Support;

use Livewire\WithPagination;

trait HasDatatable
{
    use WithPagination;

    public string $search = '';

    public string $sortColumn = 'id';

    public string $sortDirection = 'asc';

    public int $perPage = 10;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
    }
}
