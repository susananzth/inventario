<?php

use App\Shared\Application\Contracts\FiscalProviderInterface;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->beforeEach(function () {
        $mock = Mockery::mock(FiscalProviderInterface::class);
        $mock->shouldReceive('emit')
            ->andReturn([
                'success' => true,
                'number' => 'B001-00001234',
            ])
            ->byDefault();

        $this->app->instance(FiscalProviderInterface::class, $mock);
    })
    ->in('Feature');

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

function something()
{
    // ..
}
