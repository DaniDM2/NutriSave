# LeaveHousehold
- Actor: miembro o titular del hogar
- Trigger: Livewire “Salir del hogar”
- Input: UserId del actor
- Output: void (miembro quitado, titularidad traspasada, o hogar disuelto)
- Puertos: HouseholdRepository
- Errores: NotHouseholdMember
- Notas: titular solo → `delete` (cascade); titular con otros → sale y el siguiente en el agregado pasa a owner; miembro → solo se quita. Perfil y snapshots no se tocan.
