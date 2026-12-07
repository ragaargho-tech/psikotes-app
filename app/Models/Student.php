<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    // NIS tidak dipakai lagi (hanya NISN); kolom nis di tabel dibiarkan untuk data lama.
    protected $fillable = ['school_id', 'class_id', 'ruang_tes_id', 'project_id', 'tanggal_tes', 'nisn', 'nama', 'jenis_kelamin', 'tanggal_lahir'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_tes' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function projek(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function ruangTes(): BelongsTo
    {
        return $this->belongsTo(TestRoom::class, 'ruang_tes_id');
    }

    public function testParticipants(): HasMany
    {
        return $this->hasMany(TestParticipant::class);
    }
}
