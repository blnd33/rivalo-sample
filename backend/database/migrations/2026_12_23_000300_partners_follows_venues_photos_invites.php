<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Player features: find a partner, follow players and teams, venue pages, tournament photo
 * galleries and invite links.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('city', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('opening_hours')->nullable();
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->json('photos')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sample_data')->default(false);
            $table->timestamps();
            $table->index(['is_active', 'city']);
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->foreignId('venue_id')->nullable()->after('venue_address')->constrained('venues')->nullOnDelete();
        });

        Schema::create('tournament_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('caption', 160)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->foreignId('uploaded_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tournament_id', 'sort']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->string('followable_type', 10); // user | team
            $table->unsignedBigInteger('followable_id');
            $table->timestamp('created_at')->nullable();
            $table->unique(['follower_id', 'followable_type', 'followable_id']);
            $table->index(['followable_type', 'followable_id']);
        });

        Schema::create('partner_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tournament_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('note', 200)->nullable();
            $table->string('status', 16)->default('open'); // open | matched | closed
            $table->foreignId('partner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tournament_entry_id')->nullable()->constrained('tournament_entries')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['tournament_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('partner_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message', 200)->nullable();
            $table->string('status', 16)->default('pending'); // pending | accepted | declined | withdrawn
            $table->timestamps();
            $table->unique(['partner_request_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('invite_code', 16)->nullable()->unique();
            $table->foreignId('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invited_by_id');
            $table->dropUnique(['invite_code']);
            $table->dropColumn('invite_code');
        });
        Schema::dropIfExists('partner_replies');
        Schema::dropIfExists('partner_requests');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('tournament_photos');
        Schema::table('tournaments', fn (Blueprint $table) => $table->dropConstrainedForeignId('venue_id'));
        Schema::dropIfExists('venues');
    }
};
