<?php

namespace App\Http\Controllers\Site;

use App\Enums\CaptainTransferStatus;
use App\Enums\InvitationStatus;
use App\Enums\TeamRole;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\CaptainTransfer;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Services\TeamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Managing a team on the website: the captain renames it, changes the logo, invites and removes
 * players, changes roles, hands over captaincy and disbands it; a member leaves. Every action is
 * authorized by TeamPolicy and carried out by TeamService, exactly as in the app.
 */
class TeamManageController extends Controller
{
    public function __construct(private readonly TeamService $teams) {}

    public function show(Request $request, Team $team): View
    {
        $this->authorize('manage', $team);

        $team->load(['sport', 'activeMemberships.user'])->loadCount('activeMemberships');

        return view('site.teams.manage', [
            'team' => $team,
            'members' => $team->activeMemberships->sortBy(fn ($m) => [$m->role === TeamRole::Captain ? 0 : ($m->role === TeamRole::Member ? 1 : 2), $m->joined_at])->values(),
            'invitations' => $team->invitations()
                ->where('status', InvitationStatus::Pending->value)
                ->where('expires_at', '>', now())
                ->with('invitedUser')
                ->latest()
                ->get(),
            'transfer' => $team->captainTransfers()
                ->where('status', CaptainTransferStatus::Pending->value)
                ->with('toUser')
                ->first(),
        ]);
    }

    public function rename(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $data = $request->validate(['name' => ['required', 'string', 'min:2', 'max:60']]);

        return $this->attempt($team, fn () => $this->teams->rename($team, $request->user(), trim($data['name'])), __('Team name saved.'), 'name');
    }

    public function logo(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $request->validate([
            'logo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000'],
        ]);

        return $this->attempt($team, fn () => $this->teams->updateLogo($team, $request->user(), $request->file('logo')), __('Logo updated.'), 'logo');
    }

    public function invite(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:31'],
            'role' => ['required', Rule::in([TeamRole::Member->value, TeamRole::Substitute->value])],
        ]);

        $invitee = User::where('username', mb_strtolower(ltrim(trim($data['username']), '@')))->first();
        if (! $invitee) {
            return redirect()->to(route('teams.manage', $team).'#invite')->withInput()->withErrors(['username' => __('No player found with this username.')]);
        }

        return $this->attempt($team, fn () => $this->teams->invite($team, $request->user(), $invitee, TeamRole::from($data['role'])),
            __('Invitation sent to @:username.', ['username' => $invitee->username]), 'username');
    }

    public function revoke(Request $request, Team $team, TeamInvitation $invitation): RedirectResponse
    {
        $this->authorize('manage', $team);
        abort_unless($invitation->team_id === $team->id, 404);

        return $this->attempt($team, fn () => $this->teams->revokeInvitation($invitation, $request->user()), __('Invitation cancelled.'));
    }

    public function changeRole(Request $request, Team $team, User $member): RedirectResponse
    {
        $this->authorize('manage', $team);
        $data = $request->validate(['role' => ['required', Rule::in([TeamRole::Member->value, TeamRole::Substitute->value])]]);

        return $this->attempt($team, fn () => $this->teams->changeMemberRole($team, $request->user(), $member, TeamRole::from($data['role'])), __('Role changed.'));
    }

    public function remove(Request $request, Team $team, User $member): RedirectResponse
    {
        $this->authorize('manage', $team);

        return $this->attempt($team, fn () => $this->teams->removeMember($team, $request->user(), $member), __('Player removed from the team.'));
    }

    public function transfer(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $data = $request->validate(['member_id' => ['required', 'integer']]);
        $nominee = User::findOrFail($data['member_id']);

        return $this->attempt($team, fn () => $this->teams->requestCaptainTransfer($team, $request->user(), $nominee),
            __('Captaincy offered to @:username. They need to accept it.', ['username' => $nominee->username]));
    }

    public function cancelTransfer(Request $request, Team $team, CaptainTransfer $transfer): RedirectResponse
    {
        $this->authorize('manage', $team);
        abort_unless($transfer->team_id === $team->id && $transfer->from_user_id === $request->user()->id, 404);

        return $this->attempt($team, fn () => $this->teams->cancelCaptainTransfer($transfer, $request->user()), __('Captaincy offer cancelled.'));
    }

    public function disband(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);

        try {
            $this->teams->disband($team, $request->user());
        } catch (DomainRuleException $e) {
            return redirect()->route('teams.manage', $team)->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('me.teams')->with('status', __(':team was disbanded.', ['team' => $team->name]));
    }

    /** Any active member may leave, except the captain (TeamService refuses with a reason). */
    public function leave(Request $request, Team $team): RedirectResponse
    {
        try {
            $this->teams->leave($team, $request->user());
        } catch (DomainRuleException $e) {
            return redirect()->route('teams.show', $team)->withErrors(['team' => $e->getMessage()]);
        }

        return redirect()->route('me.teams')->with('status', __('You left :team.', ['team' => $team->name]));
    }

    private function attempt(Team $team, callable $action, string $done, string $field = 'team'): RedirectResponse
    {
        try {
            $action();
        } catch (DomainRuleException $e) {
            return redirect()->route('teams.manage', $team)->withInput()->withErrors([$field => $e->getMessage()]);
        }

        return redirect()->route('teams.manage', $team->fresh())->with('status', $done);
    }
}
