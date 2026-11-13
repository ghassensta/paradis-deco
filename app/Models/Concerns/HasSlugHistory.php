<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Partagé par Product et Inspiration : slug unique, et anciens slugs gardés
 * pour rediriger en 301 les adresses déjà indexées ou partagées.
 *
 * Le modèle déclare slugRedirects(), un hasMany vers sa table d'anciens slugs
 * (colonnes old_slug unique + clé étrangère du modèle).
 */
trait HasSlugHistory
{
    abstract public function slugRedirects(): HasMany;

    /** Garantit l'unicité du slug sans écraser celui d'un autre enregistrement. */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: Str::slug(class_basename(static::class));
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /**
     * Change le slug en gardant l'ancien comme redirection 301. Le nouveau
     * slug cesse d'être une redirection s'il en était une.
     */
    public function changeSlug(string $slug): void
    {
        if ($slug === $this->slug) {
            return;
        }

        $redirects = $this->slugRedirects()->getRelated()->newQuery();

        (clone $redirects)->where('old_slug', $slug)->delete();
        (clone $redirects)->updateOrCreate(
            ['old_slug' => $this->slug],
            [$this->slugRedirects()->getForeignKeyName() => $this->getKey()]
        );

        $this->update(['slug' => $slug]);
    }

    /** Enregistrement actif auquel un ancien slug redirige, s'il existe. */
    public static function findByOldSlug(string $slug): ?static
    {
        $relation = (new static)->slugRedirects();
        $redirect = $relation->getRelated()->newQuery()->where('old_slug', $slug)->first();

        return $redirect
            ? static::where('is_active', true)->find($redirect->{$relation->getForeignKeyName()})
            : null;
    }
}
