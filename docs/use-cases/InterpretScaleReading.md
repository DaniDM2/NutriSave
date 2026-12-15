# InterpretScaleReading
- Actor: usuario autenticado con fotos de báscula
- Trigger: job Horizon `InterpretScaleReadingJob` (UI en feat/2-05)
- Input: lista de AiImage (path + mime)
- Output: ScaleReading (peso kg y % grasa/músculo/agua, todos nullable)
- Puertos: AiAgent
- Errores: AiProviderNotConfigured, InvalidAiImage, AiStructuredOutputFailed
- Notas: no persiste BodySnapshot. El job deja el resultado en PendingScaleReadingStore (Ready o Failed) para pre-relleno. Confirmación del usuario en la UI. Null si Gemini no lee un valor.
