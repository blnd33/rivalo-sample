<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A player follows another player ('user') or a team ('team'). */
#[Fillable(['follower_id', 'followable_type', 'followable_id'])]
class Follow extends Model
{
    public const UPDATED_AT = null;

    public function follower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'follower_id');
    }
}
