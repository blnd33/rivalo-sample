<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A place where tournaments are played, with its own public page (/venues/{slug}). */
#[Fillable(['name', 'slug', 'city', 'address', 'map_url', 'phone', 'opening_hours', 'description', 'cover_path', 'photos', 'is_active'])]
class Venue extends Model
{
    protected $attributes = ['is_active' => true, 'is_sample_data' => false];

    protected function casts(): array
    {
        return ['photos' => 'array', 'is_active' => 'boolean', 'is_sample_data' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Venue $venue): void {
            if (blank($venue->slug)) {
                $base = Str::slug($venue->name) ?: 'venue';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->whereKeyNot($venue->id)->exists(); $i++) {
                    $slug = $base.'-'.$i;
                }
                $venue->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tournaments(): HasMany
    {
        return $this->hasMany(Tournament::class);
    }

    public function coverUrl(): ?string
    {
        $path = $this->cover_path ?: ($this->photos[0] ?? null);

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** @return list<string> */
    public function photoUrls(): array
    {
        return array_values(array_map(fn ($p) => Storage::disk('public')->url($p), array_filter((array) $this->photos)));
    }

    /** A link that opens the place in the phone's maps app. */
    public function mapLink(): ?string
    {
        if (filled($this->map_url)) {
            return $this->map_url;
        }
        $q = collect([$this->name, $this->address, $this->city])->filter()->join(', ');

        return $q !== '' ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($q) : null;
    }
}
