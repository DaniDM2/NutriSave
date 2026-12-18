# ListProgressAnalyses
- Actor: usuario autenticado
- Trigger: Livewire mount / refresh del historial de peso
- Input: UserId del actor
- Output: lista de ProgressAnalysisView, mismo orden que los snapshots (más reciente primero)
- Puertos: BodySnapshotRepository, ProgressAnalysisRepository
- Errores: ninguno
- Notas: omite snapshots sin análisis todavía. Incluye ready y failed. No llama a Gemini.
