<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationSuspension extends Model
{
    protected $primaryKey = 'suspension_id';

    protected $fillable = [
        'organization_id', 'proof_id', 'reason', 'suspended_by', 'starts_at', 'ends_at',
        'appeal_message', 'appeal_photo', 'appeal_photo_hash', 'appealed_at',
        'appeal_status', 'appeal_response', 'outcome', 'resolved_by', 'resolved_at',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'appealed_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->whereNull('resolved_at');
    }

    public function isActive(): bool
    {
        return $this->resolved_at === null;
    }

    /** The ban days are over, but the admin has not decided yet. */
    public function isOverdue(): bool
    {
        return $this->isActive() && $this->ends_at->isPast();
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'organization_id', 'organization_id');
    }

    public function proof()
    {
        return $this->belongsTo(Proof::class, 'proof_id', 'proof_id');
    }

    public function suspendedBy()
    {
        return $this->belongsTo(User::class, 'suspended_by', 'user_id');
    }

    public function resolvedBy()
    {
        return $this->belongsTo(User::class, 'resolved_by', 'user_id');
    }
}
