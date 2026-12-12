<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'address',
        'child_school_level',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    public function roleModel()
    {
        return $this->belongsTo(Role::class, 'role', 'name');
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::OWNER;
    }

    /**
     * Admin dan owner sama-sama boleh masuk panel admin.
     */
    public function hasAdminAccess(): bool
    {
        return $this->isAdmin() || $this->isOwner();
    }

    public function roleLabel(): string
    {
        return Role::labelFor($this->role);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function defaultAddress(): ?Address
    {
        return $this->addresses()->orderByDesc('is_default')->latest()->first();
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * Riwayat interaksi untuk Collaborative Filtering:
     * kombinasi rating eksplisit dan pembelian selesai.
     */
    public function hasPurchaseHistory(): bool
    {
        return $this->ratings()->exists()
            || $this->orders()->where('status', 'completed')->exists();
    }
}
