<?php

namespace App\Support;

use App\Models\UserNotification;

/**
 * Where an inbox message leads on the website: the same targets the app opens
 * (notifications_screen.dart), mapped to website pages. Null when there is no page to open;
 * the message is then read in the inbox itself.
 */
final class InboxLink
{
    public static function url(UserNotification $n): ?string
    {
        $ref = $n->link_ref;

        return match (true) {
            $n->link_kind === 'tournament' && $ref !== null => route('tournaments.show', $ref),
            $n->link_kind === 'match' && ctype_digit((string) $ref) => route('matches.show', (int) $ref),
            $n->link_kind === 'team' && $ref !== null => route('teams.show', $ref),
            $n->link_kind === 'player' && $ref !== null => route('profile.show', $ref),
            $n->link_kind === 'news' && $ref !== null => route('news.show', $ref),
            $n->link_kind === 'invitations' => route('me.teams'),
            $n->link_kind === 'order' && $ref !== null => route('orders.show', $ref),
            $n->link_kind === 'product' && $ref !== null => route('store.product', $ref),
            $n->link_kind === 'page' && $ref !== null => route('legal.show', $ref),
            $n->link_kind === 'seller' && str_starts_with($n->type, 'seller_application') => route('sell'),
            $n->link_kind === 'seller' => url('/seller'),
            default => null,
        };
    }
}
