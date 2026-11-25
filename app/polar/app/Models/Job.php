<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    protected $table = 'jobs';
    protected $primaryKey = 'id_job';

    protected $fillable = [
        'id_company', 'id_job_category', 'title', 'description', 'requirements',
        'location', 'job_type', 'salary_min', 'salary_max', 'deadline', 'status',
    ];

    protected function casts(): array
    {
        return [
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'deadline' => 'date',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'id_company', 'id_company');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'id_job_category', 'id_job_category');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_skills', 'id_job', 'id_skill');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'id_job', 'id_job');
    }

    public function details(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(JobDetail::class, 'id_job', 'id_job');
    }
}
