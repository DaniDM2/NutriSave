# RemoveFoodExclude
- Actor: miembro del hogar
- Trigger: Livewire “Quitar” en una exclusión propia
- Input: UserId del actor, id de la preferencia
- Output: void (exclude borrado)
- Puertos: HouseholdRepository, FoodPreferenceRepository
- Errores: NotHouseholdMember, InvalidFoodPreferenceId, FoodPreferenceNotFound
- Notas: solo borra excludes del propio user_id; el id de otro miembro, un include o uno inexistente lanza FoodPreferenceNotFound y no borra nada
