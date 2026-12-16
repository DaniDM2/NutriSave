# ShowPlanWindowReadiness
- Actor: miembro del hogar (o usuario sin hogar)
- Trigger: Livewire “Comprobar” en la ventana del plan
- Input: UserId del actor, now opcional
- Output: PlanWindowReadinessView (un estado por miembro: sin perfil, sin snapshot, caducado, vigente) o null si no pertenece a ningún hogar
- Puertos: HouseholdRepository, ProfileRepository, BodySnapshotRepository, UserDirectory
- Errores: ninguno (ausencia de hogar = null)
- Notas: la duración y los días no entran aquí; los valida Livewire y no se guardan. Caducado = BodySnapshot::isStale con la cadencia del perfil. Sin perfil no se evalúa el snapshot.
