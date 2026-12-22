# CollectDietPlanInputs
- Actor: miembro del hogar
- Trigger: RequestDietPlan y GenerateDietPlan
- Input: hogar, ventana (duración y weekdays), now
- Output: DietPlanInputs (includes, TDEE, perfil, snapshot actual y anterior, análisis ready si existe, días derivados)
- Puertos: ProfileRepository, BodySnapshotRepository, FoodPreferenceRepository, ProgressAnalysisRepository
- Errores: NotHouseholdMember, MemberProfileMissing, MemberSnapshotMissing, MemberSnapshotExpired
- Notas: TDEE se calcula en PHP con la fecha de now. El hash no incluye perfil extra, pesaje anterior ni análisis. Un miembro sin perfil no llega a mirar su snapshot. Caducado = BodySnapshot::isStale.
