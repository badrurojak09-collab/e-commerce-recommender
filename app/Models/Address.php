<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    protected $fillable = [
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'address',
        'village',
        'district',
        'city',
        'province',
        'postal_code',
        'landmark',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Alamat satu baris untuk disimpan di pesanan.
     */
    public function summary(): string
    {
        $parts = array_filter([
            $this->address,
            $this->village ? 'Desa/Kel. ' . $this->village : null,
            $this->district ? 'Kec. ' . $this->district : null,
            $this->city,
            $this->province,
            $this->postal_code,
        ]);

        $text = $this->recipient_name . ' (' . $this->phone . ') — ' . implode(', ', $parts);

        if ($this->landmark) {
            $text .= '. Patokan: ' . $this->landmark;
        }

        return $text;
    }
}
