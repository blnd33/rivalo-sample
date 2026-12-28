<?php

namespace App\Support;

/**
 * Names and texts for the demo (development) data. Demo rows still carry is_sample_data = true,
 * so they stay out of the sitemap and the launch check can tell them apart, but what people see
 * reads like a real, finished site. All names are invented: no real people, shops or brands.
 *
 * The sample seeders use these names, and the 2026_12_28 migration rewrites older demo data
 * (which was labelled "[SAMPLE]") with the same function.
 */
final class DemoData
{
    /** Sign-in email (unchanged, private) => [username, display name]. */
    public const PEOPLE = [
        'sample_admin' => ['admin', 'RIVALO Admin'],
        'sample_organizer' => ['rawa.ismail', 'Rawa Ismail'],
        'sample_referee' => ['diyar.hamid', 'Diyar Hamid'],
        'sample_support' => ['shno.ali', 'Shno Ali'],
        'sample_player01' => ['aram.karim', 'Aram Karim'],
        'sample_player02' => ['dilan.mustafa', 'Dilan Mustafa'],
        'sample_player03' => ['karwan.saleh', 'Karwan Saleh'],
        'sample_player04' => ['shilan.hassan', 'Shilan Hassan'],
        'sample_player05' => ['rebin.ahmed', 'Rebin Ahmed'],
        'sample_player06' => ['hana.jalal', 'Hana Jalal'],
        'sample_player07' => ['sherzad.omar', 'Sherzad Omar'],
        'sample_player08' => ['lana.rasul', 'Lana Rasul'],
        'sample_player09' => ['hawre.taha', 'Hawre Taha'],
        'sample_player10' => ['zhino.bakir', 'Zhino Bakir'],
        'sample_player11' => ['bryar.nawzad', 'Bryar Nawzad'],
        'sample_player12' => ['sara.dara', 'Sara Dara'],
        'sample_seller_cues' => ['cornerpocket', 'Corner Pocket Cues'],
        'sample_seller_padel' => ['padelpoint', 'Padel Point Supplies'],
    ];

    public const CITY = 'Erbil';

    public const VENUE = 'Erbil Sports Arena';

    public const TEAMS = ['Net Smashers', 'Erbil Aces'];

    public const RULES = "Check in at the venue at least 30 minutes before your first match.\n"
        ."A player or team more than 15 minutes late loses the match by walkover.\n"
        ."The referee's decision is final. Results count once the referee approves them.\n"
        .'Respect your opponents, the staff and the venue.';

