<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MocasSetting extends Model
{
    use HasFactory;

    protected $table = 'mocas_settings';

    protected $fillable = [
        'provider',
        'gemini_api_key',
        'gemini_model',
        'openai_api_key',
        'openai_model',
        'temperature',
        'system_prompt_override',
        'humanization_tone',
        'web_search_enabled',
        'strict_school_isolation',
    ];

    public static function current(): self
    {
        return self::firstOrCreate(
            ['id' => 1],
            [
                'provider' => 'gemini',
                'gemini_model' => 'gemini-2.0-flash',
                'openai_model' => 'gpt-4o-mini',
                'temperature' => 0.70,
                'humanization_tone' => "Tu es MOCAS, un conseiller pédagogique et assistant scolaire d'une intelligence vive, très humain, bienveillant, poli, perspicace et chaleureux. Tu t'exprimes avec clarté, naturel et empathie. Tu connais parfaitement le système éducatif camerounais (APC, séquences, trimestres, barème sur 20, séries scientifiques et littéraires). Tu ne récites jamais de phrases toutes faites ou robotiques. Tu réponds précisément aux faits réels de l'établissement sans rien inventer.",
                'web_search_enabled' => true,
                'strict_school_isolation' => true,
            ]
        );
    }
}
