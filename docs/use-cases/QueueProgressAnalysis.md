# QueueProgressAnalysis
- Actor: usuario autenticado
- Trigger: Livewire tras `RecordBodySnapshot` cuando el snapshot tiene id
- Input: BodySnapshotId
- Output: void
- Puertos: ProgressAnalysisQueue
- Errores: ninguno
- Notas: no analiza ni llama a Gemini. El job de Infrastructure es quien invoca AnalyzeProgress. RecordBodySnapshot no encola.
