<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Tournament;
use App\Models\TournamentPhoto;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Tournament photo galleries. Staff who can edit the tournament add and remove photos; images are
 * re-encoded on upload (ImageSanitizer), which strips location data. Public on the tournament page
 * once the tournament is public.
 */
class GalleryService
{
    public const MAX_PHOTOS = 200;

    /** @param  list<string>  $paths  files already stored on the public disk */
    public function add(Tournament $tournament, User $staff, array $paths, ?string $caption = null): int
    {
        $this->assertCan($staff, $tournament);

        return DB::transaction(function () use ($tournament, $staff, $paths, $caption) {
            Tournament::whereKey($tournament->id)->lockForUpdate()->first();
            $count = TournamentPhoto::where('tournament_id', $tournament->id)->count();
            if ($count + count($paths) > self::MAX_PHOTOS) {
                throw DomainRuleException::make('gallery_full', 'A gallery holds up to :max photos.', 422, ['max' => self::MAX_PHOTOS]);
            }
            $sort = (int) TournamentPhoto::where('tournament_id', $tournament->id)->max('sort');
            foreach (array_values($paths) as $path) {
                TournamentPhoto::create([
                    'tournament_id' => $tournament->id,
                    'path' => $path,
                    'caption' => filled($caption) ? mb_substr(trim($caption), 0, 160) : null,
                    'sort' => ++$sort,
                    'uploaded_by_id' => $staff->id,
                ]);
            }
            Audit::record('gallery.photos_added', $tournament, new: ['count' => count($paths)], actorId: $staff->id);

            return count($paths);
        });
    }

    public function remove(TournamentPhoto $photo, User $staff): void
    {
        $tournament = Tournament::findOrFail($photo->tournament_id);
        $this->assertCan($staff, $tournament);
        $path = $photo->path;
        $photo->delete();
        Storage::disk('public')->delete($path);
        Audit::record('gallery.photo_removed', $tournament, old: ['photo_id' => $photo->id], actorId: $staff->id);
    }

    /** Public gallery rows. @return list<array{id: int, url: string, caption: ?string}> */
    public static function publicPhotos(Tournament $tournament): array
    {
        if (! $tournament->status->isPublic()) {
            return [];
        }

        return TournamentPhoto::where('tournament_id', $tournament->id)->orderBy('sort')->orderBy('id')->get()
            ->map(fn (TournamentPhoto $p) => ['id' => $p->id, 'url' => $p->url(), 'caption' => $p->caption])
            ->all();
    }

    private function assertCan(User $staff, Tournament $tournament): void
    {
        if (! $staff->can('update', $tournament)) {
            throw DomainRuleException::make('not_allowed', 'Only staff who manage this tournament can change its photos.', 403);
        }
    }
}
