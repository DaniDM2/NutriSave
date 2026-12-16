# RemoveFoodInclude
- Actor: miembro del hogar
- Trigger: Livewire “Quitar” en un include del hogar
- Input: UserId del actor, id de la preferencia
- Output: void (include borrado)
- Puertos: HouseholdRepository, FoodPreferenceRepository
- Errores: NotHouseholdMember, InvalidFoodPreferenceId, FoodPreferenceNotFound
- Notas: si el id no es un include de su hogar (otro hogar, un exclude o inexistente) lanza FoodPreferenceNotFound y no borra nada
