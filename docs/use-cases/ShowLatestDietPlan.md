# ShowLatestDietPlan
- Actor: miembro del hogar
- Trigger: Livewire mount del inicio
- Input: UserId del miembro
- Output: LatestDietPlanView (id, fecha de generación, downloadable, tabla de DietPlanTable) o null si no hay hogar o no hay plan listo
- Puertos: HouseholdRepository, DietPlanRepository, UserDirectory, DietPlanPdfStore
- Errores: ninguno
- Notas: el plan es el ready más reciente del hogar. Un pendiente más nuevo no lo tapa. downloadable solo si el estado es ready, hay ruta y el archivo existe. Las semanas las arma DietPlanTable con los miembros en orden del hogar. No llama a Gemini ni regenera el PDF.
