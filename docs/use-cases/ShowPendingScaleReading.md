# ShowPendingScaleReading
- Actor: usuario autenticado que subió fotos de báscula
- Trigger: Livewire poll / pull tras InterpretScaleReadingJob
- Input: UserId del actor
- Output: PendingScaleReading (Ready o Failed) o null si aún no hay resultado
- Puertos: PendingScaleReadingStore
- Errores: ninguno
- Notas: no persiste BodySnapshot. TTL del store ~15 min.
