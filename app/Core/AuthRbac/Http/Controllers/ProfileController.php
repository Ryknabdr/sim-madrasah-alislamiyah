<?php

namespace App\Core\AuthRbac\Http\Controllers;

use App\Core\AuthRbac\Actions\UpdateProfileAction;
use App\Core\AuthRbac\Http\Requests\UpdatePasswordRequest;
use App\Core\AuthRbac\Http\Requests\UpdateProfileRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        abort_if($user === null, 403);

        return Inertia::render('Core/Profile', [
            'profile' => $user->toAccountPayload(),
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateProfileAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        /** @var array{name: string, email: string, phone: string|null} $validated */
        $validated = $request->validated();

        $action->updateDetails($user, $validated);

        return redirect()
            ->route('profile.show')
            ->with('success', 'Profil pribadi berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request, UpdateProfileAction $action): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        /** @var string $newPassword */
        $newPassword = $request->validated('password');

        $action->updatePassword($user, $newPassword);

        return redirect()
            ->route('profile.show')
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
