<?php

namespace App\Models;

use App\Models\Concerns\HasSlugHistory;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Inspiration extends Model
{
    use HasSlugHistory;

    protected $table = 'inspirations';

    protected $fillable = [
        'image',
        'title',
        'slug',
        'resume',
        'description',
        'meta_title',
        'meta_description',
        'is_active',
    ];

    protected $casts = [
        'slug' => 'string',
        'is_active' => 'boolean',
    ];

    /**
     * Get the route key for the model.
     *
     * @return string
     */
    /**
     * Contenu re-nettoyé à l'affichage : couvre aussi les inspirations
     * enregistrées avant la mise en place du filtre serveur.
     */
    public function getSafeDescriptionAttribute(): string
    {
        return RichText::toHtml($this->description);
    }

    /** Résumé toujours rendu en texte : il s'affiche dans des cartes. */
    public function getSafeResumeAttribute(): string
    {
        return RichText::toText($this->resume);
    }

    public function getEditorDescriptionAttribute(): string
    {
        return $this->safe_description;
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    /**
     * Scope for active inspirations.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(InspirationSlugRedirect::class);
    }

    /**
     * Le slug est généré une seule fois, à la création. Il n'est plus
     * recalculé quand le titre change : seul un changement explicite le
     * modifie (changeSlug), et l'ancienne adresse redirige alors en 301.
     */
    protected static function booted(): void
    {
        static::creating(function (Inspiration $inspiration) {
            if (empty($inspiration->slug)) {
                $inspiration->slug = static::uniqueSlug((string) $inspiration->title);
            }
        });
    }
}
