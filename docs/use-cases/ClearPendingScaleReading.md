# ClearPendingScaleReading
- Actor: usuario autenticado
- Trigger: Livewire antes de despachar una nueva interpretación
- Input: UserId del actor
- Output: void
- Puertos: PendingScaleReadingStore
- Errores: ninguno
- Notas: evita pre-rellenar con la lectura anterior. Confirmación no depende de este caso de uso.
