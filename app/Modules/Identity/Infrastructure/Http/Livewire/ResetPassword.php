<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\ResetPasswordAction;
use App\Modules\Identity\Application\DTOs\ResetPasswordData;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class ResetPassword extends Component
{
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = request()->query('email', '');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'email' => 'correo electrónico',
            'password' => 'contraseña',
        ];
    }

    public function submit(ResetPasswordAction $action)
    {
        $this->validate();

        $dto = ResetPasswordData::fromArray([
            'token' => $this->token,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ]);

        $status = $action->execute($dto);

        session()->flash('status', $status);

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.identity.reset-password');
    }
}
