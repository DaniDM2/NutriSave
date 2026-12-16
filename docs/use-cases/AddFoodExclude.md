# AddFoodExclude
- Actor: miembro del hogar
- Trigger: Livewire “Añadir” en exclusiones propias
- Input: UserId del actor, nombre del alimento, ExclusionReason (allergy | dislike)
- Output: FoodExclude persistido (con id), siempre del propio user_id
- Puertos: HouseholdRepository, FoodPreferenceRepository
- Errores: NotHouseholdMember, InvalidFoodName, DuplicateFoodExclude
- Notas: puede coincidir el nombre con un include del hogar o con el exclude de otro miembro; el duplicado es solo entre excludes del mismo usuario, sin distinguir mayúsculas
