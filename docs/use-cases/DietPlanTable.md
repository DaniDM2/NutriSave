# DietPlanTable
- Actor: RenderDietPlanPdf
- Trigger: hay un plan con raciones que pintar en el PDF
- Input: DietPlan y miembros del hogar (id y nombre, en orden del hogar)
- Output: semanas. Cada una tiene título solo si hay más de una (`Semana 1`, `Semana 2`), columnas con el día corto y filas de comidas. La celda lista cada alimento y, debajo, `Nombre · 60 g` por miembro que tiene ración. Celda vacía si ese día no tiene esa comida.
- Puertos: ninguno
- Errores: ninguno
- Notas: la semana es `intdiv(dayIndex, 7)`, el mismo corte que PlanWindow. La etiqueta de columna es el día (`Lunes`), no `Semana 2 · Lunes`. Orden de comidas: desayuno, comida, cena, tentempié. No llama a Gemini.
