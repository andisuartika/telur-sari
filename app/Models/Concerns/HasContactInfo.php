<?php

namespace App\Models\Concerns;

/** Tautan WhatsApp dan peta untuk model yang punya kolom whatsapp, latitude, dan longitude (supplier, pelanggan). */
trait HasContactInfo
{
    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Tautan Google Maps dari koordinat (tanpa API key). */
    public function mapUrl(): ?string
    {
        return $this->hasLocation() ? "https://www.google.com/maps?q={$this->latitude},{$this->longitude}" : null;
    }

    /** Tautan WhatsApp: 0812... dan +62812... menjadi 62812... */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->whatsapp);

        if ($digits === '') {
            return null;
        }

        return 'https://wa.me/'.(str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits);
    }
}
