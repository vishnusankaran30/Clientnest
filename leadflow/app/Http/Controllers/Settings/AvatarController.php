<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateAvatarRequest;
use App\Models\User;
use App\Services\Profile\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvatarController extends Controller
{
    public function __construct(private readonly AvatarService $avatars)
    {
    }

    /**
     * Avatars are on the private disk, so they are served through PHP after the
     * UserPolicy check on the route. {user} is turned into a User automatically
     * ("route model binding").
     */
    public function show(User $user): StreamedResponse
    {
        $disk = Storage::disk(AvatarService::DISK);

        abort_unless($user->avatar_path !== null && $disk->exists($user->avatar_path), 404);

        return $disk->response($user->avatar_path, headers: [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(UpdateAvatarRequest $request): RedirectResponse
    {
        $this->avatars->replace($request->user(), $request->file('avatar'));

        return redirect()->route('profile.edit')->with('status', 'Photo updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->avatars->remove($request->user());

        return redirect()->route('profile.edit')->with('status', 'Photo removed.');
    }
}
