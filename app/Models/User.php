<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_PROVISEUR = 'proviseur';
    const ROLE_VICE_PRINCIPAL = 'vice_principal';
    const ROLE_CENSEUR = 'censeur';
    const ROLE_ENSEIGNANT = 'enseignant';
    const ROLE_ETUDIANT = 'etudiant';
    const ROLE_VISITEUR = 'visiteur';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'sexe',
        'phone',
        'adresse',
        'password',
        'role',
        'school_id',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'civility',
        'civility_abbr',
        'formal_title',
    ];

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

    public function isSuperAdmin()
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isVicePrincipal(): bool
    {
        return $this->role === self::ROLE_VICE_PRINCIPAL;
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function levelsControlled()
    {
        return $this->hasMany(Level::class, 'censeur_id');
    }

    public function teacherAssignments()
    {
        return $this->hasMany(\App\Models\TeacherAssignment::class);
    }

    public function isBlocked()
    {
        return $this->status === 'blocked';
    }

    protected static function booted()
    {
        static::deleting(function ($user) {
            if ($user->role === self::ROLE_SUPER_ADMIN) {
                throw new \Exception("Le profil Super Administrateur ne peut jamais être supprimé.");
            }
        });
    }

    public function getCivilityAttribute(): string
    {
        return match ($this->sexe) {
            'M'     => 'Monsieur',
            'F'     => 'Madame',
            default => 'M./Mme',
        };
    }

    public function getCivilityAbbrAttribute(): string
    {
        return match ($this->sexe) {
            'M'     => 'M.',
            'F'     => 'Mme',
            default => 'M./Mme',
        };
    }

    public function getFormalTitleAttribute(): string
    {
        $isF = $this->sexe === 'F';
        $headTitle = $this->school?->head_title ?: 'Proviseur';
        $cleanHead = trim(preg_replace('/^(le|la|l\')\s+/i', '', $headTitle));
        $lowerHead = mb_strtolower($cleanHead);

        return match ($this->role) {
            self::ROLE_PROVISEUR      => match ($lowerHead) {
                'principal' => $isF ? 'Madame la Principale' : 'Monsieur le Principal',
                'directeur' => $isF ? 'Madame la Directrice' : 'Monsieur le Directeur',
                'directeur général', 'directeur general' => $isF ? 'Madame la Directrice Générale' : 'Monsieur le Directeur Général',
                'headmaster' => 'The Principal',
                default     => $isF ? ("Madame la " . $cleanHead) : ("Monsieur le " . $cleanHead),
            },
            self::ROLE_VICE_PRINCIPAL => match ($lowerHead) {
                'principal' => $isF ? 'Madame la Vice-Principale' : 'Monsieur le Vice-Principal',
                'directeur' => $isF ? 'Madame la Directrice Adjointe' : 'Monsieur le Directeur Adjoint',
                default     => $isF ? ("Madame la Vice-" . $cleanHead) : ("Monsieur le Vice-" . $cleanHead),
            },
            self::ROLE_CENSEUR        => $isF ? 'Madame la Censeure' : 'Monsieur le Censeur',
            self::ROLE_ENSEIGNANT     => $isF ? 'Madame' : 'Monsieur',
            'surveillant'             => $isF ? 'Madame la Surveillante Générale' : 'Monsieur le Surveillant Général',
            'comptable'               => $isF ? 'Madame l\'Économe' : 'Monsieur l\'Économe',
            default                   => $this->civility,
        };
    }
}
