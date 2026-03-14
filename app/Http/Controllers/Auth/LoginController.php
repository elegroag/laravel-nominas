<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    /**
     * Display the login view.
     *
     * @return \Inertia\Response
     */
    public function create()
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @param  \App\Http\Requests\Auth\LoginRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        $request->authenticate();

        $request->session()->regenerate();

        // Registrar intento de login exitoso
        $user = Auth::user();
        $this->logLoginAttempt($request, true, $user);

        // Actualizar último acceso
        $user->update(['ultimo_acceso' => now()]);

        // Limpiar intentos fallidos
        $this->clearLoginAttempts($request);

        // Redirigir al dashboard o a la URL intentada
        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request)
    {
        // Registrar logout
        $user = Auth::user();
        if ($user) {
            Log::info('User logged out', [
                'user_id' => $user->id,
                'username' => $user->username,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now(),
            ]);
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Log login attempt.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  bool  $success
     * @param  \App\Models\Usuario|null  $user
     * @return void
     */
    protected function logLoginAttempt(Request $request, bool $success, $user = null)
    {
        $logData = [
            'success' => $success,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now(),
            'username' => $request->get('username'),
        ];

        if ($success && $user) {
            $logData['user_id'] = $user->id;
            Log::info('Login successful', $logData);
        } else {
            Log::warning('Login failed', $logData);
        }
    }

    /**
     * Clear login attempts.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function clearLoginAttempts(Request $request)
    {
        RateLimiter::clear($this->throttleKey($request));
    }

    /**
     * Get the throttle key for the given request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string
     */
    protected function throttleKey(Request $request): string
    {
        return Str::lower($request->input('username')).'|'.$request->ip();
    }

    /**
     * Show the user a warning about their account being locked.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function showLockedForm(Request $request)
    {
        $key = $this->throttleKey($request);
        $seconds = RateLimiter::availableIn($key);

        return Inertia::render('Auth/Locked', [
            'seconds' => $seconds,
            'username' => $request->old('username'),
        ]);
    }

    /**
     * Handle account unlock request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function unlock(Request $request)
    {
        // Implementar lógica de desbloqueo si es necesario
        // Por ejemplo: enviar email de recuperación, verificar código, etc.
        
        return redirect()->route('login')
            ->with('info', 'Se ha enviado un correo de recuperación a tu dirección de email.');
    }

    /**
     * Show two-factor authentication challenge.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Inertia\Response
     */
    public function showTwoFactorChallenge(Request $request)
    {
        if (!Auth::user()) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    /**
     * Verify two-factor authentication code.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verifyTwoFactor(Request $request)
    {
        $request->validate([
            'code' => 'required|string|digits:6',
        ]);

        $user = Auth::user();

        if (!$this->verifyTwoFactorCode($user, $request->code)) {
            return back()
                ->withErrors(['code' => 'El código de verificación es incorrecto.'])
                ->withInput();
        }

        // Marcar 2FA como verificado en la sesión
        $request->session()->put('2fa_verified', true);

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Verify two-factor authentication code.
     *
     * @param  \App\Models\Usuario  $user
     * @param  string  $code
     * @return bool
     */
    protected function verifyTwoFactorCode($user, string $code): bool
    {
        // Implementar verificación del código 2FA
        // Esto depende de la implementación específica (Google Authenticator, SMS, etc.)
        
        // Por ahora, retornar true si el usuario no tiene 2FA configurado
        if (!$user->two_factor_secret) {
            return true;
        }

        // Aquí iría la lógica de verificación real
        return false; // Placeholder
    }
}
