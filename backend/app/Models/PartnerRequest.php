<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** "Need a partner" post for a pair tournament (open, matched or closed). */
#[Fillable(['tournament_id', 'user_id', 'note', 'status', 'partner_id', 'tournament_entry_id', 'closed_at'])]
class PartnerRequest extends Model
{
    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(PartnerReply::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
