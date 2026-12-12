<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Rating extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'order_id',
        'rating',
        'review',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public static function validationRules(int $userId): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'order_id' => [
                'required',
                'integer',
                Rule::exists('orders', 'id')->where('user_id', $userId)->where('status', 'completed'),
            ],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Aturan validasi untuk memperbarui rating yang sudah ada: hanya nilai dan
     * ulasan yang boleh berubah, produk & pesanan tetap seperti saat dibuat.
     */
    public static function updateValidationRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'review' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
