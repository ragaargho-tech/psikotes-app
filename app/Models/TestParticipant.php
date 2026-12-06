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

    /** Status yang sudah diserahkan ke asesor, urut sesuai alur. */
    public const STATUS_UNTUK_ASESOR = [self::STATUS_SIAP_DITELAAH, self::STATUS_DITELAAH, self::STATUS_FINAL];

    public const LABEL_STATUS = [
        self::STATUS_DRAF => 'Draf',
        self::STATUS_SIAP_DITELAAH => 'Siap ditelaah',
        self::STATUS_DITELAAH => 'Ditelaah',
        self::STATUS_FINAL => 'Final',
    ];

    protected $fillable = ['test_session_id', 'student_id', 'no_urut', 'status', 'kraepelin_catatan'];

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    /** Sudah ada hasil tes, penilaian, atau revisi untuk peserta ini (pendaftaran sesi tidak boleh dilepas bila ya). */
    public function punyaHasil(): bool
    {
        return $this->cfitResult()->exists()
            || $this->eppsResult()->exists()
            || $this->eppsJawaban()->exists()
            || $this->cfitJawaban()->exists()
            || $this->learningStyleResult()->exists()
            || $this->interestResult()->exists()
            || $this->aspectScores()->exists()
            || $this->revisions()->exists();
    }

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

    public function eppsJawaban(): HasOne
    {
        return $this->hasOne(EppsJawaban::class);
    }

    public function cfitJawaban(): HasOne
    {
        return $this->hasOne(CfitJawaban::class);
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
