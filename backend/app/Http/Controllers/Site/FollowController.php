<?php

namespace App\Http\Controllers\Site;

use App\Enums\UserStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use App\Services\FollowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Follow and unfollow players and teams; the "Following" page. */
class FollowController extends Controller
{
    public function __construct(private readonly FollowService $follows) {}

    public function store(Request $request, string $type, string $key): RedirectResponse
    {
        $target = $this->target($type, $key);
        try {
            $this->follows->follow($request->user(), $target);
        } catch (DomainRuleException $e) {
            return back()->withErrors(['follow' => $e->getMessage()]);
        }

        return back()->with('status', $target instanceof Team
            ? __('You follow :name. We’ll tell you when they play and win.', ['name' => $target->name])
            : __('You follow :name. We’ll tell you when they play and win.', ['name' => $target->publicName()]));
    }

    public function destroy(Request $request, string $type, string $key): RedirectResponse
    {
        $this->follows->unfollow($request->user(), $this->target($type, $key));

        return back()->with('status', __('Unfollowed.'));
    }

    public function index(Request $request): View
    {
        return view('site.me.following', $this->follows->following($request->user()));
    }

    private function target(string $type, string $key): User|Team
    {
        return match ($type) {
            'player' => User::where('username', mb_strtolower($key))->where('status', UserStatus::Active->value)->firstOrFail(),
            'team' => Team::where('slug', $key)->firstOrFail(),
            default => abort(404),
        };
    }
}
