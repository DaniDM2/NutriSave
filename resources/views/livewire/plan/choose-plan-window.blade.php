<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-16">
    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Ventana del plan</h1>
    <p class="mt-2 text-sm text-stone-600">
        Elige la duración y los días. Al salir de esta página se pierden.
    </p>

    @if ($activePlanGeneratedOn !== null)
        <p class="mt-6 flex items-start gap-2 text-sm text-emerald-800" data-status="ok">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
            </svg>
            <span>Hay un plan vigente. Generada el {{ $activePlanGeneratedOn }}.</span>
        </p>
    @endif

    @if (! $hasHousehold)
        <p class="mt-6 text-sm text-stone-600">Crea un hogar para elegir la ventana del plan.</p>
    @else
        <form wire:submit="review" class="mt-10 max-w-md space-y-8">
            <fieldset>
                <legend class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Duración</legend>
                <div class="mt-3 space-y-2">
                    @foreach ($this->durations() as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-stone-900">
                            <input
                                type="radio"
                                name="duration"
                                value="{{ $value }}"
                                wire:model.live="duration"
                                class="text-emerald-700 focus:ring-emerald-700"
                            >
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('duration')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror

                @if ($duration === 'custom')
                    <div class="mt-4">
                        <label for="customDays" class="block text-sm font-medium text-stone-700">Número de días</label>
                        <input
                            id="customDays"
                            type="number"
                            min="1"
                            max="28"
                            wire:model="customDays"
                            class="mt-1 w-full max-w-24 rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                        >
                        @error('customDays')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            </fieldset>

            <fieldset>
                <legend class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Días</legend>
                <p class="mt-2 text-sm text-stone-600">Elige al menos uno.</p>
                <button
                    type="button"
                    wire:click="selectAllDays"
                    class="mt-3 text-sm font-medium text-emerald-800 hover:text-emerald-950"
                >
                    Seleccionar todos
                </button>
                <div class="mt-3 space-y-2">
                    @foreach ($this->weekdays() as $value => $label)
                        <label class="flex items-center gap-2 text-sm text-stone-900">
                            <input
                                type="checkbox"
                                value="{{ $value }}"
                                wire:model="days"
                                class="text-emerald-700 focus:ring-emerald-700"
                            >
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('days')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('days.*')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <button
                type="submit"
                class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:border-stone-400 sm:w-auto"
            >
                Comprobar
            </button>
        </form>

        @if ($reviewed)
            <section class="mt-10">
                <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Estado de cada miembro</h2>
                <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
                    @foreach ($members as $member)
                        <li wire:key="member-{{ $member['userId'] }}" class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <span class="text-sm text-stone-900">{{ $member['name'] }}</span>
                            <span class="text-sm text-stone-600">{{ $member['label'] }}</span>
                        </li>
                    @endforeach
                </ul>

                @if (! $this->canGenerate())
                    <p class="mt-4 text-sm text-red-700">Falta un perfil o un peso vigente.</p>
                @else
                    @if ($planId !== null && ! $downloadable && $planStatus !== 'failed')
                        <p wire:poll.2s="refreshPlan" class="mt-4 text-sm text-stone-600">Generando la dieta…</p>
                    @endif

                    @if ($planStatus === 'failed')
                        <p class="mt-4 text-sm text-red-700">No se ha podido generar la dieta.</p>
                    @elseif ($generationError !== '')
                        <p class="mt-4 text-sm text-red-700">{{ $generationError }}</p>
                    @endif

                    @if ($downloadable && $planId !== null)
                        <a
                            href="{{ route('diet-plan.download', $planId) }}"
                            class="mt-4 inline-block w-full rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-medium text-white sm:w-auto"
                        >
                            Descargar PDF
                        </a>
                    @endif

                    @if ($planId === null || $planStatus === 'failed')
                        <button
                            type="button"
                            wire:click="generate"
                            class="mt-4 w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white sm:w-auto"
                        >
                            Generar dieta
                        </button>
                    @endif
                @endif
            </section>
        @endif
    @endif
</div>
