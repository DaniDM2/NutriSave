<section class="mt-10">
    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Historial</h2>

    @if (count($snapshots) === 0)
        <p class="mt-3 text-sm text-stone-600">Aún no hay registros.</p>
    @else
        <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
            @foreach ($snapshots as $snapshot)
                <li wire:key="snapshot-{{ $snapshot['id'] }}" class="px-4 py-3">
                    <p class="text-sm font-medium text-stone-900">
                        {{ $snapshot['weightKg'] }} kg · IMC {{ $snapshot['bmi'] }}
                    </p>
                    <p class="text-sm text-stone-600">{{ $snapshot['recordedAt'] }}</p>
                    @if ($snapshot['bodyFat'] !== null || $snapshot['muscle'] !== null || $snapshot['water'] !== null)
                        <p class="mt-1 text-sm text-stone-500">
                            @if ($snapshot['bodyFat'] !== null)
                                Grasa {{ $snapshot['bodyFat'] }}%
                            @endif
                            @if ($snapshot['muscle'] !== null)
                                · Músculo {{ $snapshot['muscle'] }}%
                            @endif
                            @if ($snapshot['water'] !== null)
                                · Agua {{ $snapshot['water'] }}%
                            @endif
                        </p>
                    @endif
                    @if ($snapshot['analysis'] !== null)
                        @if ($snapshot['analysis']['status'] === 'failed')
                            <p class="mt-2 text-sm text-red-700">No se ha podido analizar el progreso.</p>
                        @else
                            <p class="mt-2 text-sm text-stone-700">{{ $snapshot['analysis']['summary'] }}</p>
                            <p class="mt-1 text-sm text-stone-600">{{ $snapshot['analysis']['recommendation'] }}</p>
                        @endif
                        @if ($snapshot['analysis']['deltas'] !== null)
                            <p class="mt-1 text-sm text-stone-500">{{ $snapshot['analysis']['deltas'] }}</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
