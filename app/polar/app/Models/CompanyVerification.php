<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyVerification extends Model
{
    protected $table = 'company_verifications';
    protected $primaryKey = 'id_verification';
    public $timestamps = false;

    protected $fillable = [
        'id_company', 'verification_status', 'document_url', 'verified_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company', 'id_company');
    }
}
