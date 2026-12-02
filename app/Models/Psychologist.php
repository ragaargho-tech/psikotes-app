<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Psychologist extends Model
{
    protected $fillable = ['user_id', 'nama', 'sipp', 'link_ttd'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function testSessions(): HasMany
    {
        return $this->hasMany(TestSession::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
