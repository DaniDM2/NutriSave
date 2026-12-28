# RequestDietPlan
- Actor: cualquier miembro del hogar
- Trigger: Livewire “Generar dieta” en la ventana del plan
- Input: UserId del actor, duración (1–28), weekdays (mon…sun), now opcional
- Output: DietPlanTicket (id, estado, created). created es true solo cuando hay que encolar el job
- Puertos: HouseholdRepository, CollectDietPlanInputs, DietPlanRepository, ProgressAnalysisRepository, DietPlanPdfStore
- Errores: NotHouseholdMember, InvalidDuration, InvalidWeekdays, MemberProfileMissing, MemberSnapshotMissing, MemberSnapshotExpired, ProgressAnalysisPending
- Notas: el hash cubre duración, weekdays, includes, excludes, objetivo, snapshot (peso y recorded_at) y TDEE. El análisis no entra en el hash. Mismo hash en pending no crea otro plan ni llama a Gemini. Mismo hash en ready tampoco crea otro plan; created queda true solo si falta el PDF (`pdfPath` null o el archivo no existe), para que Livewire reencole el job y se vuelva a pintar sin Gemini. Failed vuelve a pending y created queda true. El primer plan del hogar no espera análisis. Si ya hay un plan ready, Generar espera a que cada miembro tenga análisis (ready o failed) del último peso. Restaurar un PDF no espera al análisis. Este caso de uso no despacha el job. Si created es true, Livewire llama a QueueDietPlanGeneration.
