<div class="mx-auto max-w-5xl px-6 py-16">
    <h1 class="text-3xl font-semibold tracking-tight">Inicio</h1>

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

    <div class="mt-4 flex flex-wrap items-center gap-3">
        @if ($hasHousehold && $hasProfile && $hasSnapshot && ! $isStale)
            <a
                href="{{ route('plan-window') }}"
                class="inline-block rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white"
            >
                Generar dieta
            </a>
        @else
            <button
                type="button"
                disabled
                class="cursor-not-allowed rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white opacity-50"
            >
                Generar dieta
            </button>
        @endif

        @if ($latestPlan?->downloadable)
            <a
                href="{{ route('diet-plan.download', $latestPlan->id->value) }}"
                class="inline-block rounded-lg border border-emerald-700 px-4 py-2 text-sm font-medium text-emerald-800"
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
                            <table class="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b border-emerald-800 bg-emerald-700 text-white">
                                        <th class="w-28 px-3 py-2"></th>
                                        @foreach ($week->days as $day)
                                            <th class="px-3 py-2 font-medium">{{ $day }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($week->meals as $meal)
                                        <tr class="border-b border-stone-200 last:border-b-0">
                                            <th class="bg-emerald-50 px-3 py-2 align-top font-medium text-emerald-800">{{ $meal->label }}</th>
                                            @foreach ($meal->cells as $foods)
                                                <td class="px-3 py-2 align-top">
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
