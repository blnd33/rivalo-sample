<?php

namespace App\Http\Controllers\Site;

use App\Enums\CaptainTransferStatus;
use App\Enums\InvitationStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\CaptainTransfer;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "My teams" on the website: the player's teams, invitations and captain nominations addressed to
 * them, and creating a team. Same rules as the app (TeamService, TeamPolicy).
 */
class MyTeamsController extends Controller
{
    public function __construct(private readonly TeamService $teams) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('site.me.teams', [
            'user' => $user,
            'teams' => Team::query()
                ->whereHas('activeMemberships', fn ($q) => $q->where('user_id', $user->id))
                ->where('status', 'active')
                ->with(['sport'])
                ->withCount('activeMemberships')
                ->orderBy('name')
                ->get(),
            'invitations' => $user->teamInvitations()
                ->where('status', InvitationStatus::Pending->value)
                ->where('expires_at', '>', now())
                ->with(['team.sport', 'invitedBy'])
                ->latest()
                ->get(),
            'transfers' => CaptainTransfer::query()
                ->where('to_user_id', $user->id)
                ->where('status', CaptainTransferStatus::Pending->value)
                ->with(['team', 'fromUser'])
                ->get(),
            'sports' => Sport::query()->active()->orderBy('sort_order')->get()->filter->supportsTeams()->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Team::class);
        $data = $request->validate([
            'sport_id' => ['required', 'integer', Rule::exists('sports', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'min:2', 'max:60'],
        ]);

        try {
            $team = $this->teams->create($request->user(), Sport::findOrFail($data['sport_id']), trim($data['name']));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()]);
        }

        return redirect()->route('teams.manage', $team)->with('status', __('Team created. Invite your players.'));
    }

    public function accept(Request $request, TeamInvitation $invitation): RedirectResponse
    {
        try {
            $this->teams->acceptInvitation($invitation, $request->user());
        } catch (DomainRuleException $e) {
            return $this->refused($e);
        }

        return redirect()->route('teams.show', $invitation->team)->with('status', __('You joined :team.', ['team' => $invitation->team->name]));
    }

    public function decline(Request $request, TeamInvitation $invitation): RedirectResponse
    {
        try {
            $this->teams->declineInvitation($invitation, $request->user());
        } catch (DomainRuleException $e) {
            return $this->refused($e);
        }

        return redirect()->route('me.teams')->with('status', __('Invitation declined.'));
    }

    public function respondTransfer(Request $request, CaptainTransfer $transfer): RedirectResponse
    {
        $accept = $request->boolean('accept');

        try {
            $this->teams->respondToCaptainTransfer($transfer, $request->user(), $accept);
        } catch (DomainRuleException $e) {
            return $this->refused($e);
        }

        return $accept
            ? redirect()->route('teams.manage', $transfer->team)->with('status', __('You are now the captain of :team.', ['team' => $transfer->team->name]))
            : redirect()->route('me.teams')->with('status', __('Captaincy declined.'));
    }

    private function refused(DomainRuleException $e): RedirectResponse
    {
        return redirect()->route('me.teams')->withErrors(['teams' => $e->getMessage()]);
    }
}
