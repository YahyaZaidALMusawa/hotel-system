<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cancellation extends Model
{
    protected $table = 'cancellations';
    protected $primaryKey = 'cancel_id';

    protected $fillable = [
        'cancel_date',
        'cancel_channel',
        'booking_stage',
        'reason',
        'refund_amount',
        'booking_id',
    ];

    protected function casts(): array
    {
        return [
            'cancel_date' => 'datetime',
            'refund_amount' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }

    public function reversalEntries(): HasMany
    {
        return $this->hasMany(ReversalEntry::class, 'cancel_id', 'cancel_id');
    }
}
