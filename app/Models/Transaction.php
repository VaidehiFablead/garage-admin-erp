<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $table = 'transactions';

    protected $fillable = [
        'user_id',
        'plan_id',
        'client_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'amount',
        'currency',
        'status',
        'payment_method',
        'payment_type',
        'period_start',
        'period_end',
        'description',
        'gst_type',
        'gst_rate',
        'base_amount',
        'tax_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'total_amount',
        'client_gstin',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'base_amount'  => 'decimal:2',
        'tax_amount'   => 'decimal:2',
        'cgst_amount'  => 'decimal:2',
        'sgst_amount'  => 'decimal:2',
        'igst_amount'  => 'decimal:2',
        'total_amount' => 'decimal:2',
        'gst_rate'     => 'decimal:2',
        'period_start' => 'date',
        'period_end'   => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
