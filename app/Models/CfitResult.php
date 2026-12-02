<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CfitResult extends Model
{
    protected $fillable = ['test_participant_id', 'subtes_1', 'subtes_2', 'subtes_3', 'subtes_4', 'iq_manual'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
