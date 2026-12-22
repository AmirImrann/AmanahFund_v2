<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProofReport extends Model
{
    protected $primaryKey = 'report_id';

    protected $fillable = ['proof_id', 'user_id', 'reason', 'resolved_at'];

    protected $casts = ['resolved_at' => 'datetime'];

    public function proof()
    {
        return $this->belongsTo(Proof::class, 'proof_id', 'proof_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
