<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\PartnerReply;
use App\Models\PartnerRequest;
use App\Models\Tournament;
use App\Services\PartnerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Find a partner" on pair tournaments (PartnerService rules). */
class PartnerController extends Controller
{
    public function __construct(private readonly PartnerService $partners) {}

    public function store(Request $request, Tournament $tournament): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:'.PartnerService::NOTE_MAX]]);

        return $this->attempt($tournament, fn () => $this->partners->post($tournament, $request->user(), $data['note'] ?? null),
            __('Posted. Players can now offer to be your partner.'));
    }

    public function destroy(Request $request, PartnerRequest $partnerRequest): RedirectResponse
    {
        return $this->attempt($partnerRequest->tournament, fn () => $this->partners->close($partnerRequest, $request->user()),
            __('Your post was removed.'));
    }

    public function reply(Request $request, PartnerRequest $partnerRequest): RedirectResponse
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:'.PartnerService::NOTE_MAX]]);

        return $this->attempt($partnerRequest->tournament, fn () => $this->partners->reply($partnerRequest, $request->user(), $data['message'] ?? null),
            __('Sent. We’ll tell you if they pick you.'));
    }

    public function withdraw(Request $request, PartnerRequest $partnerRequest): RedirectResponse
    {
        return $this->attempt($partnerRequest->tournament, fn () => $this->partners->withdrawReply($partnerRequest, $request->user()),
            __('Your reply was withdrawn.'));
    }

    public function accept(Request $request, PartnerReply $reply): RedirectResponse
    {
        $tournament = $reply->request->tournament;
        try {
            $entry = $this->partners->accept($reply, $request->user());
        } catch (DomainRuleException $e) {
            return redirect()->to(route('tournaments.show', $tournament).'#partners')->withErrors(['partners' => $e->getMessage()]);
        }

        return redirect()->route('tournaments.show', $tournament)->with('status',
            $entry->registration_status === RegistrationStatus::Reserved
                ? __('You have a partner. You’re both registered and your place is reserved.')
                : __('You have a partner. The tournament is full, so you’re both on the waitlist.'));
    }

    public function decline(Request $request, PartnerReply $reply): RedirectResponse
    {
        return $this->attempt($reply->request->tournament, fn () => $this->partners->decline($reply, $request->user()), __('Reply declined.'));
    }

    private function attempt(Tournament $tournament, callable $fn, string $ok): RedirectResponse
    {
        $to = route('tournaments.show', $tournament).'#partners';
        try {
            $fn();
        } catch (DomainRuleException $e) {
            return redirect()->to($to)->withErrors(['partners' => $e->getMessage()])->withInput();
        }

        return redirect()->to($to)->with('status', $ok);
    }
}
