# RecordBodySnapshot
- Actor: usuario autenticado con perfil
- Trigger: Livewire “Registrar peso” o confirmación de lectura de báscula
- Input: UserId del actor, peso kg, % grasa/músculo/agua opcionales, origen (manual por defecto), photoPaths (vacío por defecto)
- Output: BodySnapshot persistido con id
- Puertos: ProfileRepository, BodySnapshotRepository
- Errores: ProfileNotFound, InvalidWeight, InvalidCompositionPercent, InvalidPhotoPath
- Notas: IMC desde la altura del perfil. recordedAt = ahora. La UI de báscula pasa origen scale_ai. Las fotos solo viven hasta que el job termina de leerlas; no se guardan en el snapshot.
