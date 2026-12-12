<?php

namespace App\Support;

use App\Models\Product;

/**
 * Padanan PHP dari uniformArtUtils.ts: palet warna ilustrasi seragam
 * dan penentuan warna berdasarkan data produk.
 */
class UniformArt
{
    /**
     * @var array<string, array{shirt: string, bottom: string, accent: string}>
     */
    public const PALETTES = [
        'white' => ['shirt' => '#f8f8f3', 'bottom' => '#263b61', 'accent' => '#cf3347'],
        'red' => ['shirt' => '#fbfaf6', 'bottom' => '#bb2d3b', 'accent' => '#243b5a'],
        'khaki' => ['shirt' => '#c8b18a', 'bottom' => '#344b40', 'accent' => '#f1dfb8'],
        'navy' => ['shirt' => '#345071', 'bottom' => '#192b48', 'accent' => '#f4f0e6'],
        'green' => ['shirt' => '#fbfaf6', 'bottom' => '#2b3f61', 'accent' => '#36614c'],
        'blue' => ['shirt' => '#d9e4e7', 'bottom' => '#263b61', 'accent' => '#c94445'],
    ];

    /**
     * @return array{shirt: string, bottom: string, accent: string}
     */
    public static function palette(?Product $product): array
    {
        return self::PALETTES[self::colorFor($product)];
    }

    public static function colorFor(?Product $product): string
    {
        $name = mb_strtolower((string) $product?->name);
        $category = mb_strtolower((string) $product?->category?->name);

        // Atribut/pelengkap memakai palet hijau.
        if (in_array($category, ['dasi', 'topi', 'ikat pinggang', 'kaus kaki'], true)) {
            return 'green';
        }

        $keywords = [
            'putih' => 'white',
            'merah' => 'red',
            'pramuka' => 'khaki',
            'coklat' => 'khaki',
            'cokelat' => 'khaki',
            'hasduk' => 'khaki',
            'abu' => 'blue',
            'biru' => 'blue',
            'olahraga' => 'navy',
            'training' => 'navy',
        ];

        foreach ($keywords as $keyword => $color) {
            if (str_contains($name, $keyword)) {
                return $color;
            }
        }

        return 'white';
    }

    public static function isSchoolLevel(?Product $product): bool
    {
        return in_array(strtoupper(trim((string) $product?->school_level)), ['SD', 'SMP', 'SMA'], true);
    }

    public static function levelLabel(?Product $product): string
    {
        return self::isSchoolLevel($product)
            ? 'Seragam ' . strtoupper(trim((string) $product->school_level))
            : 'Pelengkap';
    }
}
