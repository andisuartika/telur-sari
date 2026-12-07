{{-- Pemilih lokasi: klik peta / geser pin / tempel tautan Google Maps / isi angka. Diinisialisasi oleh public/assets/js/map-picker.js --}}
<div data-map-picker data-images="{{ asset('assets/libs/leaflet/images') }}"
     data-center="{{ json_encode(config('telur.map_center')) }}" data-zoom="{{ config('telur.map_zoom') }}">
    <span class="font-semibold">{{ $label }}</span>
    <div class="mt-2 flex flex-wrap gap-2">
        <input type="text" data-map-link placeholder="Tempel tautan Google Maps atau &quot;-8.1234, 115.0987&quot;" class="{{ str_replace('mt-2 w-full', 'flex-1 min-w-48', $input) }}">
        <button type="button" data-map-locate class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold bg-indigo-50 text-primary hover:bg-indigo-100"><i class="ri-crosshair-2-line"></i>Lokasi saya</button>
        <button type="button" data-map-clear class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200"><i class="ri-delete-bin-line"></i>Hapus titik</button>
    </div>
    <p data-map-msg class="mt-2 text-sm text-amber-600 empty:hidden"></p>
    <div data-map-canvas class="mt-3 h-64 rounded-lg border border-gray-200 overflow-hidden relative z-0 bg-gray-100"></div>
    <p class="text-xs text-slate-400 mt-2 mb-0">Titik hanya bisa diisi lewat peta: klik peta, geser pin, tempel tautan, atau "Lokasi saya". Peta: © OpenStreetMap.</p>
    <div class="grid grid-cols-2 gap-3 mt-3">
        <div>
            <label for="latitude" class="text-sm font-semibold">Latitude</label>
            <input id="latitude" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude', $item->latitude) }}" data-map-lat readonly tabindex="-1" class="{{ $input }} bg-gray-50 text-slate-500 cursor-not-allowed">
            <p data-error-for="latitude" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('latitude') }}</p>
        </div>
        <div>
            <label for="longitude" class="text-sm font-semibold">Longitude</label>
            <input id="longitude" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude', $item->longitude) }}" data-map-lng readonly tabindex="-1" class="{{ $input }} bg-gray-50 text-slate-500 cursor-not-allowed">
            <p data-error-for="longitude" class="mt-2 text-sm text-rose-600 empty:hidden">{{ $errors->first('longitude') }}</p>
        </div>
    </div>
</div>
