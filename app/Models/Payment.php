<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'purpose',
        'amount',
        'transaction_id',
        'sender_number',
        'screenshot_path',
        'status',
        'paid_at',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    // Payment belongs to a student
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Payment verified by admin
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
