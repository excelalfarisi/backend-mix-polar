<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyLegalDocument extends Model
{
    protected $table = 'company_legal_documents';
    protected $primaryKey = 'id_company_document';

    protected $fillable = [
        'id_company', 'document_type', 'document_number', 'verification_status',
        'valid_until', 'document_url',
    ];

    protected function casts(): array
    {
        return ['valid_until' => 'date'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company', 'id_company');
    }
}
