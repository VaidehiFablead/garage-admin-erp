<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'price',
        'discount_percent',
        'final_price',
        'duration',
        'start_date',
        'end_date',
        'subtitle',
        'user_limit',
        'branch_limit',
        'storage_limit',
        'is_active',
        'sub_branch_id',
        'features',
        'sub_modules',
        'total_amount',
        'total_price',
        'renewal_price',
        'is_gst',
        'gst_type',
        'gst_rate',
        'gst_percentage',
        'gst_number',
        'state',
        'state_code',
        'base_amount',
        'tax_amount',
        'gst_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'billing_anchor_day',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'final_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_price' => 'decimal:2',
        'renewal_price' => 'decimal:2',
        'base_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'gst_amount' => 'decimal:2',
        'gst_rate' => 'decimal:2',
        'gst_percentage' => 'decimal:2',
        'cgst_amount' => 'decimal:2',
        'sgst_amount' => 'decimal:2',
        'igst_amount' => 'decimal:2',
        'billing_anchor_day' => 'integer',
        'user_limit' => 'integer',
        'branch_limit' => 'integer',
        'storage_limit' => 'integer',
        'is_active' => 'boolean',
        'is_gst' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'features' => 'array',
        'sub_modules' => 'array',
    ];

    /**
     * Check if this plan has GST applied.
     */
    public function hasGst(): bool
    {
        return (bool) ($this->is_gst || strtolower(str_replace('_', '', (string) $this->gst_type)) === 'withgst');
    }

    /**
     * Get effective taxable base amount.
     */
    public function getEffectiveBaseAmount(): float
    {
        if ($this->base_amount !== null && (float) $this->base_amount > 0) {
            return (float) $this->base_amount;
        }
        return (float) ($this->price ?? 0);
    }

    /**
     * Get effective grand total amount (inclusive of GST).
     */
    public function getEffectiveTotalAmount(): float
    {
        if ($this->total_amount !== null && (float) $this->total_amount > 0) {
            return (float) $this->total_amount;
        }
        if ($this->total_price !== null && (float) $this->total_price > 0) {
            return (float) $this->total_price;
        }
        $base = $this->getEffectiveBaseAmount();
        $tax = (float) ($this->tax_amount ?? $this->gst_amount ?? 0);
        return round($base + $tax, 2);
    }

    /**
     * Get the resolved billing anchor day (1-31).
     */
    public function getBillingAnchorDayAttribute($value): int
    {
        if (!empty($value) && (int) $value >= 1 && (int) $value <= 31) {
            return (int) $value;
        }
        if (!empty($this->start_date)) {
            return \Carbon\Carbon::parse($this->start_date)->day;
        }
        return 1;
    }

    /**
     * Determine whether the plan is a 1-month (monthly) plan.
     */
    public function isMonthly(): bool
    {
        $duration = strtolower(trim((string) ($this->duration ?? '')));
        if ($duration !== '') {
            if (str_contains($duration, 'month') || $duration === '1' || $duration === 'm') {
                return true;
            }
            if (str_contains($duration, 'year') || str_contains($duration, 'annual') || $duration === '12' || $duration === 'y') {
                return false;
            }
        }

        if (function_exists('tenant') && tenant('billing_cycle')) {
            $cycle = strtolower(trim((string) tenant('billing_cycle')));
            if (str_contains($cycle, 'month')) {
                return true;
            }
            if (str_contains($cycle, 'year') || str_contains($cycle, 'annual')) {
                return false;
            }
        }

        if (!empty($this->start_date) && !empty($this->end_date)) {
            try {
                $start = \Carbon\Carbon::parse($this->start_date)->startOfDay();
                $end = \Carbon\Carbon::parse($this->end_date)->startOfDay();
                if ($start->diffInDays($end) <= 45) {
                    return true;
                }
                return false;
            } catch (\Throwable) {
            }
        }

        return false;
    }

    /**
     * Get the number of warning days before plan expiration.
     * 1-month plan: 10 days before expiry.
     * Yearly plan: 1 month (30 days) before expiry.
     */
    public function getWarningDays(): int
    {
        return $this->isMonthly() ? 10 : 30;
    }
}
