# RemoveHouseholdMember
- Actor: titular del hogar
- Trigger: Livewire “Expulsar” en la fila de un miembro
- Input: UserId del actor, UserId del objetivo
- Output: void (objetivo quitado de `household_members`)
- Puertos: HouseholdRepository
- Errores: NotHouseholdOwner, NotHouseholdMember, CannotRemoveHouseholdOwner
- Notas: no se puede expulsar al titular ni a uno mismo (el titular es owner); perfil y snapshots del expulsado no se tocan.
