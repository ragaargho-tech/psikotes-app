<?php

namespace App\Policies;

use App\Models\TestParticipant;
use App\Models\User;

class TestParticipantPolicy
{
    /** Operator, skorer, dan admin boleh mengisi hasil selama peserta masih berstatus draf. */
    public function isiHasil(User $user, TestParticipant $participant): bool
    {
        return $user->hasAnyRole(['operator', 'skorer', 'admin'])
            && $participant->status === TestParticipant::STATUS_DRAF;
    }

    /** Menyerahkan peserta draf ke asesor: peran yang sama dengan pengisi hasil. */
    public function serahkan(User $user, TestParticipant $participant): bool
    {
        return $this->isiHasil($user, $participant);
    }

    /** Membuka layar telaah satu peserta: asesor, dan hanya setelah peserta diserahkan. */
    public function telaah(User $user, TestParticipant $participant): bool
    {
        return $user->hasRole('asesor')
            && in_array($participant->status, TestParticipant::STATUS_UNTUK_ASESOR, true);
    }

    /** Hanya asesor yang boleh merevisi nilai, dan hanya sebelum final. */
    public function revisi(User $user, TestParticipant $participant): bool
    {
        return $user->hasRole('asesor')
            && in_array($participant->status, [TestParticipant::STATUS_SIAP_DITELAAH, TestParticipant::STATUS_DITELAAH], true);
    }

    public function tandaiDitelaah(User $user, TestParticipant $participant): bool
    {
        return $user->hasRole('asesor') && $participant->status === TestParticipant::STATUS_SIAP_DITELAAH;
    }

    /** Hanya asesor yang boleh menyetujui laporan. */
    public function setujui(User $user, TestParticipant $participant): bool
    {
        return $user->hasRole('asesor') && $participant->status === TestParticipant::STATUS_DITELAAH;
    }

    /** Membuka kembali data final hanya oleh asesor (catatan wajib diperiksa di FormRequest dan layanan). */
    public function bukaKembali(User $user, TestParticipant $participant): bool
    {
        return $user->hasRole('asesor') && $participant->status === TestParticipant::STATUS_FINAL;
    }

    /** Kesimpulan laporan diisi asesor selama data belum final (sama dengan hak revisi). */
    public function isiKesimpulan(User $user, TestParticipant $participant): bool
    {
        return $this->revisi($user, $participant);
    }

    /** Cetak PDF: kepala lab, asesor, dan admin; hanya untuk laporan final (diperiksa lagi di layanan cetak). */
    public function cetakLaporan(User $user, TestParticipant $participant): bool
    {
        return $user->hasAnyRole(['kepala_lab', 'asesor', 'admin'])
            && $participant->status === TestParticipant::STATUS_FINAL;
    }
}
