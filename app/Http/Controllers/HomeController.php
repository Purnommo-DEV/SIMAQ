<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->can('dashboard.view')) {
                return redirect()->route('dashboard');
            }

            if ($request->user()->can('profile.view')) {
                return redirect()->route('profile.show');
            }
        }

        return redirect()->route('login');
    }
}
