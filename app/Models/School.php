<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    protected $fillable = ['nama', 'alamat'];

    public function classes(): HasMany
    {
        return $this->hasMany(ClassRoom::class, 'school_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function testSessions(): HasMany
    {
        return $this->hasMany(TestSession::class);
    }
}
