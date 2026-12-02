<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartSession extends Model
{
    protected $fillable = [
        'cart_token',
        'user_id',
        'order_id',
        'items_count',
        'subtotal',
        'first_added_at',
        'last_activity_at',
        'converted_at',
    ];

    protected function casts(): array
    {
        return [
            'items_count' => 'integer',
            'subtotal' => 'decimal:4',
            'first_added_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
