<?php

namespace App\Support;

use App\Filament\Seller\Resources\Statement\StatementResource;
use App\Models\Order;
use App\Models\Seller;
use App\Models\SellerLedgerEntry;
use App\Models\Tournament;
use App\Models\TournamentEntry;
use App\Models\TournamentMatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel exports for staff and shops. Each one checks permission, is audited, and contains only
 * what the person already sees on the matching admin or Seller Hub page.
 */
final class Exports
{
    /** Everyone registered in a tournament, with their status (organizers and store of record). */
    public static function registrations(Tournament $t, User $staff): StreamedResponse
    {
        abort_unless($staff->can('manageRegistrations', $t) || $staff->can('recordCheckIn', $t), 403);
        Audit::record('export.registrations', $t, actorId: $staff->id);
        $entries = TournamentEntry::where('tournament_id', $t->id)
            ->with(['team:id,name', 'members' => fn ($q) => $q->where('is_active', true)->orderBy('id')])
            ->orderByRaw('CASE WHEN waitlist_position IS NULL THEN 0 ELSE 1 END')->orderBy('waitlist_position')->orderBy('id')->get();
        $tz = $t->timezone ?: config('app.timezone');

        return Xlsx::download(Xlsx::filename($t->name, 'registrations'), [
            'Entrant', 'Team', 'Players (username)', 'Player names', 'Registration', 'Waitlist position',
            'Payment', 'Check-in', 'Checked in at', 'Eligibility', 'Registered at', 'Seed',
        ], $entries->map(fn (TournamentEntry $e) => [
            $e->display_name,
            $e->team?->name,
            $e->members->map(fn ($m) => '@'.$m->username_snapshot)->join(', '),
            $e->members->map(fn ($m) => $m->display_name_snapshot ?: $m->username_snapshot)->join(', '),
            $e->registration_status->label(),
            $e->waitlist_position,
            $e->payment_status?->label(),
            $e->check_in_status->label(),
            $e->checked_in_at?->timezone($tz)->format('Y-m-d H:i'),
            $e->eligibility_status->label(),
            $e->created_at?->timezone($tz)->format('Y-m-d H:i'),
            $e->seed,
        ]));
    }

    /** Every match with its approved score (approved results only; nothing pending). */
    public static function results(Tournament $t, User $staff): StreamedResponse
    {
        abort_unless($staff->can('update', $t) || $staff->can('manageFixtures', $t) || $staff->can('reviewResults', $t), 403);
        Audit::record('export.results', $t, actorId: $staff->id);
        $tz = $t->timezone ?: config('app.timezone');
        $matches = TournamentMatch::where('tournament_id', $t->id)
            ->with(['stage:id,name,sequence', 'group:id,name', 'participants.entry:id,display_name', 'approvedResult'])
            ->get()
            ->sortBy(fn ($m) => [$m->stage?->sequence ?? 0, $m->stage_id, $m->round, $m->position])->values();

        return Xlsx::download(Xlsx::filename($t->name, 'results'), [
            'Stage', 'Group', 'Round', 'Match', 'Court', 'Scheduled', 'Side 1', 'Side 2', 'Status',
            'Score 1', 'Score 2', 'Sets', 'How it ended', 'Winner', 'Approved at',
        ], $matches->map(function (TournamentMatch $m) use ($tz) {
            $side = fn (int $slot) => $m->participants->firstWhere('slot', $slot)?->entry?->display_name;
            $r = $m->approvedResult;
            $s = $r?->scores ?? [];

            return [
                $m->stage?->name, $m->group?->name, $m->round, $m->displayLabel(), $m->location,
                $m->scheduled_at?->timezone($tz)->format('Y-m-d H:i'),
                $side(1), $side(2), $m->status->label(),
                $s['slot1'] ?? null, $s['slot2'] ?? null,
                ! empty($s['sets']) ? collect($s['sets'])->map(fn ($x) => $x[0].'-'.$x[1])->join(', ') : null,
                $r?->outcome->label(),
                $m->is_draw ? 'Draw' : ($m->winner_entry_id ? $m->participants->firstWhere('tournament_entry_id', $m->winner_entry_id)?->entry?->display_name : null),
                $r?->reviewed_at?->timezone($tz)->format('Y-m-d H:i'),
            ];
        }));
    }

    /**
     * Orders: all of them for store staff (admin), or one shop's own orders (Seller Hub). Delivery
     * details only where that viewer already sees them.
     */
    public static function orders(Builder $query, User $viewer, ?Seller $shop = null): StreamedResponse
    {
        abort_unless($shop ? SellerContext::current()?->is($shop) : $viewer->can('store.manage'), 403);
        Audit::record('export.orders', $shop ?? $viewer, new: ['scope' => $shop ? 'shop' : 'all'], actorId: $viewer->id);
        $orders = $query->with(['items', 'seller:id,name', 'user:id,username'])->orderByDesc('placed_at')->limit(10000)->get();
        $money = fn (int $minor, string $cur) => Money::format($minor, $cur);
        $headings = [
            __('Order'), __('Placed'), __('Status'), __('Payment'), __('Handover'), __('Shop'), __('Customer'), __('Phone'),
            __('Items'), __('Item count'), __('Subtotal'), __('Delivery fee'), __('Total'), __('Currency'), __('Total (minor units)'), __('Completed'),
        ];

        return Xlsx::download(Xlsx::filename($shop?->name ?? 'store', 'orders'), $headings, $orders->map(fn (Order $o) => [
            $o->number,
            $o->placed_at?->format('Y-m-d H:i'),
            $o->status->label(),
            $o->payment_status->label(),
            $o->fulfillment->label(),
            $o->seller?->name ?? 'RIVALO',
            $o->recipient_name ?: ($shop ? null : '@'.$o->user?->username),
            $o->recipient_phone,
            $o->items->map(fn ($i) => $i->quantity.' × '.$i->product_name.($i->option_label ? ' ('.$i->option_label.')' : ''))->join('; '),
            (int) $o->items->sum('quantity'),
            $money($o->subtotal_minor, $o->currency),
            $money($o->delivery_fee_minor, $o->currency),
            $money($o->total_minor, $o->currency),
            $o->currency,
            $o->total_minor,
            $o->completed_at?->format('Y-m-d H:i'),
        ]));
    }

    /** A shop's statement with a running balance (shop owner in the Seller Hub). */
    public static function statement(Seller $seller, User $viewer): StreamedResponse
    {
        abort_unless((SellerContext::current()?->is($seller) && SellerContext::isOwner()) || $viewer->can('finance.manage'), 403);
        Audit::record('seller.statement_exported', $seller, new: ['format' => 'xlsx'], actorId: $viewer->id);
        $entries = SellerLedgerEntry::where('seller_id', $seller->id)->with(['order:id,number', 'orderItem:id,product_name'])->orderBy('occurred_at')->orderBy('id')->get();
        $running = [];

        return Xlsx::download(Xlsx::filename($seller->name, 'statement'), [
            __('Date'), __('Type'), __('Details'), __('Currency'), __('Item value'), __('Commission'), __('Effect on balance'), __('Balance'),
        ], $entries->map(function (SellerLedgerEntry $e) use (&$running) {
            $running[$e->currency] = ($running[$e->currency] ?? 0) + $e->amount_minor;
            $f = fn (?int $v) => $v === null ? null : Money::format($v, $e->currency);

            return [
                $e->occurred_at?->toDateString(), $e->type->label(), StatementResource::details($e), $e->currency,
                $f($e->gross_minor), $f($e->commission_minor), $f($e->amount_minor), $f($running[$e->currency]),
            ];
        }));
    }
}
