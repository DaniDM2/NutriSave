# DeleteUser
- Actor: operador (artisan)
- Trigger: `php artisan nutrisave:delete-user {email}`
- Input: email del usuario
- Output: void (cuenta borrada; el recuento de altas baja)
- Puertos: UserDirectory, UserRemover, HouseholdRepository; orquesta LeaveHousehold
- Errores: UserNotFound, CannotDeleteHouseholdOwner
- Notas: un miembro sale del hogar y luego se borra. El titular solo disuelve el hogar (PDF incluidos) y se borra. Si el titular tiene otros miembros, no se borra: hay que sacar a esos miembros antes. Perfil, snapshots, preferencias, dietas y análisis caen por `cascadeOnDelete`. `household_members.user_id` no hace cascade.
