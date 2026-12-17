<?php

namespace App\Http\Controllers\Site;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicProfileResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A player's public profile (/u/{username}) through PublicProfileResource, which applies the
 * player's privacy settings. Suspended, banned and deleted accounts answer 404, as in the app.
 */
class ProfileController extends Controller
{
    public function show(Request $request, string $username): View
    {
        $user = User::where('username', mb_strtolower($username))
            ->whereIn('status', [UserStatus::Active->value, UserStatus::PendingDeletion->value])
            ->firstOrFail();

        return view('site.profile', [
            'p' => PublicProfileResource::make($user)->toResponse($request)->getData(true)['data'],
        ]);
    }
}
