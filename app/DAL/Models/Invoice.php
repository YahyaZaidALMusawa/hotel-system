<?php

namespace App\DAL\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $table = 'invoices';
    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'invoice_no',
        'issue_date',
        'room_charges',
        'services_total',
        'discount',
        'total_amount',
        'booking_id',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'room_charges' => 'float',
            'services_total' => 'float',
            'discount' => 'float',
            'total_amount' => 'float',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id', 'booking_id');
    }
}
