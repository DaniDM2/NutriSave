# Roadmap NutriSave

Documento de producto y de entrega. **No es una guía de implementación en curso:** el código de cada fase se hace después, en una rama y un PR según el desglose de abajo.

El repo es Laravel 12 (onion, Livewire 4, Neuron AI, DOMPDF, Horizon, PostgreSQL). Auth, hogar, perfil y snapshots manuales ya están; faltan dietas y el resto de fases.

## Fuera de alcance (v1)

- Lista de la compra del hogar
- Presupuesto
- Chat libre de la home
- Pagos, app nativa, Bluetooth de básculas, recetario completo, wearables, RAG de Neuron

Se podrán retomar cuando existan el PDF de dietas y el seguimiento.

## Decisiones de producto

- **Hogar compartido:** mismos alimentos en el plan, calorías distintas por persona. Un PDF de hogar en A4 horizontal: una tabla por semana, columnas por día y filas por comida, con el alimento y los gramos de cada miembro en la celda. Sin lista de compra.
- **Alimentos:** el usuario indica qué usar y qué excluir; Gemini usa eso como contexto y **puede proponer extras**. Alergia = veto duro; disgusto = evitar. No hay catálogo global en v1 (los alimentos inventados viven en el JSON del plan).
- **IA de desarrollo:** Google Gemini (tier gratuito de [AI Studio](https://aistudio.google.com/apikey)). Proveedor Neuron: `gemini` (`config/neuron.php` → `NEURON_AI_PROVIDER`). Modelo: `gemini-3.5-flash-lite` (visión + JSON estructurado + español; free tier). No usar `gemini-3-pro-preview` (apagado), `gemini-2.5-flash` (deprecado), ni `gemini-4-neon` / `gemini-4-carbon` / OpenAI de pago. Fallback local: Ollama.
- **TDEE en PHP**, no en el LLM (Mifflin-St Jeor + actividad). El perfil debe incluir **sexo** y **objetivo** (perder / mantener / ganar).
- **Rol de los agentes:** plan y análisis actúan como nutricionista profesional con los datos que reciben (TDEE/macros en PHP; no inventan calorías). Visión de báscula no lleva ese rol.
- **Determinismo:** caché por `input_hash` (snapshots, TDEE, includes/excludes, duración, días, objetivo). Mismo hash → mismo JSON + PDF, **sin llamar a Gemini**. El análisis de progreso no entra en el hash (un peso nuevo ya lo cambia); el primer plan no lo espera, y si ya hay un plan `ready` Generar espera al análisis de ese último peso.
- **PDF desde plantilla Blade + DOMPDF**, nunca generado por la IA.
- **Auth:** Fortify + Livewire 4, sin Jetstream.
- Un usuario, un hogar en v1. Invitación por email.
- **Identidad:** PKs `bigint` como `users.id`. Las asigna Postgres al insertar. Domain solo envuelve el id (`UserId`, `HouseholdId`); no genera UUID ni el siguiente entero. Un agregado nuevo puede ir sin id hasta el `save`.

```mermaid
flowchart LR
  subgraph inputs [Entrada]
    Profile[Perfil y habitos]
    Snap[Snapshot corporal]
    Prefs[Incluir excluir dias]
  end
  subgraph domain [Dominio]
    TDEE[TDEE y macros]
    Hash[Hash de inputs]
    Cache[Plan cacheado]
  end
  subgraph ai [Neuron Gemini]
    Vision[Vision bascula]
    PlanAgent[Plan JSON]
    Analysis[Analisis]
  end
  Pdf[PDF DOMPDF]
  Profile --> TDEE
  Snap --> TDEE
  Prefs --> Hash
  TDEE --> Hash
  Hash -->|mismo hash| Cache
  Hash -->|hash nuevo| PlanAgent
  PlanAgent --> Pdf
  Snap --> Vision
  Snap --> Analysis
```

## Cómo partir ramas y PRs

Convención: `feat/<fase>-<nn>-<slug>` desde `develop`. Un PR, un tema. Merge a `develop`en orden (no stacked PRs). Objetivo de revisión: pocos archivos de un mismo tipo, no “dominio + migración + Livewire + agente + PDF” juntos.

Reglas:

- Dominio (contratos, VOs, tests unitarios) en un PR; persistencia (migración, Eloquent, repo) en el siguiente; UI Livewire después.
- Agentes Neuron con **fakes** en Unit/Feature y en CI por defecto; **no** llamadas reales a Gemini en el suite habitual.
- Smoke opcional contra Gemini real: suite/grupo aparte (`tests/Integration` o `@group gemini`), solo con `GEMINI_KEY` + flag/`--group gemini`; fuera del verde de cada PR.
- Si un PR se acerca a ~15 archivos o mezcla capas, partirlo.
- Cada PR incluye tests del trozo que toca y nada de scope extra.

Ningún paquete nuevo, migración, agente ni pantalla hasta que se abra la primera rama `feat/0-01-fortify-backend`.

## Desglose por fase (rama → PR)

### Fase 0 — Auth y cáscara

- `feat/0-01-fortify-backend` — paquete Fortify, provider, config. Sin vistas custom.
- `feat/0-02-auth-livewire` — login, registro, reset (Livewire + Blade).
- `feat/0-03-dashboard-shell` — layout autenticado, middleware, quitar demo de `Home` / chat de muestra. Dashboard vacío.

### Fase 1 — Hogar, perfil, snapshots manuales

- `feat/1-01-household-domain` — contratos y VOs de hogar / miembro.
- `feat/1-02-household-persistence` — migraciones `households`, `household_members` (`id` bigint), repos Eloquent. `save` inserta y devuelve el agregado con el id de Postgres.
- `feat/1-03-household-ui` — crear hogar, invitar por email, aceptar invitación.
- `feat/1-04-profile-domain` — perfil, sexo, objetivo, hábitos, TDEE (solo fórmulas + tests).
- `feat/1-05-profile-persistence` — migraciones `profiles`, `body_snapshots`.
- `feat/1-06-profile-ui` — formulario crear/editar (sexo, nacimiento, altura, actividad, deportes, objetivo, cadencia; **sin peso**). Dashboard: aviso + botón “Generar dieta” deshabilitado si falta el perfil. El veto real al generar queda en `feat/4-05`.
- `feat/1-07-snapshot-ui` — registro manual de peso y composición; aviso **in-app** de snapshot caducado (cadencia 7/14/30). Recordatorio por email/cron fuera de v1.
- `feat/1-08-household-leave-domain` — salir / expulsar: `removeMember` con traspaso de titularidad, `HouseholdRepository::delete`, casos de uso `LeaveHousehold` y `RemoveHouseholdMember` (+ tests).
- `feat/1-09-household-leave-ui` — botones Salir / Expulsar en ManageHousehold; seeder de usuarios de prueba.

### Fase 2 — Visión de báscula

- `feat/2-01-ai-port-structured` — ampliar `AiAgent` con `structured` (sin imágenes aún) + adapter Neuron y tests con fake.
- `feat/2-02-gemini-dev-config` — `.env.example` / README / default de `config/neuron.php`: `NEURON_AI_PROVIDER=gemini`, `GEMINI_MODEL=gemini-3.5-flash-lite`.
- `feat/2-03-ai-port-vision` — `interpretImages` + `ImageContent` en Infrastructure.
- `feat/2-04-scale-agent-job` — `ScaleReadingAgent`, DTO nullable, job Horizon.
- `feat/2-05-scale-ui` — subida de fotos, pre-relleno, confirmación del usuario.

### Fase 3 — Preferencias y ventana del plan (sin presupuesto)

- `feat/3-01-preferences-persistence` — includes de **hogar**, excludes de **persona** (`allergy` | `dislike`).
- `feat/3-02-preferences-ui` — formulario incluir / excluir.
- `feat/3-03-plan-window-ui` — duración (semanal, bisemanal, N días) y días (p. ej. L–V). Validar snapshot vigente por miembro.

### Fase 4 — Generación determinista y PDF

- `feat/4-01-diet-plan-persistence` — `diet_plans` + `diet_plan_servings`, índice único `input_hash` por hogar.
- `feat/4-02-diet-plan-agent` — DTO structured (día → comida → alimento + gramos **por miembro**). Sin lista de compra ni presupuesto en el schema.
- `feat/4-03-generate-use-case` — hash, caché, job. Si el hash existe, no llamar a Gemini.
- `feat/4-04-diet-pdf` — vista Blade A4 horizontal (tabla por semana: columnas por día, filas por comida, gramos por miembro en la celda) + `DomPdfGenerator`.
- `feat/4-05-generate-ui` — botón generar, estado cola, descarga / re-descarga.
- `feat/4-06-diet-plan-nutritionist-role` — rol profesional en `DietPlanAgent` `instructions()` + decisión en ROADMAP. Sin schema ni UI.

### Fase 5 — Análisis tras cada pesaje

- `feat/5-00-gemini-smoke` — suite opt-in (`tests/Integration` / `@group gemini`), skip sin key/flag: 1 `structured` real de **dieta** (schema del plan, gramos por miembro) + 1 de **báscula** (visión/structured). Aserciones de forma, no texto fijo. Documentar en README cómo lanzarlo. Sin CI por defecto. Sin cambios de dominio/UI.
- `feat/5-01-progress-persistence` — `progress_analyses`, un análisis por snapshot.
- `feat/5-02-progress-agent` — job tras cada peso; el prompt del plan siguiente incluye el análisis, el perfil y el pesaje actual y el anterior. El primer plan del hogar no espera análisis. Las kcal siguen en PHP. Mismo rol profesional que el planificador. Ampliar el smoke de `5-00` con 1 caso de análisis si hace falta (mismo grupo; no otro PR de tests).
- `feat/5-03-progress-ui` — al guardar, popup con el texto cuando el análisis está listo, y anexo de ese análisis bajo cada fila del historial.

## Modelo de datos (v1)

- **households**, **household_members** (owner / member). PKs y FKs `bigint`, igual que `users`.
- **profiles**: sexo, fecha de nacimiento, altura, actividad, deportes, objetivo, cadencia
- **body_snapshots**: peso, IMC calculado, % opcionales
- **food_preferences**: include hogar; exclude persona
- **diet_plans**: `household_id`, `input_hash`, días, JSON, path PDF, estado
- **diet_plan_servings**: día / comida / alimento / miembro
- **progress_analyses**: `user_id`, `body_snapshot_id` único, `previous_body_snapshot_id` nullable, `summary`, `recommendation`, deltas nullable (peso, grasa, músculo, agua), `status` (`ready` | `failed`)

## Pendiente: tablas del esqueleto (revisar y decidir)

Laravel y Neuron crean tablas que **hoy no usa NutriSave** con Redis (`SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`). No son dominio; son inercia del starter. Dejarlas hasta tener el PDF de dietas y el seguimiento; entonces decidir si se quedan (fallback de driver / features de Neuron) o se eliminan con una migración `drop`.

| Tabla | Origen | Uso actual | Criterio |
| --- | --- | --- | --- |
| `sessions` | Laravel | Vacía (sesiones en Redis) | ¿Compromiso permanente con Redis? Si sí, se puede dropear. |
| `cache`, `cache_locks` | Laravel | Vacías (caché en Redis) | Igual. La caché de planes v1 será `diet_plans.input_hash`, no esta tabla. |
| `jobs`, `job_batches` | Laravel | Vacías (cola en Redis + Horizon) | Igual. `failed_jobs` **sí se usa**: no tocarla. |
| `chat_messages` | Neuron | Vacía; chat libre fuera de v1 | ¿Algún agente usará historial Eloquent de Neuron? Si no, dropear y dejar de cargar `database/migrations/neuron`. |
| `workflow_store` | Neuron | Vacía | ¿Workflows persistidos de Neuron, o solo jobs + `diet_plans`? Si lo segundo, dropear. |

`users`, `password_reset_tokens` y `failed_jobs` se quedan. No mezclar este recorte con un PR de dominio o UI.

## Anexo: correo (de cara a futuro)

Fortify (reset de contraseña) e `feat/1-03-household-ui` (invitar por email) usan el mailer de Laravel. **No hay fase ni PR de “montar un servidor de correo”.**

- **Local / v1 de desarrollo:** `MAIL_MAILER=log` (`.env.example`). El mensaje no sale a internet; queda en `storage/logs/laravel.log` (asunto, cuerpo, enlace de aceptar).
- **Tests:** `MAIL_MAILER=array` (`phpunit.xml`) + `Notification::fake()`. Nada de SMTP en CI.
- **Producción / staging (cuando alguien deba recibir el mail de verdad):** no un SMTP propio. Un proveedor (Resend, Amazon SES, Postmark, Mailgun o SMTP del host) y `MAIL_FROM_ADDRESS` de un dominio verificado. Solo cambiar `.env`; no mezclar con un PR de dominio o UI.
- **Opcional en local:** Mailpit/Mailhog en el puerto `2525` del `.env.example` para ver el HTML. No es requisito de ninguna fase.