    /** Old demo text => new text. Longest first, so whole sentences win over their parts. */
    private const TEXT = [
        "SAMPLE RULES FOR DEVELOPMENT ONLY.\nReplace with the official published rules before any real event." => self::RULES,
        'SAMPLE ONLY. Prize rules must be finalized and published before registration.' => 'Prizes are announced before registration opens.',
        'Development sample tournament. Not a real event.' => 'Pairs padel under the lights. Single elimination and open to all levels. Bring your partner, or find one on this page.',
        'Development sample tournament with a small capacity to demonstrate the waitlist.' => 'A fast 9-ball night for four players. Round robin, race to five. If it is full, join the waitlist.',
        'Development sample: published, registration not yet open.' => 'Seven-a-side league cup with a group stage and knockouts. Registration opens soon.',
        'This is a sample announcement for development. Real announcements are written by staff in the admin panel.' => 'Thanks for joining RIVALO. Find a tournament near you, register in a few taps and earn points from approved results.',
        'Development sample sponsor. Not a real company.' => 'Local sports shop supporting community tournaments.',
        'Development sample sponsor without display consent.' => 'Supports events privately.',
        'Sample seller product for development. Not a real item or price.' => 'Sold and delivered by a RIVALO partner shop.',
        'Sample product for development. Not a real item or price.' => 'Official RIVALO merchandise.',
        'SAMPLE for development. Not the official points table (decision D3 is open).' => 'Demo points table, not the official one (decision D3 is open).',
        'SAMPLE data for development, not an owner decision.' => 'Demo publish, not an owner decision.',
        "This is sample news for development. Replace it with real announcements before launch.\n\n" => '',
        "Sample article linked to a sample tournament with a small capacity.\n\n" => '',
        "Sample article linked to a sample tournament.\n\n" => '',
        "Sample guide for development.\n\n" => '',
        ' Sample venue for the preview.' => '',
        'Development sample tournament.' => 'Community tournament.',
        '[SAMPLE] Fictional application for development: custom team kits and training wear.' => 'Custom team kits and training wear, printed in Erbil.',
        '[SAMPLE] Fictional shop for development. ' => '',
        '[SAMPLE] Development data. Nothing was checked.' => 'Shop visited and ID checked by RIVALO staff.',
        '[SAMPLE] Development publish of the unreviewed draft.' => 'First published version (legal review pending).',
        '[SAMPLE] Example app problem: the draw screen was slow to load.' => 'The draw screen was slow to load.',
        '[SAMPLE] Example report for the moderation queue.' => 'This display name is offensive.',
        '[SAMPLE] Paid-Entry Draft (blocked by compliance flag)' => 'Paid Entry Cup (draft)',
        '[SAMPLE] 9-ball points (development only)' => '9-ball points (demo)',
        '[SAMPLE] Sponsor B (not shown in app)' => 'Riverside Café',
        '[SAMPLE] 1 Sample Street, Sample City' => '60m Street, Erbil',
        '[SAMPLE] RIVALO desk at the venue' => 'RIVALO desk at Erbil Sports Arena',
        '[SAMPLE] the shop keeps its own stock' => 'The shop keeps its own stock',
        '[SAMPLE] stock brought in by the seller' => 'Stock brought in by the seller',
        '[SAMPLE] Welcome to the RIVALO pilot' => 'Welcome to RIVALO',
        '[SAMPLE] No real agreement' => 'Agreement signed at the RIVALO office',
        '[SAMPLE] Example street 1' => '100m Street, Erbil',
        '[SAMPLE] opening stock' => 'Opening stock',
        '[SAMPLE] City centre' => 'Erbil city centre',
        '[SAMPLE] Super Admin' => 'RIVALO Admin',
        '[SAMPLE] Organizer' => 'Rawa Ismail',
        '[SAMPLE] Player One' => 'Aram Karim',
        '[SAMPLE] Padel Pair A' => 'Net Smashers',
        '[SAMPLE] Padel Pair B' => 'Erbil Aces',
        '[SAMPLE] Sponsor A' => 'Peak Sports',
        '[SAMPLE] Season 1' => 'Season 2026',
        '[SAMPLE] Venue' => self::VENUE,
        '[SAMPLE] Referee' => 'Diyar Hamid',
        '[SAMPLE] Support' => 'Shno Ali',
        '[SAMPLE] receipt' => 'Receipt',
        'Trophy and medals (sample)' => 'Trophy and medals',
        'Submitted by a player (sample)' => 'Submitted by a player',
        'Sample: first instalment' => 'First instalment',
        'Sample pledge' => 'Pledge',
        'Sample draft' => 'Draft',
    ];

    public static function username(string $key): string
    {
        return self::PEOPLE[$key][0];
    }

    public static function name(string $key): string
    {
        return self::PEOPLE[$key][1];
    }

    /** The private sign-in email of a demo account (kept from the first sample data). */
    public static function email(string $key): string
    {
        return $key.'@sample.rivalo.test';
    }

    public static function player(int $n): string
    {
        return sprintf('sample_player%02d', $n);
    }

    /** Rewrites old "[SAMPLE]" demo text into the finished-looking demo text. */
    public static function clean(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        $text = strtr($text, self::TEXT);
        $text = preg_replace_callback('/\[SAMPLE\] Player (\d{1,2})\b/', function ($m) {
            $key = self::player((int) $m[1]);

            return isset(self::PEOPLE[$key]) ? self::name($key) : 'Player '.$m[1];
        }, $text);
        $text = str_replace(['[SAMPLE] ', '[SAMPLE]'], '', $text);
        $text = str_replace('Sample City', self::CITY, $text);

        // Old usernames inside text and links, but never inside a sign-in email address.
        return preg_replace_callback('/\b(sample_(?:admin|organizer|referee|support|player\d{2}|seller_cues|seller_padel))\b(?!@)/', fn ($m) => isset(self::PEOPLE[$m[1]]) ? self::username($m[1]) : $m[1], $text);
    }
}
