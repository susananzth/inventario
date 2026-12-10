<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\RegisterBusinessAction;
use App\Modules\Identity\Application\DTOs\RegisterBusinessData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Registro de un negocio nuevo (solo en la versión hospedada con el registro abierto).
 */
#[Layout('components.layouts.app')]
final class RegisterBusiness extends Component
{
    public string $business_name = '';

    public string $country = 'PE';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        abort_unless(self::isOpen(), 404);
    }

    public static function isOpen(): bool
    {
        return config('tenancy.mode') === 'multi' && config('tenancy.registration') === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'country' => ['required', 'in:PE,VE,OTRO'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /** @return array<string, string> */
    public function validationAttributes(): array
    {
        return [
            'business_name' => 'nombre del negocio',
            'country' => 'país',
            'name' => 'tu nombre',
            'email' => 'correo electrónico',
            'password' => 'contraseña',
        ];
    }

    public function submit(RegisterBusinessAction $action)
    {
        abort_unless(self::isOpen(), 404);

        $key = 'register-business:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Prueba de nuevo en unos minutos.',
            ]);
        }
        RateLimiter::hit($key, 3600);

        $this->validate();

        $user = $action->execute(new RegisterBusinessData(
            businessName: $this->business_name,
            country: $this->country,
            ownerName: $this->name,
            email: $this->email,
            password: $this->password,
        ));

        Auth::login($user);
        session()->regenerate();

        return to_route('company.settings');
    }

    public function render()
    {
        return view('livewire.identity.register-business');
    }
}
