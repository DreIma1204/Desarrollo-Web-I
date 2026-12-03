<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Providers\RouteServiceProvider;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            $activityLogger->log(
                'failed_login',
                "Inicio de sesión rechazado para el correo {$credentials['email']}."
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'El correo o la contraseña no coinciden. Revise los datos e inténtelo de nuevo.',
                ]);
        }

        RateLimiter::clear(md5('login'.strtolower((string) $credentials['email']).'|'.$request->ip()));
        $request->session()->regenerate();

        $user = $request->user();
        $activityLogger->log('login', "Inició sesión en la plataforma como {$user->role->value}.");

        if (! $user->is_active) {
            $activityLogger->log(
                'failed_login',
                "Inicio de sesión rechazado para el correo {$credentials['email']}: cuenta desactivada."
            );
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Esta cuenta está desactivada. Consulte a un administrador.',
                ]);
        }

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
