# ShowDietPlanProgress
- Actor: miembro del hogar
- Trigger: Livewire hace poll mientras la dieta no está lista
- Input: UserId del actor, DietPlanId
- Output: DietPlanProgress (id, estado, downloadable)
- Puertos: DietPlanRepository, HouseholdRepository, DietPlanPdfStore
- Errores: DietPlanNotFound, NotHouseholdMember
- Notas: downloadable solo si el estado es ready, hay ruta y el archivo existe. No llama a Gemini ni regenera el PDF.
