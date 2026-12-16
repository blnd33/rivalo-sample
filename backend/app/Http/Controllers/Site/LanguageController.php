<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetWebLocale;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/** Website language switch. Saved to the signed-in player's account (shared with the app). */
class LanguageController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(Locales::APP)]]);

        Cookie::queue(SetWebLocale::COOKIE, $data['locale'], 60 * 24 * 365);
        $request->user()?->forceFill(['locale' => $data['locale']])->save();

        // Back to the same page, without a ?lang= that would override the new choice.
        $back = url()->previous();
        $path = parse_url($back, PHP_URL_PATH) ?: '/';
        $sameSite = str_starts_with($back, url('/'));

        return redirect()->to($sameSite ? url($path) : route('home'));
    }
}
