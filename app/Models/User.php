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

#[Fillable(['name', 'email', 'password', 'warna_aksen', 'warna_sidebar'])]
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
        return config("theme_colors.accent.{$this->warna_aksen}.hex", config('theme_colors.default_accent'));
    }

    /**
     * Warna sidebar pengguna dalam bentuk heksa; memakai bawaan bila belum diatur.
     */
    public function sidebarColor(): string
    {
        return config("theme_colors.sidebar.{$this->warna_sidebar}.hex", config('theme_colors.default_sidebar'));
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
