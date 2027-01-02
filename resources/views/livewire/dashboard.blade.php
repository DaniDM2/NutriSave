<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-16">
    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Inicio</h1>

    @if ($generating)
        <p wire:poll.2s="refreshPending" class="mt-6 text-sm text-stone-600">Generando la dieta…</p>
    @endif

    @if (! $hasProfile)
        <p class="mt-6 text-sm text-stone-600">
            Completa tu perfil para generar una dieta.
        </p>
    @elseif (! $hasSnapshot)
        <p class="mt-6 text-sm text-stone-600">
            Registra tu peso para generar una dieta.
        </p>
    @elseif ($isStale)
        <p class="mt-6 flex items-start gap-2 text-sm text-amber-800" data-status="warning">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>
                Tu último peso es de hace {{ $daysSinceRecorded }} días, súbete a la bascula y registra tu peso.
                <a href="{{ route('profile') }}#peso" class="font-medium text-emerald-800 hover:text-emerald-950">Registrar peso</a>
            </span>
        </p>
    @else
        <p class="mt-6 flex items-start gap-2 text-sm text-emerald-800" data-status="ok">
            <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
            </svg>
            <span>Tu peso está vigente.</span>
        </p>
        @if ($hasHousehold)
            <p class="mt-2 text-sm text-stone-600">
                Elige la duración y los días para generar la dieta del hogar.
            </p>
        @endif
    @endif

    @if (! $hasHousehold)
        <p class="mt-2 text-sm text-stone-600">
            Crea un hogar para generar la dieta del hogar.
            <a href="{{ route('household') }}" class="font-medium text-emerald-800 hover:text-emerald-950">Crear hogar</a>
        </p>
    @endif

    <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
        @if ($hasHousehold && $hasProfile && $hasSnapshot && ! $isStale)
            <a
                href="{{ route('plan-window') }}"
                class="inline-block rounded-lg bg-emerald-700 px-4 py-2 text-center text-sm font-medium text-white w-full sm:w-auto"
            >
                Generar dieta
            </a>
        @else
            <button
                type="button"
                disabled
                class="w-full cursor-not-allowed rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white opacity-50 sm:w-auto"
            >
                Generar dieta
            </button>
        @endif

        @if ($latestPlan?->downloadable)
            <a
                href="{{ route('diet-plan.download', $latestPlan->id->value) }}"
                class="inline-block w-full rounded-lg border border-emerald-700 px-4 py-2 text-center text-sm font-medium text-emerald-800 sm:w-auto"
            >
                Descargar PDF
            </a>
        @endif
    </div>

    @if ($hasProfile)
        @include('partials.snapshot-history')
    @endif

    @if ($latestPlan !== null)
        <div class="mt-8">
            @if ($latestPlan->generatedAt !== null)
                <p class="text-sm text-stone-600">Generada el {{ $latestPlan->generatedAt->format('d/m/Y') }}</p>
            @endif

            <div @class(['space-y-8', 'mt-4' => $latestPlan->generatedAt !== null])>
                @foreach ($latestPlan->table->weeks as $week)
                    <section>
                        @if ($week->title !== null)
                            <h2 class="text-sm font-semibold tracking-wide text-emerald-800 uppercase">{{ $week->title }}</h2>
                        @endif
                        <div @class(['overflow-x-auto rounded-2xl border border-stone-200 bg-white', 'mt-3' => $week->title !== null])>
                            <table class="w-full min-w-max border-collapse text-left text-xs sm:text-sm">
                                <thead>
                                    <tr class="border-b border-emerald-800 bg-emerald-700 text-white">
                                        <th class="w-20 px-2 py-1.5 sm:w-28 sm:px-3 sm:py-2"></th>
                                        @foreach ($week->days as $day)
                                            <th class="px-2 py-1.5 font-medium sm:px-3 sm:py-2">{{ $day }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($week->meals as $meal)
                                        <tr class="border-b border-stone-200 last:border-b-0">
                                            <th class="bg-emerald-50 px-2 py-1.5 align-top font-medium text-emerald-800 sm:px-3 sm:py-2">{{ $meal->label }}</th>
                                            @foreach ($meal->cells as $foods)
                                                <td class="px-2 py-1.5 align-top sm:px-3 sm:py-2">
                                                    @foreach ($foods as $food)
                                                        <div @class(['mt-3' => ! $loop->first])>
                                                            <p class="font-medium text-stone-900">{{ $food->name }}</p>
                                                            @foreach ($food->portions as $portion)
                                                                <p class="text-stone-600">{{ $portion }}</p>
                                                            @endforeach
                                                        </div>
                                                    @endforeach
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</div>
