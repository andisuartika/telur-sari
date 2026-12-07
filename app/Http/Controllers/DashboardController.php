<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View|RedirectResponse
    {
        // Pengguna tanpa izin dashboard diarahkan ke halaman pertama yang boleh dibuka.
        if (! $request->user()->can('dashboard.view')) {
            $home = Menu::homeFor($request->user());

            abort_if($home === null, 403, 'Akun Anda belum diberi akses ke menu mana pun. Hubungi pemilik usaha.');

            return redirect($home);
        }

        return view('dashboard', $dashboard->overview());
    }
}
