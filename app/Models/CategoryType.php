<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CategoryType extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'color',
        'distance_km',
    ];

    protected $casts = [
        'distance_km' => 'integer',
    ];

    /**
     * Relasi ke Category (1 CategoryType digunakan oleh banyak Categories)
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'category_type_id', 'id');
    }
}
