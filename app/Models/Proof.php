<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Proof extends Model
{
    use HasFactory;

    /**
     * Primary key.
     */
    protected $primaryKey = 'proof_id';

    /**
     * Mass assignable fields.
     */
    protected $fillable = [
        'fund_request_id',
        'image_proof',
        'description',
        'uploaded_at',
        'file_hash',
        'uploaded_by',
        'review_status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
    ];

    /**
     * Cast attributes.
     */
    protected $casts = [
        'uploaded_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    /**
     * Compare the stored photo with the fingerprint taken at upload.
     *
     * true  = the file is exactly what was uploaded
     * false = the file was changed or is missing
     * null  = uploaded before fingerprints were recorded
     */
    public function isUnchanged(): ?bool
    {
        if (!$this->file_hash) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($this->image_proof)
            && hash_equals(
                $this->file_hash,
                hash_file('sha256', $disk->path($this->image_proof))
            );
    }

    /**
     * Text and color for the review status shown to everyone.
     */
    public function reviewLabel(): array
    {
        return match ($this->review_status) {
            'Verified' => ['Verified by admin', 'green'],
            'Retake' => ['New photo requested', 'amber'],
            'Suspicious' => ['Under investigation', 'red'],
            'Replaced' => ['Replaced by a new photo', 'slate'],
            default => ['Waiting for admin review', 'amber'],
        };
    }

    public function reports()
    {
        return $this->hasMany(ProofReport::class, 'proof_id', 'proof_id');
    }

    public function openReports()
    {
        return $this->reports()->whereNull('resolved_at');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }

    public function imageUrl(): string
    {
        return asset('storage/' . $this->image_proof);
    }

    /**
     * Proof belongs to a fund request.
     */
    public function fundRequest()
    {
        return $this->belongsTo(
            FundRequest::class,
            'fund_request_id',
            'fund_request_id'
        );
    }
}