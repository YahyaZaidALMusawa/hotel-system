<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReversalEntry extends Model
{
    protected $table = 'reversal_entries';
    protected $primaryKey = 'reversal_id';

    protected $fillable = [
        'reversal_date',
        'amount',
        'reason',
        'cancel_id',
        'payment_id',
        'method_id',
        'approved_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'reversal_date' => 'datetime',
            'amount' => 'float',
        ];
    }

    public function cancellation(): BelongsTo
    {
        return $this->belongsTo(Cancellation::class, 'cancel_id', 'cancel_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }

    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'method_id', 'method_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id', 'user_id');
    }
}
