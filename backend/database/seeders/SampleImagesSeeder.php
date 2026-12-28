<?php

namespace Database\Seeders;

use App\Models\NewsArticle;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Seller;
use App\Models\Sponsor;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * DEVELOPMENT SAMPLE PHOTOS for the demo records: tournament and news covers, product
 * photos, shop, team and sponsor logos, and player photos. The pictures live in
 * database/seeders/sample-images/<folder>/<key>.jpg and are copied to the public disk.
 *
 * A record only gets a picture when it has none, so a photo changed in the admin panel is kept.
 * A missing file is skipped. Safe to run again on an existing database:
 *   php artisan db:seed --class=SampleImagesSeeder
 * Refuses to run in production.
 */
class SampleImagesSeeder extends Seeder
{
    public const SOURCE = __DIR__.'/sample-images';

    /** news slug => picture key (several articles can share one picture) */
    private const NEWS = [
        'sample-welcome-to-rivalo' => 'welcome',
        'nmothg-ahla-bk-fy-rivalo' => 'welcome',
        'sample-padel-doubles-open-registration-is-open' => 'padel-registration',
        'sample-how-check-in-works-at-the-venue' => 'check-in',
        'sample-9-ball-night-waitlist-is-open' => 'nine-ball-waitlist',
        'sample-building-your-team' => 'building-your-team',
        'welcome-to-rivalo' => 'welcome',
        'padel-doubles-open-registration-is-open' => 'padel-registration',
        'how-check-in-works-at-the-venue' => 'check-in',
        '9-ball-night-waitlist-is-open' => 'nine-ball-waitlist',
        'building-your-team' => 'building-your-team',
    ];

    /** team name => picture key (team slugs end in a random suffix) */
    private const TEAMS = [
        'Net Smashers' => 'padel-pair-a',
        'Erbil Aces' => 'padel-pair-b',
    ];

    private const SPONSORS = [
        'Peak Sports' => 'sponsor-a',
        'Riverside Café' => 'sponsor-b',
    ];

    /** Where the pictures are read from (a test can point this elsewhere). */
    public string $source = self::SOURCE;

    private int $placed = 0;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('SampleImagesSeeder must never run in production.');
        }
        if (! is_dir($this->source)) {
            $this->command?->warn('No sample images folder. Skipping.');

            return;
        }

        foreach (Tournament::where('is_sample_data', true)->get() as $t) {
            $this->fill($t, 'cover_path', 'tournaments', $t->slug, 'tournament-covers');
        }
        foreach (NewsArticle::where('is_sample_data', true)->get() as $a) {
            if (isset(self::NEWS[$a->slug])) {
                $this->fill($a, 'cover_path', 'news', self::NEWS[$a->slug], 'news-covers');
            }
        }
        foreach (Seller::where('is_sample_data', true)->get() as $s) {
            $this->fill($s, 'logo_path', 'sellers', $s->slug, 'sellers');
        }
        foreach (Team::where('is_sample_data', true)->get() as $team) {
            if (isset(self::TEAMS[$team->name])) {
                $this->fill($team, 'logo_path', 'teams', self::TEAMS[$team->name], 'team-logos');
            }
        }
        foreach (Sponsor::where('is_sample_data', true)->get() as $sponsor) {
            if (isset(self::SPONSORS[$sponsor->name])) {
                $this->fill($sponsor, 'logo_path', 'sponsors', self::SPONSORS[$sponsor->name], 'sponsors');
            }
        }
        foreach (User::where('is_sample_data', true)->get() as $u) {
            $this->fill($u, 'avatar_path', 'players', $u->username, 'avatars');
        }
        foreach (Product::where('is_sample_data', true)->whereDoesntHave('images')->get() as $p) {
            $path = $this->copy('products', $p->slug, 'products');
            if ($path) {
                ProductImage::create(['product_id' => $p->id, 'path' => $path, 'alt' => $p->name('en'), 'sort_order' => 0]);
            }
        }

        $this->command?->info("Sample photos placed: {$this->placed}.");
    }

    private function fill(Model $model, string $column, string $folder, string $key, string $dir): void
    {
        if ($model->getAttribute($column)) {
            return;
        }
        $path = $this->copy($folder, $key, $dir);
        if ($path) {
            $model->forceFill([$column => $path])->saveQuietly();
        }
    }

    /** Copies sample-images/<folder>/<key>.jpg to <dir>/sample-<key>.jpg on the public disk. */
    private function copy(string $folder, string $key, string $dir): ?string
    {
        $file = $this->source."/{$folder}/{$key}.jpg";
        if (! is_file($file)) {
            return null;
        }
        $path = "{$dir}/sample-{$key}.jpg";
        Storage::disk('public')->put($path, file_get_contents($file));
        $this->placed++;

        return $path;
    }
}
