<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobBookmark extends Model
{
    protected $table = 'job_bookmarks';
    protected $primaryKey = 'id_bookmark';
    public $timestamps = false;

    protected $fillable = ['id_job', 'id_student', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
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
