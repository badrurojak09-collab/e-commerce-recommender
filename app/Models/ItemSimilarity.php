<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemSimilarity extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'model_id',
        'product_id',
        'similar_product_id',
        'similarity_score',
        'created_at',
    ];

    protected $casts = [
        'similarity_score' => 'float',
        'created_at' => 'datetime',
    ];

    public function model()
    {
        return $this->belongsTo(RecommendationModel::class, 'model_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function similarProduct()
    {
        return $this->belongsTo(Product::class, 'similar_product_id');
    }
}
