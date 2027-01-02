# ShowPendingDietPlan
- Actor: miembro del hogar
- Trigger: Livewire mount o poll en /plan e Inicio
- Input: UserId del miembro
- Output: DietPlanProgress (id, estado, downloadable) o null si no hay hogar o no hay plan pending
- Puertos: HouseholdRepository, DietPlanRepository, DietPlanPdfStore
- Errores: ninguno
- Notas: el pending es el del hogar. Si hay varios hashes, el de id más alto. Un ready o failed no cuenta. downloadable solo si el estado es ready, hay ruta y el archivo existe. No llama a Gemini ni regenera el PDF.
