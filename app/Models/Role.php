<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const OWNER = 'owner';
    public const ADMIN = 'admin';
    public const CUSTOMER = 'customer';

    protected $fillable = [
        'name',
        'label',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'name');
    }

    /**
     * Label tampilan untuk sebuah nama peran.
     */
    public static function labelFor(?string $name): string
    {
        if (blank($name)) {
            return '—';
        }

        static $labels = null;

        if ($labels === null) {
            try {
                $labels = static::query()->pluck('label', 'name')->all();
            } catch (\Throwable) {
                $labels = [];
            }
        }

        return $labels[$name] ?? ucfirst($name);
    }
}
