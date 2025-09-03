<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $username = $request->input('loginID');  // your username field
        $password = $request->input('loginPW'); // your password field
        $prefix = strtolower(substr($username, 0, 1));

        // Determine which table/guard to use
        if ($prefix === 'p') {
            // PI login (users table, default guard)
            $credentials = [
                'pi_ID' => $username,
                'password' => $password,
            ];
            $guard = 'web'; // default
        } elseif (in_array($prefix, ['s', 'e', 'i', 'r'])) {
            // Admin login (admins table, admin guard)
            $credentials = [
                'adminID' => $username,
                'password' => $password,
            ];
            $guard = 'admin';
        } else {
            return back()->withErrors([
                'loginID' => 'Invalid username prefix.',
            ]);
        }

        // Attempt login
        if (!Auth::guard($guard)->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'loginID' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        // Redirect based on prefix
        switch ($prefix) {
            case 's': return redirect()->route('superadmin.dashboard');
            case 'e': return redirect()->route('erbadmin.dashboard');
            case 'i': return redirect()->route('iacucadmin.dashboard');
            case 'r': return redirect()->route('reviewer.dashboard');
            case 'p': return redirect()->route('student.dashboard');
        }

        return redirect()->route('login'); // fallback
    }

    /**
     * Logout the authenticated user.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Logout from whichever guard is active
        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        } else {
            Auth::guard('web')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}