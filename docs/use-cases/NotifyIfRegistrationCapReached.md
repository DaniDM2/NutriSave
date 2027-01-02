# NotifyIfRegistrationCapReached
- Actor: sistema (tras un alta)
- Trigger: `CreateNewUser` después de crear la cuenta (Livewire y Fortify `POST /register`)
- Input: ninguno
- Output: void (correo al operador si el recuento alcanza `MAX_USERS`)
- Puertos: UserDirectory, RegistrationLimit, RegistrationCapNotifyRecipient, RegistrationCapNotifier
- Errores: ninguno
- Notas: `MAX_USERS` 0 o destinatario vacío = no avisa. Visitar `/register` o un alta bloqueada no dispara el aviso. Si se libera una plaza y se vuelve a llenar, avisa otra vez. Un fallo de envío no deshace el alta.
