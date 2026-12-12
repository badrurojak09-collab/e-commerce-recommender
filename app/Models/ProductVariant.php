<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends Model
{
    use SoftDeletes;

    public const COLORS = ['Putih', 'Merah', 'Abu-abu', 'Biru', 'Coklat', 'Navy', 'Hitam'];

    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL'];

    public const COLOR_HEX = [
        'Putih' => '#f3efe2',
        'Merah' => '#a63a2c',
        'Abu-abu' => '#8d8d86',
        'Biru' => '#3f6b96',
        'Coklat' => '#7a5a3a',
        'Navy' => '#2c3b57',
        'Hitam' => '#23241f',
        'Standar' => '#cfc9ba',
    ];

    protected $table = 'product_variants';

    protected $fillable = [
        'product_id',
        'size',
        'color',
        'stock',
        'price',
        'is_active',
    ];

    protected $casts = [
        'stock' => 'integer',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function isAvailable(): bool
    {
        return $this->is_active && $this->stock > 0;
    }

    /**
     * Urutan warna lalu ukuran yang sama di katalog, halaman produk, dan admin.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        // FIELD() hanya ada di MySQL. SQLite dan PostgreSQL memakai CASE.
        if ($query->getConnection()->getDriverName() === 'mysql') {
            $colors = "'" . implode("','", [...self::COLORS, 'Standar']) . "'";
            $sizes = "'" . implode("','", self::SIZES) . "'";

            return $query
                ->orderByRaw("FIELD(color, {$colors})")
                ->orderByRaw("FIELD(size, {$sizes})");
        }

        return $query
            ->orderByRaw($this->caseOrder('color', [...self::COLORS, 'Standar']))
            ->orderByRaw($this->caseOrder('size', self::SIZES));
    }

    /**
     * CASE yang mengurutkan kolom sesuai urutan nilai yang diberikan.
     *
     * @param  array<int, string>  $values
     */
    protected function caseOrder(string $column, array $values): string
    {
        $cases = [];

        foreach (array_values($values) as $index => $value) {
            $cases[] = "WHEN '" . str_replace("'", "''", $value) . "' THEN " . ($index + 1);
        }

        return 'CASE ' . $column . ' ' . implode(' ', $cases) . ' ELSE 999 END';
    }

    public static function colorHex(?string $color): string
    {
        return self::COLOR_HEX[$color ?? ''] ?? '#cfc9ba';
    }

    /**
     * Label varian untuk keranjang, checkout, dan riwayat pesanan.
     */
    public function label(): string
    {
        $parts = [];

        if ($this->color && $this->color !== 'Standar') {
            $parts[] = $this->color;
        }

        if ($this->size) {
            $parts[] = 'Ukuran ' . $this->size;
        }

        return $parts ? implode(' · ', $parts) : '-';
    }
}
