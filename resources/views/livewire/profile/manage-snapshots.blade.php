<section id="peso" class="mt-16">
    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Peso</h2>
    <p class="mt-2 text-sm text-stone-600">
        Registro de peso y composición. El IMC se calcula con la altura de tu perfil.
    </p>

    @if ($status)
        <p class="mt-4 text-sm text-emerald-800">{{ $status }}</p>
    @endif

    @if ($isStale)
        <p class="mt-4 text-sm text-stone-600">
            Tu último peso es de hace {{ $daysSinceRecorded }} días (cadencia cada {{ $cadenceDays }}).
        </p>
    @endif

    @if (! $hasProfile)
        <p class="mt-6 text-sm text-stone-600">
            Completa tu perfil para registrar el peso.
        </p>
    @else
        <livewire:profile.capture-scale-reading />

        <form wire:submit="save" class="mt-8 max-w-md space-y-4">
            <div>
                <label for="weightKg" class="block text-sm font-medium text-stone-700">Peso (kg)</label>
                <input
                    id="weightKg"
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
                <label for="bodyFat" class="block text-sm font-medium text-stone-700">Grasa corporal (%)</label>
                <input
                    id="bodyFat"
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
                <label for="muscle" class="block text-sm font-medium text-stone-700">Músculo (%)</label>
                <input
                    id="muscle"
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
                <label for="water" class="block text-sm font-medium text-stone-700">Agua (%)</label>
                <input
                    id="water"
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
                class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
            >
                Registrar peso
            </button>
        </form>

        @include('partials.snapshot-history')
    @endif

    @if ($analysisPending && ! $showAnalysisPopup)
        <span wire:poll.2s="pullAnalysis" class="hidden"></span>
    @endif

    @if ($showAnalysisPopup)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-stone-900/40 px-4"
            wire:click.self="dismissAnalysis"
            role="dialog"
            aria-modal="true"
            aria-labelledby="progress-analysis-title"
        >
            <div class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-lg">
                <h2 id="progress-analysis-title" class="text-lg font-semibold text-stone-900">
                    Análisis de progreso
                </h2>

                @if ($analysisPending)
                    <p wire:poll.2s="pullAnalysis" class="mt-2 text-sm text-stone-600">
                        Analizando tu progreso…
                    </p>
                @elseif ($analysisStatus === 'failed')
                    <p class="mt-2 text-sm text-red-700">No se ha podido analizar el progreso.</p>
                    @if ($analysisDeltas)
                        <p class="mt-2 text-sm text-stone-500">{{ $analysisDeltas }}</p>
                    @endif
                @else
                    <p class="mt-2 text-sm text-stone-700">{{ $analysisSummary }}</p>
                    <p class="mt-2 text-sm text-stone-600">{{ $analysisRecommendation }}</p>
                    @if ($analysisDeltas)
                        <p class="mt-2 text-sm text-stone-500">{{ $analysisDeltas }}</p>
                    @endif
                @endif

                <div class="mt-6 flex justify-end">
                    <button
                        type="button"
                        wire:click="dismissAnalysis"
                        class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</section>
