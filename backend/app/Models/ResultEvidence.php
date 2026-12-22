<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A photo attached to a submitted result or a dispute. Private: see EvidenceService::url(). */
#[Fillable(['match_id', 'match_result_id', 'result_dispute_id', 'uploaded_by_id', 'disk', 'path', 'mime', 'size_bytes', 'width', 'height'])]
class ResultEvidence extends Model
{
    protected $table = 'result_evidence';

    public function match(): BelongsTo
    {
        return $this->belongsTo(TournamentMatch::class, 'match_id');
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(MatchResult::class, 'match_result_id');
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(ResultDispute::class, 'result_dispute_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    /** A short-lived signed link. Callers must check the viewer may see it (EvidenceService::canView). */
    public function temporaryUrl(int $minutes = 30): string
    {
        return Storage::disk($this->disk)->temporaryUrl($this->path, now()->addMinutes($minutes));
    }
}
