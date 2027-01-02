# CanRegisterNewUser
- Actor: visitante (alta pública)
- Trigger: GET `/register` y `CreateNewUser` (Livewire y Fortify `POST /register`)
- Input: ninguno
- Output: `true` si se puede crear una cuenta; `false` si el cupo está lleno
- Puertos: UserDirectory, RegistrationLimit
- Errores: ninguno (`false` = cupo lleno)
- Notas: `MAX_USERS` 0 o ausente = sin tope. El corte de alta sigue en `CreateNewUser`. El aviso al operador cuando el cupo se llena es `NotifyIfRegistrationCapReached`.
