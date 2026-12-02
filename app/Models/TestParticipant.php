<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TestParticipant extends Model
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_SIAP_DITELAAH = 'siap_ditelaah';

    public const STATUS_DITELAAH = 'ditelaah';

    public const STATUS_FINAL = 'final';

    protected $fillable = ['test_session_id', 'student_id', 'no_urut', 'status', 'kraepelin_catatan'];

    public function testSession(): BelongsTo
    {
        return $this->belongsTo(TestSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function cfitResult(): HasOne
    {
        return $this->hasOne(CfitResult::class);
    }

    public function eppsResult(): HasOne
    {
        return $this->hasOne(EppsResult::class);
    }

    public function learningStyleResult(): HasOne
    {
        return $this->hasOne(LearningStyleResult::class);
    }

    public function interestResult(): HasOne
    {
        return $this->hasOne(InterestResult::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    public function aspectScores(): HasMany
    {
        return $this->hasMany(AspectScore::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class);
    }
}
