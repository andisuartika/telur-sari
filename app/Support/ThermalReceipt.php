<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Struk teks lebar tetap untuk printer thermal (58 mm = 32 huruf, 80 mm = 48 huruf).
 * Satu susunan baris dipakai dua kali: pratinjau/cetak HTML dan perintah ESC/POS
 * untuk aplikasi printer Bluetooth (RawBT), jadi hasil cetaknya sama persis.
 */
class ThermalReceipt
{
    public const WIDTHS = [58 => 32, 80 => 48];

    /** @var list<array{text:string,align:string,bold:bool,big:bool}> */
    private array $lines = [];

    public readonly int $chars;

    public function __construct(public readonly int $paper = 58)
    {
        $this->chars = self::WIDTHS[$paper] ?? self::WIDTHS[58];
    }

    public static function paper(mixed $value, ?int $default = null): int
    {
        $value = (int) $value;
        $default ??= (int) config('telur.receipt_paper', 58);

        return array_key_exists($value, self::WIDTHS) ? $value : (array_key_exists($default, self::WIDTHS) ? $default : 58);
    }

    /** Teks rata tengah, dipotong ke beberapa baris bila panjang. */
    public function center(string $text, bool $bold = false, bool $big = false): static
    {
        foreach ($this->wrap($text) as $line) {
            $this->push($line, 'center', $bold, $big);
        }

        return $this;
    }

    /** Teks rata kiri, dipotong ke beberapa baris bila panjang. */
    public function text(string $text, bool $bold = false, string $indent = ''): static
    {
        foreach ($this->wrap($text, $this->chars - mb_strlen($indent)) as $line) {
            $this->push($indent.$line, 'left', $bold);
        }

        return $this;
    }

    /** Label di kiri, nilai di kanan. Label yang terlalu panjang dipindah ke baris sendiri. */
    public function pair(string $left, string $right, bool $bold = false): static
    {
        $indent = str_repeat(' ', strlen($left) - strlen(ltrim($left, ' ')));
        $left = $indent.$this->clean($left);
        $right = $this->clean($right);
        $space = $this->chars - mb_strlen($right) - 1;

        if (mb_strlen($left) > $space) {
            $this->text($left, $bold);
            $left = '';
        }

        $this->push(str_pad($left, $this->chars - mb_strlen($right)).$right, 'left', $bold);

        return $this;
    }

    /** "Label : nilai" dengan nilai lanjutan menjorok sejajar. */
    public function field(string $label, string $value, int $labelWidth = 6): static
    {
        $prefix = str_pad($label, $labelWidth).': ';
        $lines = $this->wrap($value, $this->chars - strlen($prefix));

        foreach ($lines as $i => $line) {
            $this->push(($i === 0 ? $prefix : str_repeat(' ', strlen($prefix))).$line, 'left', false);
        }

        return $this;
    }

    public function rule(string $char = '-'): static
    {
        return $this->push(str_repeat($char, $this->chars), 'left', false);
    }

    public function blank(): static
    {
        return $this->push('', 'left', false);
    }

    /** @return list<array{text:string,align:string,bold:bool,big:bool}> */
    public function lines(): array
    {
        return $this->lines;
    }

    /** Teks polos, rata tengah sudah dihitung dengan spasi. */
    public function plain(): string
    {
        return collect($this->lines)->map(fn ($l) => $l['align'] === 'center'
            ? str_repeat(' ', intdiv($this->chars - mb_strlen($l['text']), 2)).$l['text']
            : $l['text'])->implode("\n");
    }

    /** Perintah ESC/POS: inisialisasi, baris dengan rata/tebal/tinggi ganda, umpan kertas, potong. */
    public function escpos(): string
    {
        $esc = "\x1B";
        $gs = "\x1D";
        $out = $esc.'@'.$esc.'t'."\x00";

        foreach ($this->lines as $l) {
            $out .= $esc.'a'.($l['align'] === 'center' ? "\x01" : "\x00")
                .$esc.'E'.($l['bold'] ? "\x01" : "\x00")
                .$gs.'!'.($l['big'] ? "\x01" : "\x00")
                .$l['text']."\n";
        }

        return $out.$esc.'E'."\x00".$gs.'!'."\x00".$esc.'a'."\x00"."\n\n\n".$gs.'V'."\x42\x00";
    }

    /** Tautan aplikasi RawBT (Android) yang langsung mencetak ke printer Bluetooth. */
    public function rawbtUrl(): string
    {
        return 'rawbt:base64,'.base64_encode($this->escpos());
    }

    private function push(string $text, string $align, bool $bold, bool $big = false): static
    {
        $this->lines[] = ['text' => rtrim($text) === '' ? '' : $text, 'align' => $align, 'bold' => $bold, 'big' => $big];

        return $this;
    }

    /** @return list<string> */
    private function wrap(string $text, ?int $width = null): array
    {
        $width ??= $this->chars;
        $text = $this->clean($text);

        if ($text === '') {
            return [''];
        }

        $lines = [];
        foreach (explode("\n", wordwrap($text, $width, "\n", true)) as $line) {
            $lines[] = rtrim($line);
        }

        return $lines;
    }

    /** Printer thermal murah hanya kenal ASCII: huruf beraksen diubah, sisanya dibuang. */
    private function clean(string $text): string
    {
        $text = Str::ascii(str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $text));

        return trim(preg_replace('/[^\x20-\x7E\n]/', '', $text) ?? '');
    }
}
