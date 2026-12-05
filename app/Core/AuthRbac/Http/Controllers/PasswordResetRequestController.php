<?php

namespace App\Core\AuthRbac\Http\Controllers;

use App\Core\AuthRbac\Actions\SubmitPasswordResetRequestAction;
use App\Core\AuthRbac\Http\Requests\StorePasswordResetRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class PasswordResetRequestController extends Controller
{
    public function store(
        StorePasswordResetRequest $request,
        SubmitPasswordResetRequestAction $submitResetRequest,
    ): RedirectResponse {
        $submitResetRequest->handle($request->validated(), (string) $request->ip());

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Permintaan bantuan reset kata sandi telah dicatat. Silakan hubungi Admin atau Tata Usaha untuk verifikasi.',
            );
    }
}
