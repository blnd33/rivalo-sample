<?php

namespace Tests\Feature\Admin;

use App\Enums\RoleName;
use App\Filament\Resources\Teams\Pages\ViewTeam;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\SampleImagesSeeder;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PhotosTest extends TestCase
{
    private function admin(): User
    {
        $admin = $this->staff(RoleName::SuperAdmin);
        $admin->saveAppAuthenticationSecret(app(AppAuthentication::class)->generateSecret());

        return $admin;
    }

    /** A folder laid out like database/seeders/sample-images, holding the given files. */
    private function sampleFolder(array $files): string
    {
        $dir = sys_get_temp_dir().'/rivalo-sample-images-'.uniqid();
        foreach ($files as $file) {
            File::ensureDirectoryExists(dirname("$dir/$file"));
            File::put("$dir/$file", 'jpeg-bytes');
        }

        return $dir;
    }

    public function test_the_sample_photos_seeder_fills_empty_photos_and_keeps_existing_ones(): void
    {
        Storage::fake('public');
        $tournament = $this->tournament();
        $tournament->forceFill(['slug' => 'sample-padel-doubles-open', 'is_sample_data' => true])->save();
        $kept = $this->tournament();
        $kept->forceFill(['slug' => 'sample-9-ball-night', 'is_sample_data' => true, 'cover_path' => 'tournament-covers/admin-choice.jpg'])->save();
        $player = $this->player(['username' => 'sample_player01']);
        $player->forceFill(['is_sample_data' => true])->save();
        $real = $this->tournament();
        $real->forceFill(['slug' => 'real-cup'])->save();
        $product = Product::create([
            'slug' => 'rivalo-cap', 'name_translations' => ['en' => 'Cap'], 'category' => 'accessories',
            'price_minor' => 1000, 'currency' => 'IQD', 'status' => 'active',
        ]);
        $product->forceFill(['is_sample_data' => true])->save();

        $seeder = new SampleImagesSeeder;
        $seeder->source = $this->sampleFolder([
            'tournaments/sample-padel-doubles-open.jpg', 'tournaments/sample-9-ball-night.jpg',
            'tournaments/real-cup.jpg', 'players/sample_player01.jpg', 'products/rivalo-cap.jpg',
        ]);
        $seeder->run();
        $seeder->run(); // running again changes nothing

        $this->assertSame('tournament-covers/sample-sample-padel-doubles-open.jpg', $tournament->fresh()->cover_path);
        Storage::disk('public')->assertExists('tournament-covers/sample-sample-padel-doubles-open.jpg');
        $this->assertSame('tournament-covers/admin-choice.jpg', $kept->fresh()->cover_path);
        $this->assertNull($real->fresh()->cover_path);
        $this->assertSame('avatars/sample-sample_player01.jpg', $player->fresh()->avatar_path);
        $this->assertSame(['products/sample-rivalo-cap.jpg'], $product->images()->pluck('path')->all());
    }

    public function test_the_seeder_skips_quietly_without_a_pictures_folder(): void
    {
        $seeder = new SampleImagesSeeder;
        $seeder->source = sys_get_temp_dir().'/does-not-exist-'.uniqid();
        $seeder->run();

        $this->assertTrue(true);
    }

    public function test_staff_can_remove_a_player_photo_with_an_audited_reason(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/me.jpg', 'x');
        $player = $this->player();
        $player->forceFill(['avatar_path' => 'avatars/me.jpg'])->save();
        $this->actingAs($this->admin());

        Livewire::test(EditUser::class, ['record' => $player->getRouteKey()])
            ->callAction('removePhoto', ['reason' => 'Inappropriate picture'])
            ->assertHasNoActionErrors();

        $this->assertNull($player->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('avatars/me.jpg');
        $this->assertTrue(AuditLog::where('action', 'user.avatar_removed')->where('reason', 'Inappropriate picture')->exists());
    }

    public function test_photo_change_is_offered_for_sample_players_only(): void
    {
        $this->actingAs($this->admin());
        $sample = $this->player();
        $sample->forceFill(['is_sample_data' => true])->save();

        Livewire::test(EditUser::class, ['record' => $sample->getRouteKey()])->assertActionVisible('changePhoto');
        Livewire::test(EditUser::class, ['record' => $this->player()->getRouteKey()])->assertActionHidden('changePhoto');
    }

    public function test_staff_can_remove_a_team_logo(): void
    {
        Storage::fake('public');
        $team = $this->teamWithMembers('padel', 1);
        $team->forceFill(['logo_path' => 'team-logos/t.jpg'])->save();
        $this->actingAs($this->admin());

        Livewire::test(ViewTeam::class, ['record' => $team->getRouteKey()])
            ->callAction('removeLogo', ['reason' => 'Uses another club logo'])
            ->assertHasNoActionErrors();

        $this->assertNull($team->fresh()->logo_path);
        $this->assertTrue(AuditLog::where('action', 'team.logo_removed')->exists());
    }
}
