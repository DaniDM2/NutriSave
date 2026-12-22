<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-16">
    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Hogar</h1>

    @if ($status)
        <p class="mt-4 text-sm text-emerald-800">{{ $status }}</p>
    @endif

    @if (! $hasHousehold)
        <p class="mt-2 text-sm text-stone-600">Crea un hogar para invitar a las personas con las que compartirás el plan.</p>

        <form wire:submit="create" class="mt-8 max-w-md space-y-4">
            <div>
                <label for="name" class="block text-sm font-medium text-stone-700">Nombre del hogar</label>
                <input
                    id="name"
                    type="text"
                    wire:model="name"
                    maxlength="255"
                    required
                    class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                >
                @error('name')
                    <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
            >
                Crear hogar
            </button>
        </form>
    @else
        <p class="mt-2 text-lg text-stone-700">{{ $householdName }}</p>

        <section class="mt-8">
            <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Miembros</h2>
            <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member['userId'] }}" class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-stone-900">{{ $member['name'] }}</p>
                            <p class="break-all text-sm text-stone-600">{{ $member['email'] }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <p class="text-sm text-stone-500">{{ $member['role'] === 'owner' ? 'Titular' : 'Miembro' }}</p>
                            @if ($isOwner && $member['role'] === 'member')
                                <button
                                    type="button"
                                    wire:click="askToExpel({{ $member['userId'] }})"
                                    class="text-sm font-medium text-red-700 hover:text-red-800"
                                >
                                    Expulsar
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="mt-6">
            <button
                type="button"
                wire:click="askToLeave"
                class="w-full rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 sm:w-auto"
            >
                Salir del hogar
            </button>
        </div>

        @if ($isOwner)
            <section class="mt-10">
                <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Invitar</h2>
                <form wire:submit="invite" class="mt-3 max-w-md space-y-4">
                    <div>
                        <label for="inviteEmail" class="block text-sm font-medium text-stone-700">Correo</label>
                        <input
                            id="inviteEmail"
                            type="email"
                            wire:model="inviteEmail"
                            required
                            class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none"
                        >
                        @error('inviteEmail')
                            <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800 sm:w-auto"
                    >
                        Invitar
                    </button>
                </form>
            </section>

            @if (count($pendingEmails) > 0)
                <section class="mt-10">
                    <h2 class="text-sm font-semibold tracking-wide text-stone-500 uppercase">Invitaciones pendientes</h2>
                    <ul class="mt-3 divide-y divide-stone-200 rounded-2xl border border-stone-200 bg-white">
                        @foreach ($pendingEmails as $pendingEmail)
                            <li wire:key="pending-{{ $pendingEmail }}" class="px-4 py-3 text-sm text-stone-700">
                                {{ $pendingEmail }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        <livewire:preferences.manage-food-preferences />
    @endif

    @if ($confirmingLeave || $confirmingExpelUserId !== null)
        @php
            $expelMember = $confirmingExpelUserId === null
                ? null
                : collect($members)->firstWhere('userId', $confirmingExpelUserId);
        @endphp
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-stone-900/40 px-4"
            wire:click.self="cancelConfirmation"
            role="dialog"
            aria-modal="true"
            aria-labelledby="household-confirm-title"
        >
            <div class="w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-lg">
                <h2 id="household-confirm-title" class="text-lg font-semibold text-stone-900">
                    @if ($confirmingLeave)
                        Salir del hogar
                    @else
                        Expulsar miembro
                    @endif
                </h2>
                <p class="mt-2 text-sm text-stone-600">
                    @if ($confirmingLeave)
                        ¿Seguro que quieres salir de «{{ $householdName }}»?
                    @else
                        ¿Seguro que quieres expulsar a {{ $expelMember['name'] ?? 'este miembro' }}?
                    @endif
                </p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        wire:click="cancelConfirmation"
                        class="w-full rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-50 sm:w-auto"
                    >
                        Cancelar
                    </button>
                    @if ($confirmingLeave)
                        <button
                            type="button"
                            wire:click="leave"
                            class="w-full rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800 sm:w-auto"
                        >
                            Salir
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="expel"
                            class="w-full rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800 sm:w-auto"
                        >
                            Expulsar
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
