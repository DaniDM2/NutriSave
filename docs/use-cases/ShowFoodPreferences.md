# ShowFoodPreferences
- Actor: miembro del hogar (o usuario sin hogar)
- Trigger: Livewire pantalla “Preferencias”
- Input: UserId del actor
- Output: FoodPreferencesView (includes del hogar y excludes de todos los miembros, con nombre) o null si no pertenece a ningún hogar
- Puertos: HouseholdRepository, FoodPreferenceRepository, UserDirectory
- Errores: ninguno (ausencia de hogar = null)
- Notas: ver las exclusiones ajenas no permite borrarlas; eso lo rechaza RemoveFoodExclude
