<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Office staff start on the dashboard; artists start on their diary. */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->canUseCrm()) {
            return redirect()->route('crm.dashboard');
        }

        abort_unless($user->canUsePortal(), 403, 'Your login is not linked to an artist profile yet. Ask the studio to set it up.');

        return redirect()->route('portal.diary');
    }
}
