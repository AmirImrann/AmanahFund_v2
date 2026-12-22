<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DonationTransaction extends Model
{
    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'user_id',
        'tabung_id',
        'transaction_reference',
        'slot_quantity',
        'total_amount',
        'operating_cost_rate',
        'operating_cost_amount',
        'support_amount',
        'payment_method',
        'payment_status',
        'payment_reference',
        'is_anonymous',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'operating_cost_rate' => 'decimal:2',
            'operating_cost_amount' => 'decimal:2',
            'support_amount' => 'decimal:2',
            'is_anonymous' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Everything the donor pays, in sen: donation, operating cost and tip.
     * total_amount is only the donation that goes to the Tabung.
     */
    public function payableCents(): int
    {
        return $this->cents('total_amount')
            + $this->cents('operating_cost_amount')
            + $this->cents('support_amount');
    }

    public function cents(string $field): int
    {
        return (int) round((float) $this->{$field} * 100);
    }

    /**
     * Paid donations only ("Success" is the legacy value).
     */
    public function scopeSuccessful($query)
    {
        return $query->whereIn('payment_status', ['Successful', 'Success'])
            ->whereNotNull('paid_at');
    }

    /**
     * Name that may be shown on public pages.
     */
    public function publicDonorName(): string
    {
        return $this->is_anonymous
            ? 'Anonymous'
            : ($this->donor?->name ?? 'Anonymous');
    }

    public function donor()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function tabung()
    {
        return $this->belongsTo(Tabung::class, 'tabung_id', 'tabung_id');
    }

    public function slots()
    {
        return $this->hasMany(
            DonationSlot::class,
            'transaction_id',
            'transaction_id'
        );
    }
}
