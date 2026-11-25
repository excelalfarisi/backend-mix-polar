<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobDetail extends Model
{
    protected $table = 'job_details';
    protected $primaryKey = 'id_job_detail';

    protected $fillable = [
        'id_job', 'internship_duration', 'internship_period', 'quota_students',
        'placement_address', 'conversion_sks', 'benefits', 'responsibilities',
        'recommended_majors', 'required_competencies', 'preferred_competencies', 'work_model',
        'minimum_semester', 'minimum_gpa', 'employment_type', 'contract_duration', 'baak_review_status',
        'baak_review_submitted_at', 'baak_reviewed_at', 'baak_review_note',
    ];

    protected function casts(): array
    {
        return [
            'benefits' => 'array',
            'responsibilities' => 'array',
            'recommended_majors' => 'array',
            'required_competencies' => 'array',
            'preferred_competencies' => 'array',
            'minimum_gpa' => 'decimal:2',
            'baak_review_submitted_at' => 'datetime',
            'baak_reviewed_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'id_job', 'id_job');
    }
}
