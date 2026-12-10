<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Http\Livewire;

use App\Modules\Identity\Application\Actions\RequestPasswordResetAction;
use App\Modules\Identity\Application\DTOs\RequestPasswordResetData;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
final class ForgotPassword extends Component
{
    public string $email = '';

    public ?string $status = null;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'email' => 'correo electrónico',
        ];
    }

    public function submit(RequestPasswordResetAction $action)
    {
        $this->validate();

        $dto = RequestPasswordResetData::fromArray([
            'email' => $this->email,
        ]);

        $this->status = $action->execute($dto);
        $this->email = '';
    }

    public function render()
    {
        return view('livewire.identity.forgot-password');
    }
}
