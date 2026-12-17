# RecordBodySnapshot
- Actor: usuario autenticado con perfil
- Trigger: Livewire “Registrar peso”
- Input: UserId del actor, peso kg, % grasa/músculo/agua opcionales, photoPaths (vacío por defecto)
- Output: BodySnapshot persistido con id
- Puertos: ProfileRepository, BodySnapshotRepository
- Errores: ProfileNotFound, InvalidWeight, InvalidCompositionPercent, InvalidPhotoPath
- Notas: IMC desde la altura del perfil. recordedAt = ahora. La pantalla de báscula solo rellena el formulario y no llama a este caso de uso. Las fotos solo viven hasta que el job termina de leerlas; no se guardan en el snapshot.
