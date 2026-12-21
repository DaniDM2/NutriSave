<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-16">
    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Inicio</h1>

    @if (! $hasProfile)
        <p class="mt-6 text-sm text-stone-600">
            Completa tu perfil para generar una dieta.
        </p>
    @elseif (! $hasSnapshot)
        <p class="mt-6 text-sm text-stone-600">
            Registra tu peso para generar una dieta.
        </p>
    @elseif ($isStale)
        <p class="mt-6 text-sm text-stone-600">
            Tu último peso es de hace {{ $daysSinceRecorded }} días, súbete a la bascula y registra tu peso.
        </p>
    @else
        <p class="mt-6 text-sm text-stone-600">
            Tu peso está vigente.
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
