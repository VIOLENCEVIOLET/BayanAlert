<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ServesPrivateFiles;
use App\Http\Requests\Profile\ReplaceIdentityDocumentRequest;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use ServesPrivateFiles;

    public function edit(): View
    {
        return view('profile.edit');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Your profile details were updated.');
    }

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->avatar_path;
        $user->update(['avatar_path' => $request->file('avatar')->store('avatars', 'local')]);

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Your profile photo was updated.');
    }

    public function replaceIdentityDocument(ReplaceIdentityDocumentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->valid_id_photo_path;
        $user->update(['valid_id_photo_path' => $request->file('valid_id_photo')->store('identity-documents', 'local')]);

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Your Valid Government ID was updated.');
    }

    public function avatar(Request $request)
    {
        return $this->servePrivateImage($request->user()->avatar_path);
    }

    public function identityDocument(Request $request)
    {
        return $this->servePrivateImage($request->user()->valid_id_photo_path);
    }
}
