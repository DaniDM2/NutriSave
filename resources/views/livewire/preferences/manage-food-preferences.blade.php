<section class="mt-16">
    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Preferencias</h2>
    <p class="mt-2 text-sm text-stone-600">
        Alimentos para el plan del hogar y las exclusiones de cada persona.
    </p>

    @if ($status)
        <p class="mt-4 text-sm text-emerald-800">{{ $status }}</p>
    @endif

    @if (! $hasHousehold)
        <p class="mt-6 text-sm text-stone-600">Crea un hogar para guardar preferencias.</p>
    @else
        <section class="mt-10">
            <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Alimentos del hogar</h2>
            <p class="mt-2 text-sm text-stone-600">Cualquier miembro puede añadir o quitar.</p>

            @if (count($includes) > 0)
                <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
                    @foreach ($includes as $include)
                        <li wire:key="include-{{ $include['id'] }}" class="flex items-center justify-between gap-3 px-4 py-3">
                            <span class="text-sm text-stone-900">{{ $include['name'] }}</span>
                            <button
                                type="button"
                                wire:click="removeInclude({{ $include['id'] }})"
                                class="text-sm font-medium text-stone-600 hover:text-stone-900"
                            >
                                Quitar
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="addInclude" class="mt-3 flex max-w-md flex-col gap-2 sm:flex-row">
                <div class="min-w-0 flex-1">
                    <label for="includeName" class="sr-only">Alimento del hogar</label>
                    <input
                        id="includeName"
                        type="text"
                        wire:model="includeName"
                        maxlength="80"
                        placeholder="Añadir alimento"
                        class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:border-stone-400 sm:w-auto"
                >
                    Añadir
                </button>
            </form>
            @error('includeName')
                <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
            @enderror
        </section>

        <section class="mt-10">
            <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Exclusiones</h2>
            <p class="mt-2 text-sm text-stone-600">Todo el hogar las ve. Solo puedes quitar las tuyas.</p>

            @if (count($excludes) > 0)
                <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
                    @foreach ($excludes as $exclude)
                        <li wire:key="exclude-{{ $exclude['id'] }}" class="flex items-start justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm text-stone-900">{{ $exclude['name'] }}</p>
                                <p class="text-sm text-stone-500">
                                    @if ($exclude['memberName'] !== '')
                                        {{ $exclude['memberName'] }} ·
                                    @endif
                                    {{ $exclude['reasonLabel'] }}
                                </p>
                            </div>
                            @if ($exclude['owned'])
                                <button
                                    type="button"
                                    wire:click="removeExclude({{ $exclude['id'] }})"
                                    class="text-sm font-medium text-stone-600 hover:text-stone-900"
                                >
                                    Quitar
                                </button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="addExclude" class="mt-3 max-w-md space-y-4">
                <div>
                    <label for="excludeName" class="block text-sm font-medium text-stone-700">Alimento</label>
                    <input
                        id="excludeName"
                        type="text"
                        wire:model="excludeName"
                        maxlength="80"
                        class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                    >
                    @error('excludeName')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="excludeReason" class="block text-sm font-medium text-stone-700">Motivo</label>
                    <select
                        id="excludeReason"
                        wire:model="excludeReason"
                        class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                    >
                        <option value="">Selecciona</option>
                        <option value="allergy">Alergia</option>
                        <option value="dislike">No me gusta</option>
                    </select>
                    @error('excludeReason')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:border-stone-400 sm:w-auto"
                >
                    Añadir
                </button>
            </form>
        </section>
    @endif
</section>
