# InterpretScaleReading
- Actor: usuario autenticado con fotos de báscula
- Trigger: job Horizon `InterpretScaleReadingJob` (UI en feat/2-05)
- Input: lista de AiImage (path + mime)
- Output: ScaleReading (peso kg y % grasa/músculo/agua, todos nullable)
- Puertos: AiAgent
- Errores: AiProviderNotConfigured, InvalidAiImage, AiStructuredOutputFailed
- Notas: no persiste BodySnapshot. El job deja el resultado en PendingScaleReadingStore (Ready o Failed) para pre-relleno. Ante `AiStructuredOutputFailed` no marca Failed: reintenta hasta 2 intentos (15 s y 30 s entre ellos) y solo el último fallo deja Failed y borra las fotos. Otro fallo de dominio marca Failed al momento y borra las fotos. Null si Gemini no lee un valor.
