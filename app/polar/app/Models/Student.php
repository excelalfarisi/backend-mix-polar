<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $table = 'students';
    protected $primaryKey = 'id_student';

    protected $fillable = [
        'id_user', 'student_number', 'name', 'phone', 'bio', 'profile_photo', 'cv_url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'id_student', 'id_student');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class, 'id_student', 'id_student');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(JobBookmark::class, 'id_student', 'id_student');
    }
}
