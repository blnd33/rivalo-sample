<?php

namespace App\Http\Controllers\Site;

use App\Enums\RegistrationStatus;
use App\Enums\TournamentStatus;
use App\Http\Controllers\Controller;
use App\Models\TournamentEntry;
use App\Support\CheckInCode;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My tournaments": the player's registrations, and the check-in ticket (QR code) that staff
 * scan at the venue. Same rules as the app's check-in code (Api\V1\TournamentController).
 */
class MyTournamentsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $entries = TournamentEntry::query()
            ->where(fn ($q) => $q->where('registered_by_id', $user->id)
                ->orWhereHas('activeMembers', fn ($m) => $m->where('user_id', $user->id)))
            ->with(['tournament.sport', 'tournament.discipline', 'team', 'activeMembers'])
            ->latest()
            ->limit(50)
            ->get();

        [$upcoming, $past] = $entries->partition(fn (TournamentEntry $e) => in_array($e->registration_status->value, RegistrationStatus::activeValues(), true)
            && ! $this->finished($e));

        return view('site.me.tournaments', [
            'upcoming' => $upcoming->sortBy(fn ($e) => $e->tournament->starts_at)->values(),
            'past' => $past->values(),
            'userId' => $user->id,
        ]);
    }

    public function ticket(Request $request, TournamentEntry $entry): View
    {
        $entry->load(['tournament.sport', 'team', 'activeMembers']);
        $member = $entry->activeMembers->firstWhere('user_id', $request->user()->id);
        abort_unless($member !== null, 404);

        $usable = $entry->registration_status === RegistrationStatus::Reserved && ! $this->finished($entry);
        $code = $usable ? CheckInCode::for($member) : null;

        return view('site.me.ticket', [
            'entry' => $entry,
            'member' => $member,
            'tournament' => $entry->tournament,
            'code' => $code,
            'qr' => $code ? $this->qr(CheckInCode::url($code)) : null,
        ]);
    }

    private function finished(TournamentEntry $entry): bool
    {
        return in_array($entry->tournament->status, [TournamentStatus::Completed, TournamentStatus::Cancelled], true);
    }

    /** Inline SVG, drawn on the server so the ticket works without scripts. */
    private function qr(string $payload): ?string
    {
        if (! class_exists(QRCode::class)) {
            return null; // The code is still shown as text for staff to type in.
        }

        return (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'svgAddXmlHeader' => false,
            'connectPaths' => true,
            'drawLightModules' => false,
        ])))->render($payload);
    }
}
