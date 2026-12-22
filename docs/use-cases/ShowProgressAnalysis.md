# ShowProgressAnalysis
- Actor: usuario autenticado que registró el peso
- Trigger: Livewire poll / pull tras AnalyzeProgressJob
- Input: UserId del actor, BodySnapshotId
- Output: ProgressAnalysisView (ready o failed) o null si el snapshot no es suyo, no existe, o el análisis aún no está persistido
- Puertos: BodySnapshotRepository, ProgressAnalysisRepository
- Errores: ninguno
- Notas: no llama a Gemini. Null mientras no hay fila (el job aún no terminó). No expone análisis de otro usuario.
