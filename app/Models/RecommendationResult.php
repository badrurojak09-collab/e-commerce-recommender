<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecommendationResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'model_id',
        'source_product_id',
        'recommended_product_id',
        'predicted_rating',
        'hybrid_score',
        'rank',
        'generated_at',
    ];

    protected $casts = [
        'predicted_rating' => 'float',
        'hybrid_score' => 'float',
        'rank' => 'integer',
        'generated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function model()
    {
        return $this->belongsTo(RecommendationModel::class, 'model_id');
    }

    public function recommendedProduct()
    {
        return $this->belongsTo(Product::class, 'recommended_product_id');
    }
}
