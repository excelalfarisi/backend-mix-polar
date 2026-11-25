<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    protected $table = 'companies';
    protected $primaryKey = 'id_company';

    protected $fillable = [
        'id_user', 'company_name', 'description', 'address', 'phone', 'website', 'logo',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function verification(): HasOne
    {
        return $this->hasOne(CompanyVerification::class, 'id_company', 'id_company');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class, 'id_company', 'id_company');
    }

    public function profileDetails(): HasOne
    {
        return $this->hasOne(CompanyProfileDetail::class, 'id_company', 'id_company');
    }

    public function legalDocuments(): HasMany
    {
        return $this->hasMany(CompanyLegalDocument::class, 'id_company', 'id_company');
    }
}
