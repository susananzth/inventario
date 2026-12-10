<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\LoginAction;
use App\Modules\Identity\Application\DTOs\LoginData;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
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

    public function submit(LoginAction $action)
    {
        $this->validate();

        $dto = LoginData::fromArray([
            'email' => $this->email,
            'password' => $this->password,
            'remember' => $this->remember,
        ]);

        $action->execute($dto);

        session()->regenerate();

        return redirect()->intended(route('identity.roles'));
    }

    public function render()
    {
        return view('livewire.identity.login');
    }
}
