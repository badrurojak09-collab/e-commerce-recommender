<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendationModel extends Model
{
    protected $table = 'recommendation_models';

    protected $fillable = [
        'version',
        'algorithm',
        'similarity_method',
        'training_started_at',
        'training_finished_at',
        'mae',
        'total_users',
        'total_products',
        'total_ratings',
        'status',
        'matrix_path',
    ];

    protected $casts = [
        'training_started_at' => 'datetime',
        'training_finished_at' => 'datetime',
        'mae' => 'decimal:6',
        'total_users' => 'integer',
        'total_products' => 'integer',
        'total_ratings' => 'integer',
    ];

    public function similarities()
    {
        return $this->hasMany(ItemSimilarity::class, 'model_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')->latest('id');
    }

    public static function activeModel(): ?self
    {
        return static::query()->active()->first();
    }
}
