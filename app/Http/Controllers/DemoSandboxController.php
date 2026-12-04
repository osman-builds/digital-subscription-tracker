<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnforceSessionSecurity;
use App\Services\SandboxService;
use App\Support\CurrencyResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DemoSandboxController extends Controller
{
    public function show(): View
    {
        return view('auth.demo');
    }

    public function start(Request $request, SandboxService $sandbox): RedirectResponse
    {
        $virtualUser = SandboxService::makeVirtualUser();
        $detectedCurrency = CurrencyResolver::resolveForRequest($request, CurrencyResolver::GLOBAL_DEFAULT);

        $request->session()->regenerate();
        $sandbox->startSession(SandboxService::SANDBOX_USER_ID, $detectedCurrency);
        Auth::login($virtualUser);
        EnforceSessionSecurity::stampSession($request, $virtualUser);

        return redirect()->route('dashboard');
    }
}
