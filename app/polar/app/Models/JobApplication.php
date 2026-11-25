<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $table = 'job_applications';
    protected $primaryKey = 'id_application';
    public $timestamps = false;

    protected $fillable = [
        'id_job', 'id_student', 'cv_url', 'portfolio_url', 'cover_letter', 'status', 'applied_at',
    ];

    protected function casts(): array
    {
        return ['applied_at' => 'datetime'];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'id_job', 'id_job');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'id_student', 'id_student');
    }
}
