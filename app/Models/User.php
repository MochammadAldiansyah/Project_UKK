<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'google_id', 'avatar'])]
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
     * Halaman profil yang sesuai role pengguna. Siswa memakai halaman Profil
     * Siswa dan perusahaan memakai halaman Profil Perusahaan di dashboard;
     * role lain memakai halaman profil bawaan.
     */
    public function profileRoute(): string
    {
        return match (true) {
            $this->hasRole('siswa') => route('dashboard.siswa.profil'),
            $this->hasRole('perusahaan') => route('perusahaan.profil'),
            default => route('profile.edit'),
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
     * URL foto profil. Null bila belum diunggah, sehingga tampilan memakai
     * fallback inisial yang sudah tersedia di navbar dan kartu profil.
     */
    public function avatarUrl(): ?string
    {
        if ($this->avatar === null || trim((string) $this->avatar) === '') {
            return null;
        }

        return asset('storage/' . ltrim((string) $this->avatar, '/'));
    }

    /**
     * Profil PKL milik siswa.
     *
     * @return HasOne<SiswaProfile, $this>
     */
    public function siswaProfile(): HasOne
    {
        return $this->hasOne(SiswaProfile::class, 'user_id');
    }

    /**
     * Data perusahaan yang dikelola oleh user ber-role perusahaan.
     *
     * @return HasOne<Perusahaan, $this>
     */
    public function perusahaan(): HasOne
    {
        return $this->hasOne(Perusahaan::class, 'user_id');
    }

    /**
     * Penempatan PKL aktif milik siswa, bila sudah diterima di sebuah unit kerja.
     *
     * @return HasOne<PklPlacement, $this>
     */
    public function activePlacement(): HasOne
    {
        return $this->hasOne(PklPlacement::class, 'user_id')
            ->where('status', PklPlacement::STATUS_ACTIVE)
            ->latestOfMany();
    }

    /**
     * Seluruh penempatan PKL yang pernah dijalani siswa (termasuk yang selesai).
     *
     * @return HasMany<PklPlacement, $this>
     */
    public function placements(): HasMany
    {
        return $this->hasMany(PklPlacement::class, 'user_id');
    }

    /**
     * Riwayat absensi milik siswa.
     *
     * @return HasMany<Absensi, $this>
     */
    public function absensis(): HasMany
    {
        return $this->hasMany(Absensi::class, 'user_id');
    }

    /**
     * Daftar pengajuan lamaran PKL milik siswa.
     *
     * @return HasMany<Pengajuan, $this>
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'user_id');
    }

    /**
     * Format the navbar profile subtitle from class and school attributes,
     * atau dari nama perusahaan untuk akun role perusahaan.
     *
     * Nama perusahaan dibaca lewat relasi, jadi begitu Profil Perusahaan
     * disimpan, kartu profil di header langsung menampilkan nama yang baru.
     */
    public function profileSubtitle(): string
    {
        if ($this->hasRole('perusahaan')) {
            $nama = trim((string) $this->perusahaan?->nama);

            return 'HRD • ' . ($nama !== '' ? $nama : '-');
        }

        if ($this->hasRole('pembimbing')) {
            return 'Guru Pembimbing';
        }

        $parts = array_filter([
            $this->siswaProfile?->kelas,
            $this->siswaProfile?->sekolah,
        ], static fn (?string $part): bool => $part !== null && trim($part) !== '');

        return $parts !== [] ? implode(' • ', $parts) : '-';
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
