# QueueDietPlanGeneration
- Actor: cualquier miembro del hogar
- Trigger: Livewire tras `RequestDietPlan` cuando `created` es true
- Input: DietPlanId
- Output: void
- Puertos: DietPlanGenerationQueue
- Errores: ninguno
- Notas: no genera la dieta ni llama a Gemini. El job de Infrastructure es quien invoca GenerateDietPlan. RequestDietPlan no encola.
