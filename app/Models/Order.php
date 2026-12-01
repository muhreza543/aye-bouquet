<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_address',
        'delivery_method',
        'order_date',
        'pickup_or_delivery_date',
        'pickup_time',
        'greeting_card',
        'notes',
        'status',
        'payment_status',
        'total_amount',
        'dp_amount',
        'payment_method',
        'bank_name',
        'transfer_proof',
        'assigned_florist_id',
    ];

    protected $casts = [
        'order_date' => 'date',
        'pickup_or_delivery_date' => 'date',
        'total_amount' => 'integer',
        'dp_amount' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function florist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_florist_id');
    }

    public function getRemainingPaymentAttribute(): int
    {
        return max(0, $this->total_amount - $this->dp_amount);
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp ' . number_format($this->total_amount, 0, ',', '.');
    }

    public function getFormattedDpAttribute(): string
    {
        return 'Rp ' . number_format($this->dp_amount, 0, ',', '.');
    }

    public function getFormattedRemainingAttribute(): string
    {
        return 'Rp ' . number_format($this->remaining_payment, 0, ',', '.');
    }
}
