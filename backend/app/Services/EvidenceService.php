<?php

namespace App\Services;

use App\Models\MatchResult;
use App\Models\ResultDispute;
use App\Models\ResultEvidence;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Support\ImageSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Result photos: players attach up to three photos (a scoreboard, a score sheet) when they submit
 * a result or raise a dispute. Photos are re-encoded (which drops EXIF data such as GPS location),
 * kept on the private evidence disk, and shown only to the players in the match and to the
 * tournament's referees, through links that expire.
 *
 * Files are written before the database transaction and removed again if it fails (discard()),
 * so a failed submission leaves no orphan photos.
 */
class EvidenceService
{
    public const MAX_PHOTOS = 3;

    public const MAX_KB = 8192;

    /** Longest side kept, in pixels: enough to read a scoreboard. */
    private const MAX_PX = 2000;

    /** Validation rules for a "photos" upload field. */
    public static function rules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_KB, 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
        ];
    }

    /**
     * @param  array<UploadedFile>  $files
     * @return list<array{disk: string, path: string, mime: string, size_bytes: int, width: ?int, height: ?int}>
     */
    public function store(array $files): array
    {
        $disk = (string) config('rivalo.evidence_disk', 'local');
        $stored = [];
        try {
            foreach (array_slice(array_values($files), 0, self::MAX_PHOTOS) as $file) {
                $clean = ImageSanitizer::reencode($file, self::MAX_PX);
                $bytes = $clean ?? (string) $file->get();
                $size = @getimagesizefromstring($bytes) ?: [null, null];
                $path = 'evidence/'.now()->format('Y/m').'/'.Str::uuid().'.'.($clean === null ? $file->extension() : 'jpg');
                Storage::disk($disk)->put($path, $bytes);
                $stored[] = [
                    'disk' => $disk,
                    'path' => $path,
                    'mime' => $clean === null ? (string) $file->getMimeType() : 'image/jpeg',
                    'size_bytes' => strlen($bytes),
                    'width' => $size[0] ?: null,
                    'height' => $size[1] ?: null,
                ];
            }
        } catch (\Throwable $e) {
            $this->discard($stored);
            throw $e;
        }

        return $stored;
    }

    /** Removes files written by store() when the submission they belonged to failed. */
    public function discard(array $stored): void
    {
        foreach ($stored as $s) {
            Storage::disk($s['disk'])->delete($s['path']);
        }
    }

    /** Records stored photos against a result or a dispute. Call inside the caller's transaction. */
    public function attach(array $stored, TournamentMatch $match, User $user, ?MatchResult $result = null, ?ResultDispute $dispute = null): void
    {
        foreach ($stored as $s) {
            ResultEvidence::create($s + [
                'match_id' => $match->id,
                'match_result_id' => $result?->id,
                'result_dispute_id' => $dispute?->id,
                'uploaded_by_id' => $user->id,
            ]);
        }
    }

    /** Players in the match and the tournament's referees (and fixture managers). */
    public function canView(?User $user, TournamentMatch $match): bool
    {
        if (! $user) {
            return false;
        }

        return $match->slotForUser($user) !== null
            || $user->can('reviewResults', $match->tournament)
            || $user->can('manageFixtures', $match->tournament);
    }
}
