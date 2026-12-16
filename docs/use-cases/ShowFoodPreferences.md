# ShowFoodPreferences
- Actor: miembro del hogar (o usuario sin hogar)
- Trigger: Livewire pantalla “Preferencias”
- Input: UserId del actor
- Output: FoodPreferencesView (includes del hogar y excludes del actor) o null si no pertenece a ningún hogar
- Puertos: HouseholdRepository, FoodPreferenceRepository
- Errores: ninguno (ausencia de hogar = null)
- Notas: los excludes de otros miembros no se incluyen
