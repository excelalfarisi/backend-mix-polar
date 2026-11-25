<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobCategory extends Model
{
    protected $table = 'job_categories';
    protected $primaryKey = 'id_job_category';
    public $timestamps = false;

    protected $fillable = ['name', 'description'];

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class, 'id_job_category', 'id_job_category');
    }
}
