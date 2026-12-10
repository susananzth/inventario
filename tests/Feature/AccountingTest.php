<?php

use App\Modules\Accounting\Application\Actions\CreateAccountingEntryAction;
use App\Modules\Accounting\Domain\Models\Entry;
use App\Shared\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'DatabaseSeeder']);
});

test('it records a balanced entry with its details', function () {
    $before = Entry::count();

    $entry = resolve(CreateAccountingEntryAction::class)->execute(
        branchId: null,
        referenceType: 'test',
        referenceId: 1,
        description: 'Venta de prueba',
        date: '2026-12-09',
        debits: [['account' => '101', 'amount' => Money::fromFloat(118.00)]],
        credits: [
            ['account' => '701', 'amount' => Money::fromFloat(100.00)],
            ['account' => '4011', 'amount' => Money::fromFloat(18.00)],
        ],
    );

    expect(Entry::count())->toBe($before + 1)
        ->and($entry->details)->toHaveCount(3);
});

test('it rejects an unbalanced entry and persists nothing', function () {
    $before = Entry::count();

    expect(fn () => resolve(CreateAccountingEntryAction::class)->execute(
        branchId: null,
        referenceType: 'test',
        referenceId: 2,
        description: 'Asiento descuadrado',
        date: '2026-12-09',
        debits: [['account' => '101', 'amount' => Money::fromFloat(118.00)]],
        credits: [['account' => '701', 'amount' => Money::fromFloat(100.00)]],
    ))->toThrow(InvalidArgumentException::class);

    expect(Entry::count())->toBe($before);
});

test('it rejects an entry that mixes currencies', function () {
    expect(fn () => resolve(CreateAccountingEntryAction::class)->execute(
        branchId: null,
        referenceType: 'test',
        referenceId: 3,
        description: 'Monedas mezcladas',
        date: '2026-12-09',
        debits: [['account' => '101', 'amount' => Money::fromFloat(100.00, 'PEN')]],
        credits: [['account' => '701', 'amount' => Money::fromFloat(100.00, 'USD')]],
    ))->toThrow(InvalidArgumentException::class);
});
