<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Application\Auth\CanRegisterNewUser;
use App\Application\Auth\NotifyIfRegistrationCapReached;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly CanRegisterNewUser $canRegister,
        private readonly NotifyIfRegistrationCapReached $notifyIfCapReached,
    ) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        if (! $this->canRegister->handle()) {
            throw ValidationException::withMessages([
                'email' => 'El registro está cerrado hasta que haya una plaza libre.',
            ]);
        }

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $this->notifyIfCapReached->handle();

        return $user;
    }
}
