<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Application\Auth\CanRegisterNewUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Crear cuenta')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $registrationOpen = true;

    public function mount(CanRegisterNewUser $canRegister): void
    {
        $this->email = request()->string('email')->toString();
        $this->registrationOpen = $canRegister->handle();
    }

    public function register(CreatesNewUsers $creator): void
    {
        $user = $creator->create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => $this->password,
            'password_confirmation' => $this->password_confirmation,
        ]);

        Auth::login($user);
        Session::regenerate();

        $this->redirectIntended(default: config('fortify.home'), navigate: true);
    }
}
