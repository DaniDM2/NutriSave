# AnalyzeProgress
- Actor: job Horizon AnalyzeProgressJob
- Trigger: cola, con el id del snapshot recién guardado
- Input: BodySnapshotId, now opcional
- Output: ProgressAnalysis ready (o el ya persistido)
- Puertos: BodySnapshotRepository, ProfileRepository, ProgressAnalysisRepository, AiAgent
- Errores: BodySnapshotNotFound, ProfileNotFound, AiProviderNotConfigured, AiStructuredOutputFailed, ProgressAnalysisAlreadyExists
- Notas: los deltas se calculan en PHP con ProgressChange. El LLM solo escribe summary y recommendation. Si el snapshot ya tiene análisis, no llama a Gemini. `AiStructuredOutputFailed` no guarda fila para que el job reintente. `markFailed` persiste status failed con los deltas cuando se agotan los intentos u otro fallo de dominio.
