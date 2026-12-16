# RenderDietPlanPdf
- Actor: job Horizon GenerateDietPlanJob
- Trigger: el plan está ready y el PDF no está en disco
- Input: DietPlanId
- Output: PdfDocument (A4, filename nutrisave-dieta-{id}.pdf)
- Puertos: DietPlanRepository, HouseholdRepository, UserDirectory, PdfGenerator
- Errores: DietPlanNotFound, InvalidDietMenu, NotHouseholdMember
- Notas: tabla por día y comida, una columna de gramos por miembro del hogar. El disclaimer va en la plantilla. No llama a Gemini. El job guarda el binario en el disco local y escribe pdf_path; si el fichero falta, vuelve a generar el PDF.
