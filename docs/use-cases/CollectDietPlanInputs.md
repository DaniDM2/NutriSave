# CollectDietPlanInputs
- Actor: miembro del hogar
- Trigger: RequestDietPlan y GenerateDietPlan
- Input: hogar, ventana (duración y weekdays), now
- Output: DietPlanInputs (includes, TDEE y snapshot de cada miembro, días derivados)
- Puertos: ProfileRepository, BodySnapshotRepository, FoodPreferenceRepository
- Errores: NotHouseholdMember, MemberProfileMissing, MemberSnapshotMissing, MemberSnapshotExpired
- Notas: TDEE se calcula en PHP con la fecha de now. Un miembro sin perfil no llega a mirar su snapshot. Caducado = BodySnapshot::isStale.
