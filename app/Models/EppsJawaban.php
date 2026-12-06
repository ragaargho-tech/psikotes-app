<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EppsJawaban extends Model
{
    public const JUMLAH_BUTIR = 225;

    protected $table = 'epps_jawaban';

    protected $fillable = ['test_participant_id', 'kode_norma', 'jawaban'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
