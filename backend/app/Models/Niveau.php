<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Niveau extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nom',
        'code',
        'description',
    ];

    /**
     * Get the matieres for this niveau.
     */
    public function matieres()
    {
        return $this->hasMany(Matiere::class);
    }

    /**
     * Scope a query to only include niveaux by code.
     */
    public function scopeByCode($query, $code)
    {
        return $query->where('code', $code);
    }

    /**
     * Get the average evaluation score for this niveau.
     */
    public function getAverageScoreAttribute()
    {
        return $this->matieres()
                    ->with('evaluations')
                    ->get()
                    ->flatMap(function ($matiere) {
                        return $matiere->evaluations->where('is_submitted', true);
                    })
                    ->avg('note_globale');
    }

    /**
     * Get the number of evaluations for this niveau.
     */
    public function getEvaluationsCountAttribute()
    {
        return $this->matieres()
                    ->with('evaluations')
                    ->get()
                    ->flatMap(function ($matiere) {
                        return $matiere->evaluations->where('is_submitted', true);
                    })
                    ->count();
    }
} 