<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

/** Halaman depan untuk calon pelanggan: produk aktif dan cara memesan lewat WhatsApp. */
class LandingController extends Controller
{
    public function __invoke(): View
    {
        $business = config('telur.business');

        $digits = preg_replace('/\D+/', '', (string) $business['phone']);
        $whatsapp = $digits === '' ? null : 'https://wa.me/'.(str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits)
            .'?text='.rawurlencode("Halo {$business['name']}, saya mau pesan telur.");

        return view('landing', [
            'business' => $business,
            'whatsapp' => $whatsapp,
            'products' => Product::where('is_active', true)->orderBy('id')->get(['name', 'unit', 'pack_unit', 'units_per_pack']),
            'dueDays' => config('telur.default_due_days'),
        ]);
    }
}
