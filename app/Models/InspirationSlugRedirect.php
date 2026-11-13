<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspirationSlugRedirect extends Model
{
    protected $fillable = ['old_slug', 'inspiration_id'];

    public function inspiration(): BelongsTo
    {
        return $this->belongsTo(Inspiration::class);
    }
}
