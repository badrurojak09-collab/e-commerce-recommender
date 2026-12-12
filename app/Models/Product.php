<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'sku',
        'name',
        'slug',
        'description',
        'price',
        'image',
        'school_level',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = static::uniqueSlug($product->name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $original = $slug;
        $i = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    public function imageUrl(): ?string
    {
        if (!$this->image) {
            return null;
        }

        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }

        return '/storage/' . ltrim($this->image, '/');
    }

    public function averageRating(): ?float
    {
        $avg = $this->ratings()->avg('rating');

        return $avg === null ? null : round((float) $avg, 1);
    }

    /**
     * Warna yang disebut langsung di nama produk (mis. "Kemeja Putih SMA").
     * Bila judul sudah menetapkan warna, pilihan warna lain tidak ditawarkan
     * agar tidak bertentangan dengan judul.
     */
    public function titleColor(): ?string
    {
        $name = Str::lower($this->name);

        foreach (ProductVariant::COLORS as $color) {
            $needle = Str::lower(explode('-', $color)[0]);

            if ($needle !== '' && str_contains($name, $needle)) {
                return $color;
            }
        }

        return null;
    }

    /**
     * Warna yang dijual (untuk titik warna pada kartu katalog).
     *
     * @return array<int, string>
     */
    public function colors(): array
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants
            : $this->variants()->where('is_active', true)->get();

        $colors = $variants
            ->where('is_active', true)
            ->pluck('color')
            ->filter(fn ($color) => $color && $color !== 'Standar')
            ->unique()
            ->values()
            ->all();

        $titleColor = $this->titleColor();

        if ($titleColor !== null && in_array($titleColor, $colors, true)) {
            return [$titleColor];
        }

        return $colors;
    }

    public function totalSold(): int
    {
        return (int) OrderItem::whereHas('order', function ($q) {
            $q->where('status', 'completed');
        })->where('product_id', $this->id)->sum('quantity');
    }
}
