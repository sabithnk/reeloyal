<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessVerificationDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'business_id',
        'document_type',
        'document_number',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'notes',
        'is_verified',
        'verified_at',
        'verified_by'
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'file_size' => 'integer'
    ];

    const DOCUMENT_TYPES = [
        'business_license' => 'Business License',
        'tax_certificate' => 'Tax Certificate',
        'insurance_document' => 'Insurance Document',
        'identity_proof' => 'Identity Proof',
        'address_proof' => 'Address Proof',
        'other' => 'Other'
    ];

    // Document types
    const TYPE_BUSINESS_LICENSE = 'business_license';
    const TYPE_TAX_CERTIFICATE = 'tax_certificate';
    const TYPE_IDENTITY_PROOF = 'identity_proof';
    const TYPE_ADDRESS_PROOF = 'address_proof';
    const TYPE_BANK_STATEMENT = 'bank_statement';
    const TYPE_OTHER = 'other';

    // Status types
    const STATUS_PENDING = 'pending';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';

    // Relationships
    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // Scopes
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    public function scopeUnverified($query)
    {
        return $query->where('is_verified', false);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }

    // Methods
    public function verify(User $verifier)
    {
        $this->update([
            'is_verified' => true,
            'verified_at' => now(),
            'verified_by' => $verifier->id
        ]);

        // Check if all documents are verified
        $allVerified = $this->business->verificationDocuments()
            ->where('is_verified', false)
            ->count() === 0;

        if ($allVerified) {
            $this->business->update([
                'is_verified' => true,
                'verified_at' => now()
            ]);
        }
    }

    public function unverify()
    {
        $this->update([
            'is_verified' => false,
            'verified_at' => null,
            'verified_by' => null
        ]);

        // Update business verification status
        $this->business->update([
            'is_verified' => false,
            'verified_at' => null
        ]);
    }

    public function getFileUrl()
    {
        return asset('storage/' . $this->file_path);
    }

    public function getFileSize()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;

        while ($bytes >= 1024 && $index < count($units) - 1) {
            $bytes /= 1024;
            $index++;
        }

        return round($bytes, 2) . ' ' . $units[$index];
    }

    // Static Methods
    public static function getDocumentTypes()
    {
        return self::DOCUMENT_TYPES;
    }

    // Events
    protected static function boot()
    {
        parent::boot();

        static::created(function ($document) {
            // Notify business owner
            $document->business->owner->notify(new DocumentUploaded($document));
        });

        static::updated(function ($document) {
            if ($document->isDirty('is_verified')) {
                if ($document->is_verified) {
                    // Notify business owner of verification
                    $document->business->owner->notify(new DocumentVerified($document));
                } else {
                    // Notify business owner of unverification
                    $document->business->owner->notify(new DocumentUnverified($document));
                }
            }
        });
    }
} 