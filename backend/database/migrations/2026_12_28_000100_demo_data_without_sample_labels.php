<?php

use App\Support\DemoData;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Rewrites older demo data, which was labelled "[SAMPLE] …", with the finished-looking demo names
 * in App\Support\DemoData: player names, usernames, tournaments, teams, shops, texts and web
 * addresses. Only touches text that still carries the old labels, so real data is left alone.
 * Sign-in emails and stored file paths never change. Demo rows keep is_sample_data = true.
 * On a new database (or in tests) there is nothing to rewrite.
 */
return new class extends Migration
{
    private const SKIP_TABLES = [
        'migrations', 'audit_logs', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
        'failed_jobs', 'password_reset_tokens', 'personal_access_tokens',
    ];

    private const SKIP_COLUMNS = [
        'email', 'contact_email', 'password', 'remember_token', 'slug', 'name_normalized',
        'path', 'photos', 'app_authentication_secret', 'app_authentication_recovery_codes',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $tables = collect(Schema::getTables())->pluck('name')
            ->reject(fn ($t) => in_array($t, self::SKIP_TABLES, true) || str_starts_with($t, 'telescope'));

        DB::transaction(function () use ($tables) {
            foreach ($tables as $table) {
                $columns = collect(Schema::getColumns($table));
                if (! $columns->contains('name', 'id')) {
                    continue;
                }
                $text = $columns
                    ->filter(fn ($c) => preg_match('/char|text|json|clob/i', $c['type_name'] ?? $c['type']))
                    ->pluck('name')
                    ->reject(fn ($c) => in_array($c, self::SKIP_COLUMNS, true) || str_ends_with($c, '_path') || str_ends_with($c, '_token'))
                    ->values();

                if ($text->isNotEmpty()) {
                    $this->rewriteText($table, $text->all());
                }
                if ($columns->contains('name', 'slug')) {
                    $this->rewriteSlugs($table, $columns->pluck('name')->all());
                }
            }
        });
    }

    public function down(): void
    {
        // Text only; nothing to undo.
    }

    /** @param  list<string>  $columns */
    private function rewriteText(string $table, array $columns): void
    {
        DB::table($table)
            ->where(function ($q) use ($columns) {
                foreach ($columns as $c) {
                    $q->orWhere($c, 'like', '%SAMPLE%')->orWhere($c, 'like', '%ample%');
                }
            })
            ->orderBy('id')
            ->select(array_merge(['id'], $columns))
            ->chunk(200, function ($rows) use ($table, $columns) {
                foreach ($rows as $row) {
                    $changes = [];
                    foreach ($columns as $c) {
                        $old = $row->{$c};
                        if (! is_string($old)) {
                            continue;
                        }
                        $new = DemoData::clean($old);
                        if ($new !== $old && ! ($c === 'username' && $this->taken($table, $c, $new, $row->id))) {
                            $changes[$c] = $new;
                        }
                    }
                    if ($table === 'teams' && isset($changes['name'])) {
                        $changes['name_normalized'] = mb_strtolower($changes['name']);
                    }
                    if ($changes) {
                        DB::table($table)->where('id', $row->id)->update($changes);
                    }
                }
            });
    }

    /** @param  list<string>  $columns */
    private function rewriteSlugs(string $table, array $columns): void
    {
        $label = in_array('name', $columns, true) ? 'name' : (in_array('title', $columns, true) ? 'title' : null);

        foreach (DB::table($table)->where('slug', 'like', 'sample-%')->orderBy('id')->get(array_filter(['id', 'slug', $label])) as $row) {
            $base = $label ? Str::slug((string) $row->{$label}) : '';
            if ($base === '' || $base === 'sample') {
                $base = Str::after($row->slug, 'sample-');
            }
            $slug = $base;
            for ($n = 2; $this->taken($table, 'slug', $slug, $row->id); $n++) {
                $slug = $base.'-'.$n;
            }
            DB::table($table)->where('id', $row->id)->update(['slug' => $slug]);

            // Inbox and announcement links point at the old address.
            foreach (['user_notifications', 'announcements'] as $links) {
                if (Schema::hasColumn($links, 'link_ref')) {
                    DB::table($links)->where('link_ref', $row->slug)->update(['link_ref' => $slug]);
                }
            }
        }
    }

    private function taken(string $table, string $column, string $value, int $exceptId): bool
    {
        return DB::table($table)->where($column, $value)->where('id', '!=', $exceptId)->exists();
    }
};
