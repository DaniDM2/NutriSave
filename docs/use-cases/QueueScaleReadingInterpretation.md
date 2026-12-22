# QueueScaleReadingInterpretation
- Actor: usuario autenticado
- Trigger: Livewire tras validar fotos de báscula, limpiar pending y guardar las imágenes temporales
- Input: UserId del actor, lista de AiImage (path + mime)
- Output: void
- Puertos: ScaleReadingInterpretationQueue
- Errores: ninguno
- Notas: no lee las fotos ni llama a Gemini. El job de Infrastructure es quien invoca InterpretScaleReading. Las fotos las guarda Presentation; este caso de uso solo encola.
