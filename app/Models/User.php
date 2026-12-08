<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'palet'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Nama peran dalam bahasa Indonesia, dipisah koma.
     */
    public function roleLabel(): string
    {
        return collect($this->getRoleNames())
            ->map(fn (string $role) => config("sidebar.role_labels.$role", $role))
            ->implode(', ');
    }

    /**
     * Warna aksen pengguna dalam bentuk heksa; memakai bawaan bila belum diatur.
     */
    public function accentColor(): string
    {
        return $this->paletAktif()['aksen'];
    }

    /**
     * Warna sidebar pengguna dalam bentuk heksa; memakai bawaan bila belum diatur.
     */
    public function sidebarColor(): string
    {
        return $this->paletAktif()['sidebar'];
    }

    /**
     * Warna aksen untuk mode gelap. Ikut palet pengguna.
     */
    public function accentColorGelap(): string
    {
        return $this->paletAktif()['aksen_gelap'];
    }

    /**
     * Palet pengguna (aksen, aksen gelap, sidebar). Memakai palet bawaan bila belum dipilih atau tidak dikenal.
     *
     * @return array{aksen: string, aksen_gelap: string, sidebar: string}
     */
    public function paletAktif(): array
    {
        $kunci = array_key_exists($this->palet ?? '', config('theme_colors.palet', []))
            ? $this->palet
            : config('theme_colors.default_palet');

        return config("theme_colors.palet.{$kunci}");
    }

    /**
     * Inisial dua huruf dari nama, untuk avatar.
     */
    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }
}
