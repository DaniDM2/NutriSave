# ShowActiveDietPlan
- Actor: miembro del hogar
- Trigger: consulta de plan vigente antes de generar
- Input: UserId del miembro, now opcional
- Output: ActiveDietPlanView (id, generatedAt, durationDays) o null si no hay hogar, no hay ready, el último ready no tiene fecha, o ya no cubre now
- Puertos: HouseholdRepository, DietPlanRepository
- Errores: ninguno
- Notas: el plan activo es el ready más reciente del hogar, con generatedAt, y aún dentro de generatedAt + durationDays. Misma comparación que BodySnapshot::isStale: cubre hasta el instante en que se cumplen esos días. Un ready más nuevo ya caducado no cede el sitio a uno más antiguo. ShowLatestDietPlan no cambia: Inicio sigue mostrando el último menú ready.
