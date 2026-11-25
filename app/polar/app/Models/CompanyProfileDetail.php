<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyProfileDetail extends Model
{
    protected $table = 'company_profile_details';
    protected $primaryKey = 'id_company_profile';

    protected $fillable = [
        'id_company', 'industry_sector', 'ownership_type', 'founded_period', 'employee_scale',
        'operational_area', 'vision', 'mission', 'work_culture', 'collaboration_focus',
        'official_hr_email', 'official_hr_phone',
    ];

    protected function casts(): array
    {
        return ['work_culture' => 'array', 'collaboration_focus' => 'array'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company', 'id_company');
    }
}
