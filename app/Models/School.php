<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'head_title',
        'motto',
        'is_active',
        'academic_year',
        'code',
        'passing_grade',
        'repeat_grade',
        'enrollments_open',
        'sections_config',
        'proviseur_id',
        'adjoint_id',
        'theme_color',
        'city',
        'region',
        'departement',
        'contacts',
        'description',
        'video_url',
        'logo_path',
        'cover_image_path',
        'gallery_images',
        'super_admin_consent',
        'is_grades_submission_open',
        'is_report_cards_visible',
        'mocas_mode',
        'mocas_trial_starts_at',
        'mocas_trial_ends_at',
        'mocas_activated_at',
        'mocas_activated_by',
        'mocas_expires_at',
        'mocas_total_queries',
        'mocas_monthly_limit',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'enrollments_open' => 'boolean',
        'sections_config' => 'array',
        'gallery_images' => 'array',
        'super_admin_consent' => 'boolean',
        'is_grades_submission_open' => 'boolean',
        'is_report_cards_visible' => 'boolean',
        'mocas_trial_starts_at' => 'datetime',
        'mocas_trial_ends_at'   => 'datetime',
        'mocas_activated_at'    => 'datetime',
        'mocas_expires_at'      => 'datetime',
    ];

    protected $appends = [
        'logo_url',
        'cover_image_url',
        'formatted_head_title',
    ];

    public static function formatHeadTitle(?string $title): string
    {
        $raw = trim($title ?: 'Proviseur');
        $lower = mb_strtolower($raw, 'UTF-8');
        if (str_starts_with($lower, 'le ') || str_starts_with($lower, 'la ') || str_starts_with($lower, "l'") || str_starts_with($lower, "l’") || str_starts_with($lower, 'the ')) {
            return $raw;
        }
        if (in_array($lower, ['directrice', 'principale', 'proviseure', 'fondatrice'])) {
            return 'La ' . $raw;
        }
        return 'Le ' . $raw;
    }

    public function getFormattedHeadTitleAttribute(): string
    {
        return self::formatHeadTitle($this->head_title);
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (!$this->logo_path) return null;
        if (str_starts_with($this->logo_path, 'http')) {
            return $this->logo_path;
        }
        return asset('storage/' . $this->logo_path);
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (!$this->cover_image_path) return null;
        if (str_starts_with($this->cover_image_path, 'http')) {
            return $this->cover_image_path;
        }
        return asset('storage/' . $this->cover_image_path);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function proviseur()
    {
        return $this->belongsTo(User::class, 'proviseur_id');
    }

    public function adjoint()
    {
        return $this->belongsTo(User::class, 'adjoint_id');
    }

    public function classes()
    {
        return $this->hasMany(Classe::class);
    }

    public function eleves()
    {
        return $this->hasMany(Eleve::class);
    }

    public function matieres()
    {
        return $this->hasMany(Matiere::class);
    }

    public function histories()
    {
        return $this->hasMany(AcademicYearHistory::class)->orderBy('created_at', 'desc');
    }
}
