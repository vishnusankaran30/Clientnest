<x-layouts.app title="Profile">
    <div class="max-w-2xl space-y-6">
        <x-flash />

        @if ($user->hasVerifiedEmail() && ! \App\Support\Demo::avatarUploadsEnabled())
            <p class="rounded-xl bg-card p-4 text-sm text-muted shadow-sm ring-1 ring-border">
                Photo uploads are turned off on this server (its disk is temporary).
            </p>
        @elseif ($user->hasVerifiedEmail())
            <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
                <h3 class="text-lg font-semibold">Photo</h3>

                <div class="mt-4 flex items-start gap-4">
                    <x-avatar :user="$user" class="h-20 w-20 shrink-0 text-2xl" />

                    <div class="space-y-2">
                        {{-- enctype is required for file uploads. --}}
                        <form method="POST" action="{{ route('profile.avatar.update') }}" enctype="multipart/form-data"
                              class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required
                                   aria-label="Choose a photo" class="text-sm">
                            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                                Upload
                            </button>
                        </form>
                        <p class="text-xs text-muted">JPG, PNG or WebP, up to 2 MB. Cropped to a square.</p>
                        @error('avatar', 'updateAvatar')<p class="text-sm text-danger-strong">{{ $message }}</p>@enderror

                        @if ($user->avatar_path)
                            <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-sm text-danger-strong hover:underline">Remove photo</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="rounded-xl bg-card p-6 shadow-sm ring-1 ring-border">
            <h3 class="text-lg font-semibold">Account details</h3>
            <p class="mt-1 text-sm text-muted">A new email address must be verified before you can use the app again.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-4 max-w-sm space-y-4" novalidate>
                @csrf
                @method('PUT')

                <x-form.input name="name" label="Name" bag="updateProfile" :value="$user->name" autocomplete="name" required />
                <x-form.input name="email" label="Email" type="email" bag="updateProfile" :value="$user->email" autocomplete="email" required />
                <x-password-input name="current_password" id="profile_current_password" label="Current password" bag="updateProfile"
                              autocomplete="current-password" hint="Only needed if you change your email." />

                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-hover">
                    Save
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
