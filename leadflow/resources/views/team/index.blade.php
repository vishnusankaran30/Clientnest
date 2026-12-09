<x-layouts.app title="Team">
    <div class="max-w-4xl space-y-6">
        <x-flash />

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Invite a sales user</h3>

            <form method="POST" action="{{ route('team.invitations.store') }}" class="mt-4 flex flex-wrap items-end gap-2" novalidate>
                @csrf
                <div class="w-72">
                    <x-form.input name="email" label="Email" type="email" autocomplete="off" required />
                </div>
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                    Send invitation
                </button>
            </form>
        </div>

        @if ($invitations->isNotEmpty())
            <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
                <h3 class="text-lg font-semibold">Pending invitations</h3>
                <ul class="mt-2 divide-y divide-border">
                    @foreach ($invitations as $invitation)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div>
                                <p class="font-medium">{{ $invitation->email }}</p>
                                <p class="{{ $invitation->isExpired() ? 'text-danger-strong' : 'text-muted' }}">
                                    {{ $invitation->isExpired() ? 'Expired' : 'Expires '.$invitation->expires_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-4">
                                <form method="POST" action="{{ route('team.invitations.resend', $invitation) }}">
                                    @csrf
                                    <button type="submit" class="text-primary hover:underline">Resend</button>
                                </form>
                                <form method="POST" action="{{ route('team.invitations.destroy', $invitation) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-danger-strong hover:underline">Revoke</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Users</h3>
            <div class="mt-2 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border text-muted">
                        <tr>
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Role</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 font-medium"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($users as $member)
                            <tr>
                                <td class="py-3 pr-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :user="$member" class="h-8 w-8 shrink-0" />
                                        <div>
                                            <p class="font-medium">{{ $member->name }}</p>
                                            <p class="text-muted">{{ $member->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 pr-4">{{ $member->role->label() }}</td>
                                <td class="py-3 pr-4">
                                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $member->isActive() ? 'bg-success-light text-success-strong' : 'bg-page text-text' }}">
                                        {{ $member->isActive() ? 'Active' : 'Deactivated' }}
                                    </span>
                                </td>
                                <td class="py-3 text-right">
                                    {{-- @can asks UserPolicy, so the button only shows when the action is allowed. --}}
                                    @can('changeStatus', $member)
                                        <form method="POST"
                                              action="{{ route($member->isActive() ? 'team.users.deactivate' : 'team.users.activate', $member) }}"
                                              @if ($member->isActive()) data-confirm="Deactivate this user? They will be signed out immediately." @endif>
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="{{ $member->isActive() ? 'text-danger-strong' : 'text-primary' }} hover:underline">
                                                {{ $member->isActive() ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $users->links() }}</div>
        </div>
    </div>
</x-layouts.app>
