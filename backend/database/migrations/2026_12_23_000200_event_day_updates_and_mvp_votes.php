<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event-day additions: tournament announcements can also show on the tournament page and the
 * venue screen, and players vote for the player of the tournament.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->boolean('show_on_event')->default(false)->after('send_push');
            $table->index(['audience', 'audience_ref', 'show_on_event']);
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->foreignId('mvp_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('mvp_votes')->nullable();
            $table->timestamp('mvp_decided_at')->nullable();
        });

        Schema::create('mvp_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('voter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['tournament_id', 'voter_id']);
            $table->index(['tournament_id', 'candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mvp_votes');
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mvp_user_id');
            $table->dropColumn(['mvp_votes', 'mvp_decided_at']);
        });
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['audience', 'audience_ref', 'show_on_event']);
            $table->dropColumn('show_on_event');
        });
    }
};
