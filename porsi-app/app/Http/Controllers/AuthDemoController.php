<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthDemoController extends Controller
{
    public function landing(): View
    {
        return view('landing');
    }

    public function loginDemo(Request $request): RedirectResponse
    {
        $demoUser = User::where('email', 'demo@porsi.local')->firstOrFail();

        Auth::login($demoUser);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Berhasil masuk sebagai Demo User.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
