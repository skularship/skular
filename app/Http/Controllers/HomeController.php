<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The landing page (skularship.com). Revisi 2026-12-10 (Farhan): a signed-in mentee who opens the landing page goes
 * straight to Daftar, so it never looks like they have to log in again. `?lihat=1` still shows the landing page
 * (for the team checking it while signed in).
 */
class HomeController extends Controller
{
    /**
     * Show the landing page or send a signed-in visitor to Daftar.
     *
     * @return View|RedirectResponse The welcome view, or a redirect to the dashboard.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->user() !== null && ! $request->boolean('lihat')) {
            return redirect()->route('dashboard');
        }

        return view('welcome');
    }
}
