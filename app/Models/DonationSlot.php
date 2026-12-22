<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonationSlot extends Model
{
    protected $primaryKey = 'slot_id';

    protected $fillable = [
        'transaction_id',
        'slot_number',
        'slot_amount',
    ];

    protected function casts(): array
    {
        return [
            'slot_amount' => 'decimal:2',
        ];
    }

    /**
     * Public slot ID shown to donors, e.g. SLOT-00127.
     */
    public function getCodeAttribute(): string
    {
        return 'SLOT-' . str_pad((string) $this->slot_id, 5, '0', STR_PAD_LEFT);
    }

    public function transaction()
    {
        return $this->belongsTo(
            DonationTransaction::class,
            'transaction_id',
            'transaction_id'
        );
    }
    public function slotAllocation()
{
    return $this->hasOne(
        DonationSlotAllocation::class,
        'slot_id',
        'slot_id'
    );
}
}
