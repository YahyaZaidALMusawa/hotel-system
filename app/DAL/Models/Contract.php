<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    protected $table = 'contracts';
    protected $primaryKey = 'contract_id';

    protected $fillable = [
        'contract_no',
        'contract_date',
        'is_signed',
        'booking_id',
    ];

    protected function casts(): array
    {
        return [
            'contract_date' => 'date',
            'is_signed' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }
}
