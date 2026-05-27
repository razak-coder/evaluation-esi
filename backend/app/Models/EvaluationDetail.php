<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluationDetail extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'evaluation_id',
        'critere_id',
        'note',
        'commentaire',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'note' => 'decimal:2',
    ];

    /**
     * Get the evaluation that owns the detail.
     */
    public function evaluation()
    {
        return $this->belongsTo(Evaluation::class);
    }

    /**
     * Get the critere that owns the detail.
     */
    public function critere()
    {
        return $this->belongsTo(Critere::class);
    }

    /**
     * Scope a query to only include details with valid notes.
     */
    public function scopeWithValidNotes($query)
    {
        return $query->whereNotNull('note')->where('note', '>=', 0);
    }

    /**
     * Get the weighted score for this detail.
     */
    public function getWeightedScoreAttribute()
    {
        return $this->note * $this->critere->poids;
    }
} 