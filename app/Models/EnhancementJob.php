<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EnhancementJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'merchant_id',
        'product_id',
        'job_id',
        'style_id',
        'status',
        'error',
        'original_image_url',
        'enhanced_image_url',
    ];
}
