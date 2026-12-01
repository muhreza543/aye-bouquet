<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'strike_price',
        'cost_price',
        'stock',
        'status',
        'estimated_days',
        'image',
        'tags',
        'variations',
        'is_featured',
        'is_ai_recommended',
        'recommended_moments',
    ];

    protected $casts = [
        'price' => 'integer',
        'strike_price' => 'integer',
        'cost_price' => 'integer',
        'stock' => 'integer',
        'variations' => 'array',
        'recommended_moments' => 'array',
        'is_featured' => 'boolean',
        'is_ai_recommended' => 'boolean',
    ];

    protected $appends = [
        'final_price',
        'formatted_price',
        'formatted_strike_price',
        'discount_badge',
        'image_url',
    ];

    public function getImageUrlAttribute(): string
    {
        if (empty($this->image)) {
            return asset('images/logo.jpg');
        }
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }
        return asset(ltrim($this->image, '/'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getActivePromoAttribute(): ?Promo
    {
        $today = now()->startOfDay()->format('Y-m-d');

        // 1. Cek promo langsung pada produk ini
        $promo = Promo::where('is_active', true)
            ->where('product_id', $this->id)
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->latest()
            ->first();

        if ($promo) {
            return $promo;
        }

        // 2. Cek promo pada kategori produk ini
        if ($this->category_id) {
            $catPromo = Promo::where('is_active', true)
                ->where('category_id', $this->category_id)
                ->whereNull('product_id')
                ->where(function ($q) use ($today) {
                    $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
                })
                ->latest()
                ->first();

            if ($catPromo) {
                return $catPromo;
            }
        }

        // 3. Cek promo global (seluruh toko)
        return Promo::where('is_active', true)
            ->whereNull('category_id')
            ->whereNull('product_id')
            ->where(function ($q) use ($today) {
                $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->latest()
            ->first();
    }

    public function getFinalPriceAttribute(): int
    {
        $promo = $this->active_promo;
        if (!$promo) {
            return (int) $this->price;
        }

        if ($promo->type === 'percent') {
            $discount = round(($this->price * $promo->amount) / 100);
            return max(0, (int) ($this->price - $discount));
        } else {
            return max(0, (int) ($this->price - $promo->amount));
        }
    }

    public function getEffectiveStrikePriceAttribute(): ?int
    {
        if ($this->active_promo) {
            return (int) $this->price;
        }
        return null;
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp ' . number_format($this->final_price, 0, ',', '.');
    }

    public function getFormattedStrikePriceAttribute(): ?string
    {
        $strike = $this->effective_strike_price;
        return $strike ? 'Rp ' . number_format($strike, 0, ',', '.') : null;
    }

    public function getDiscountBadgeAttribute(): ?string
    {
        $promo = $this->active_promo;
        if (!$promo) {
            return null;
        }

        if ($promo->type === 'percent') {
            return '-' . $promo->amount . '%';
        } else {
            $pct = round(($promo->amount / max(1, $this->price)) * 100);
            return '-' . $pct . '%';
        }
    }
}
