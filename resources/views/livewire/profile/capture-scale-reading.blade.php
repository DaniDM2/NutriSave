<section class="mt-8 max-w-md rounded-2xl border border-stone-200 bg-white p-5">
    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Fotos de la báscula</h2>
    <p class="mt-2 text-sm text-stone-600">
        O sube fotos de la báscula (la pantalla puede ciclar peso y porcentajes).
    </p>

    @if ($status)
        <p @class([
            'mt-4 text-sm',
            'text-emerald-800' => $status === 'Peso registrado.',
            'text-red-700' => $status !== 'Peso registrado.',
        ])>{{ $status }}</p>
    @endif

    @if ($allowFallbackRetry && ! $interpreting)
        <button
            type="button"
            wire:click="retryWithFallback"
            class="mt-3 rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:border-stone-400"
        >
            Reintentar con el modelo alternativo
        </button>
    @endif

    @if ($interpreting)
        <p wire:poll.2s="pullReading" class="mt-4 text-sm text-stone-600">
            Leyendo la báscula…
        </p>
    @elseif ($ready)
        <form wire:submit="confirm" class="mt-4 space-y-4">
            <p class="text-sm text-stone-600">Revisa los valores y confirma.</p>

            <div>
                <label for="scaleWeightKg" class="block text-sm font-medium text-stone-700">Peso (kg)</label>
                <input
                    id="scaleWeightKg"
                    type="number"
                    step="0.1"
                    min="20"
                    max="400"
                    wire:model="weightKg"
                    required
                    class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                >
                @error('weightKg')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="scaleBodyFat" class="block text-sm font-medium text-stone-700">Grasa corporal (%)</label>
                <input
                    id="scaleBodyFat"
                    type="number"
                    step="0.1"
                    min="0"
                    max="100"
                    wire:model="bodyFat"
                    class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                >
                @error('bodyFat')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="scaleMuscle" class="block text-sm font-medium text-stone-700">Músculo (%)</label>
                <input
                    id="scaleMuscle"
                    type="number"
                    step="0.1"
                    min="0"
                    max="100"
                    wire:model="muscle"
                    class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                >
                @error('muscle')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="scaleWater" class="block text-sm font-medium text-stone-700">Agua (%)</label>
                <input
                    id="scaleWater"
                    type="number"
                    step="0.1"
                    min="0"
                    max="100"
                    wire:model="water"
                    class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                >
                @error('water')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800"
            >
                Confirmar peso
            </button>
        </form>
    @else
        <form wire:submit="interpret" class="mt-4 space-y-4">
            <div>
                <input
                    id="scalePhotos"
                    type="file"
                    wire:model="photos"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                >
                <label
                    for="scalePhotos"
                    class="inline-flex cursor-pointer rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:border-stone-400"
                >
                    Elegir archivos
                </label>
                @if (count($photos) > 0)
                    <ul class="mt-2 space-y-1 text-sm text-stone-600">
                        @foreach ($photos as $photo)
                            <li>{{ $photo->getClientOriginalName() }}</li>
                        @endforeach
                    </ul>
                @endif
                @error('photos')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
                @error('photos.*')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800"
            >
                Leer báscula
            </button>
        </form>
    @endif
</section>
