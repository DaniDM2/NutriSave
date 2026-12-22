# GenerateDietPlan
- Actor: job Horizon GenerateDietPlanJob
- Trigger: cola, con el id de un plan pending
- Input: DietPlanId, now opcional
- Output: DietPlan. Ready conserva el JSON y las raciones; el path del PDF sigue null
- Puertos: DietPlanRepository, HouseholdRepository, CollectDietPlanInputs, AiAgent, DietMenuPolicy
- Errores: DietPlanNotFound, NotHouseholdMember, DietPlanInputsChanged, MemberProfileMissing, MemberSnapshotMissing, MemberSnapshotExpired, AiProviderNotConfigured, AiStructuredOutputFailed, InvalidDietMenu, AllergenInMenu, MissingMemberPortion
- Notas: si el estado no es pending, devuelve el plan y no llama a Gemini. Si el hash ya no coincide, marca failed y no llama al agente. El prompt incluye perfil, pesaje actual, pesaje anterior y el análisis ready si existe. Las kcal siguen saliendo de PHP. Una alergia cuyo nombre aparece en un alimento rechaza el menú. Un disgusto no. Cada alimento tiene una ración por miembro y los días coinciden con la ventana. Un fallo de dominio deja el plan en failed, salvo `AiStructuredOutputFailed`: el plan sigue pending para que el job reintente. El job hace 3 intentos (15 s y 30 s entre ellos) y, al agotarlos, marca failed.
