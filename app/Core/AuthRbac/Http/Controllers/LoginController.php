<?php

namespace App\Core\AuthRbac\Http\Controllers;

use App\Core\AuthRbac\Actions\AuthenticateUserAction;
use App\Core\AuthRbac\Http\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request, AuthenticateUserAction $authenticateUser): RedirectResponse
    {
        $user = $authenticateUser->handle($request);
        $displayName = rtrim($user->name, '.');

        return redirect()
            ->intended(route('dashboard'))
            ->with('success', "Selamat datang kembali, {$displayName}.");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}
