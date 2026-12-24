# RecordBodySnapshot
- Actor: usuario autenticado con perfil
- Trigger: Livewire “Registrar peso”
- Input: UserId del actor, peso kg, % grasa/músculo/agua opcionales
- Output: BodySnapshot persistido con id
- Puertos: ProfileRepository, BodySnapshotRepository
- Errores: ProfileNotFound, InvalidWeight, InvalidCompositionPercent
- Notas: IMC desde la altura del perfil. recordedAt = ahora. La pantalla de báscula solo rellena el formulario y no llama a este caso de uso. Las fotos de la báscula son temporales hasta que el job las lee; no se persisten. Tras guardar, Livewire llama a QueueProgressAnalysis; este caso de uso no encola.
