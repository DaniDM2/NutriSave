# RequestDietPlan
- Actor: cualquier miembro del hogar
- Trigger: Livewire “Generar dieta” en la ventana del plan
- Input: UserId del actor, duración (1–28), weekdays (mon…sun), now opcional
- Output: DietPlanTicket (id, estado, created). created es true solo cuando hay que encolar el job
- Puertos: HouseholdRepository, CollectDietPlanInputs, DietPlanRepository
- Errores: NotHouseholdMember, InvalidDuration, InvalidWeekdays, MemberProfileMissing, MemberSnapshotMissing, MemberSnapshotExpired
- Notas: el hash cubre duración, weekdays, includes, excludes, objetivo, snapshot (peso y recorded_at) y TDEE. Mismo hash en ready o pending no crea otro plan ni llama a Gemini. Failed vuelve a pending y created queda true. Este caso de uso no despacha el job.
