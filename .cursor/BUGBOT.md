# NutriSave review rules

Laravel 12 onion app. Review against the linked rules. Flag architecture leaks, missing tests, and product rules. Do not nitpick formatting: Pint owns style.

## Must flag

- Domain importing Laravel, Neuron, Livewire, Eloquent, `config()`, or `env()`.
- Application using Eloquent, Neuron, Blade, facades, jobs, or `config()`.
- Presentation injecting `AiAgent`, Neuron, Eloquent, or PDF adapters instead of Application use cases.
- TDEE, BMI, or macros calculated by the LLM. Those formulas live in PHP Domain.
- Real Gemini/Neuron calls, API keys, or network I/O in Unit/Feature tests. CI uses fakes. Gemini smoke stays opt-in and out of the PR suite.
- A PR that mixes layers or ships more than one ROADMAP topic.
- Bindings of Domain ports outside `DomainServiceProvider`.

## Rules

- [architecture](rules/architecture.mdc)
- [domain](rules/domain.mdc)
- [application](rules/application.mdc)
- [infrastructure](rules/infrastructure.mdc)
- [presentation](rules/presentation.mdc)
- [testing](rules/testing.mdc)
