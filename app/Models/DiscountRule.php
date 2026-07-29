<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'kategori',
        'tipe',
        'nilai',
        'product_id',
        'max_qty',
        'min_qty',
        'get_qty',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}