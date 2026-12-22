<?php

namespace App\Http\Controllers\Site;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\TournamentMatch;
use App\Services\EvidenceService;
use App\Services\ResultService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Players send their match result (with optional scoreboard photos) or dispute an approved one,
 * from the website. Same rules as the app (ResultService); a referee approves every result.
 */
class MatchResultController extends Controller
{
    public function __construct(private readonly ResultService $results) {}

    public function submit(Request $request, TournamentMatch $match): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(['normal', 'walkover', 'forfeit', 'no_show'])],
            'slot1' => ['nullable', 'integer', 'min:0', 'max:999'],
            'slot2' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sets' => ['nullable', 'array', 'max:5'],
            'sets.*' => ['array', 'size:2'],
            'sets.*.*' => ['nullable', 'integer', 'min:0', 'max:999'],
            'winner_slot' => ['nullable', Rule::in(['1', '2', 1, 2])],
            'note' => ['nullable', 'string', 'max:500'],
            ...EvidenceService::rules(),
        ]);
        // Set rows the player left empty are ignored; "Score by sets" is used when any set is filled.
        $sets = array_values(array_filter($data['sets'] ?? [], fn ($s) => isset($s[0], $s[1]) && $s[0] !== null && $s[1] !== null));
        $data['sets'] = $data['outcome'] === 'normal' && $sets ? $sets : null;
        $data['winner_slot'] = ($data['winner_slot'] ?? null) !== null ? (int) $data['winner_slot'] : null;
        unset($data['photos'], $data['approve']); // players never approve their own result

        try {
            $this->results->submit($match, $request->user(), $data, $request->file('photos', []));
        } catch (DomainRuleException $e) {
            return $this->refused($match, 'result', $e);
        }

        return redirect()->route('matches.show', $match)->with('status', __('Result sent. A referee will check it.'));
    }

    public function dispute(Request $request, TournamentMatch $match): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000'], ...EvidenceService::rules()]);
        $result = $match->approvedResult;
        if (! $result) {
            return $this->refused($match, 'dispute', DomainRuleException::make('not_approved', 'Only an approved result can be disputed.', 409));
        }

        try {
            $this->results->dispute($result, $request->user(), trim($data['reason']), $request->file('photos', []));
        } catch (DomainRuleException $e) {
            return $this->refused($match, 'dispute', $e);
        }

        return redirect()->route('matches.show', $match)->with('status', __('Dispute sent. A referee will review it.'));
    }

    private function refused(TournamentMatch $match, string $form, DomainRuleException $e): RedirectResponse
    {
        return redirect()->to(route('matches.show', $match).'#'.$form)->withInput(request()->except('photos'))->withErrors([$form => $e->getMessage()]);
    }
}
