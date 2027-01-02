# LeaveHousehold
- Actor: miembro o titular del hogar
- Trigger: Livewire “Salir del hogar”
- Input: UserId del actor
- Output: void (miembro quitado, titularidad traspasada, o hogar disuelto)
- Puertos: HouseholdRepository, DietPlanRepository, DietPlanPdfStore
- Errores: NotHouseholdMember
- Notas: titular solo → borra los PDF del hogar y luego `delete` (cascade de `diet_plans`); titular con otros → sale y el siguiente en el agregado pasa a owner, los PDF se quedan; miembro → solo se quita, los PDF se quedan. Perfil y snapshots no se tocan.
