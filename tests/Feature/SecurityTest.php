<?php

use App\Modules\Fiscal\Infrastructure\Providers\GreenterFactory;
use App\Modules\Identity\Application\Actions\LoginAction;
use App\Modules\Identity\Application\DTOs\LoginData;
use App\Modules\Identity\Domain\Models\User;
use Greenter\See;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('login is blocked after too many failed attempts even with the right password', function () {
    $user = User::factory()->create(['password' => Hash::make('secret123')]);
    $action = new LoginAction;
    $wrong = LoginData::fromArray(['email' => $user->email, 'password' => 'wrong-pass']);

    foreach (range(1, 5) as $ignored) {
        expect(fn () => $action->execute($wrong))->toThrow(ValidationException::class);
    }

    $right = LoginData::fromArray(['email' => $user->email, 'password' => 'secret123']);
    expect(fn () => $action->execute($right))->toThrow(ValidationException::class);

    RateLimiter::clear(Str::transliterate(Str::lower($user->email).'|'.request()->ip()));
    expect($action->execute($right)->id)->toBe($user->id);
});

test('sunat production refuses to start without real credentials', function () {
    config(['fiscal.sunat' => [
        'environment' => 'production',
        'sol_user' => null,
        'sol_password' => null,
        'certificate_path' => null,
    ]]);

    expect(fn () => GreenterFactory::create())->toThrow(RuntimeException::class);
});

test('sunat beta works without any configured secret', function () {
    config(['fiscal.sunat.environment' => 'beta']);

    expect(GreenterFactory::create())->toBeInstanceOf(See::class);
});
