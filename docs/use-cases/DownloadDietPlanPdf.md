# DownloadDietPlanPdf
- Actor: miembro del hogar
- Trigger: GET autenticado de descarga / re-descarga
- Input: UserId del actor, DietPlanId
- Output: PdfDocument con el binario guardado y el nombre nutrisave-dieta-{id}.pdf
- Puertos: DietPlanRepository, HouseholdRepository, DietPlanPdfStore
- Errores: DietPlanNotFound, NotHouseholdMember, DietPlanPdfMissing
- Notas: lee el archivo ya escrito por el job. No llama a Gemini ni vuelve a pintar la plantilla.
