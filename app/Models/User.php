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

#[Fillable(['name', 'email', 'password', 'google_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Resolve the dashboard URL path for the user's assigned role.
     */
    public function dashboardRoute(): string
    {
        return match (true) {
            $this->hasRole('admin') => route('admin.dashboard', absolute: false),
            $this->hasRole('siswa') => route('dashboard.siswa', absolute: false),
            $this->hasRole('perusahaan') => route('perusahaan.dashboard', absolute: false),
            $this->hasRole('pembimbing') => route('pembimbing.dashboard', absolute: false),
            $this->hasRole('sekolah') => route('sekolah.dashboard', absolute: false),
            default => '/',
        };
    }

    /**
     * Resolve the sidebar menu partial view name for the user's assigned role.
     */
    public function sidebarMenuView(): string
    {
        return match (true) {
            $this->hasRole('admin') => 'dashboard.layouts.menu.admin',
            $this->hasRole('perusahaan') => 'dashboard.layouts.menu.perusahaan',
            $this->hasRole('pembimbing') => 'dashboard.layouts.menu.guru',
            $this->hasRole('sekolah') => 'dashboard.layouts.menu.sekolah',
            default => 'dashboard.layouts.menu.siswa',
        };
    }

    /**
     * Build up to two uppercase initials from the user's name.
     */
    public function initials(): string
    {
        $initials = collect(explode(' ', $this->name ?? ''))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'S';
    }

    /**
     * Format the navbar profile subtitle from class and school attributes.
     */
    public function profileSubtitle(): string
    {
        $class = $this->kelas ?? 'XII RPL 1';
        $school = $this->sekolah ?? 'SMK Antariksa 1 Sidoarjo';

        return "{$class} • {$school}";
    }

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
}
