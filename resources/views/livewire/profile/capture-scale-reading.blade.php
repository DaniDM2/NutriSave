<section class="mt-8 max-w-md rounded-2xl border border-stone-200 bg-white p-4 sm:p-5">
    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Fotos de la báscula</h2>
    <p class="mt-2 text-sm text-stone-600">
        Sube fotos de la báscula (la pantalla puede ciclar peso y porcentajes).
    </p>

    @if ($status)
        <p @class([
            'mt-4 text-sm',
            'text-emerald-800' => $status === 'Valores copiados. Revisa el formulario y registra el peso.',
            'text-red-700' => $status !== 'Valores copiados. Revisa el formulario y registra el peso.',
        ])>{{ $status }}</p>
    @endif

    @if ($interpreting)
        <p wire:poll.2s="pullReading" class="mt-4 text-sm text-stone-600">
            Leyendo la báscula…
        </p>
    @elseif ($ready)
        <div class="mt-4 space-y-3 text-sm text-stone-700">
            <p>Peso (kg): {{ $weightKg ?? 'No leído' }}</p>
            <p>Grasa corporal (%): {{ $bodyFat ?? 'No leído' }}</p>
            <p>Músculo (%): {{ $muscle ?? 'No leído' }}</p>
            <p>Agua (%): {{ $water ?? 'No leído' }}</p>

            <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                <button
                    type="button"
                    wire:click="accept"
                    class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
                >
                    Aceptar lectura
                </button>
                <button
                    type="button"
                    wire:click="reject"
                    class="w-full rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:border-stone-400 sm:w-auto"
                >
                    Rechazar lectura
                </button>
            </div>
        </div>
    @else
        <form wire:submit="interpret" class="mt-4 space-y-4">
            <div>
                <p class="mb-2 text-sm text-stone-600">Máximo 5 fotos (JPEG, PNG o WebP).</p>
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
                    class="inline-flex w-full cursor-pointer justify-center rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:border-stone-400 sm:w-auto"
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
                class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
            >
                Leer báscula
            </button>
        </form>
    @endif
</section>
