# ClearPendingScaleReading
- Actor: usuario autenticado
- Trigger: Livewire antes de despachar una nueva interpretación, o al rechazar una lectura lista
- Input: UserId del actor
- Output: void
- Puertos: PendingScaleReadingStore
- Errores: ninguno
- Notas: evita pre-rellenar con la lectura anterior. Rechazar también borra fotos restantes en storage.
