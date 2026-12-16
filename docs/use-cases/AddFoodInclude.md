# AddFoodInclude
- Actor: miembro del hogar
- Trigger: Livewire “Añadir” en alimentos del hogar
- Input: UserId del actor, nombre del alimento
- Output: FoodInclude persistido (con id)
- Puertos: HouseholdRepository, FoodPreferenceRepository
- Errores: NotHouseholdMember, InvalidFoodName, DuplicateFoodInclude
- Notas: cualquier miembro puede añadir; el nombre se recorta; el duplicado no distingue mayúsculas
