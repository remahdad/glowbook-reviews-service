<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    protected $fillable = [
        'booking_id',
        'customer_id',
        'rating',
        'comment',
        'is_hidden',
    ];

    protected $casts = [
        'rating'    => 'integer',
        'is_hidden' => 'boolean',
    ];

    public function reports(): HasMany
    {
        return $this->hasMany(ReviewReport::class);
    }

    // عرض التقييمات الظاهرة فقط (غير المخفية)
    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }
}
