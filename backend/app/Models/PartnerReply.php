<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A player offering to partner the poster (pending, accepted, declined or withdrawn). */
#[Fillable(['partner_request_id', 'user_id', 'message', 'status'])]
class PartnerReply extends Model
{
    protected $attributes = ['status' => 'pending'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(PartnerRequest::class, 'partner_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
