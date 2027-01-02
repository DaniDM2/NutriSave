<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Auth\DeleteUser;
use App\Domain\Shared\Exceptions\CannotDeleteHouseholdOwner;
use App\Domain\Shared\Exceptions\UserNotFound;
use Illuminate\Console\Command;

final class DeleteUserCommand extends Command
{
    protected $signature = 'nutrisave:delete-user {email : Correo del usuario a borrar}';

    protected $description = 'Borra un usuario por correo para liberar una plaza de alta';

    public function handle(DeleteUser $deleteUser): int
    {
        $email = (string) $this->argument('email');

        try {
            $deleteUser->handle($email);
        } catch (UserNotFound) {
            $this->error('No hay ningún usuario con ese correo.');

            return self::FAILURE;
        } catch (CannotDeleteHouseholdOwner) {
            $this->error('No se puede borrar al titular mientras el hogar tenga otros miembros. Sácalos primero.');

            return self::FAILURE;
        }

        $this->info("Usuario {$email} borrado.");

        return self::SUCCESS;
    }
}
