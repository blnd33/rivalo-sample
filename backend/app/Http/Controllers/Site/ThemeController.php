<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/** Light, dark or system appearance for the website. Saved on this device only. */
class ThemeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(Theme::OPTIONS)]]);

        Cookie::queue(Theme::COOKIE, $data['theme'], 60 * 24 * 365);

        // Back to the same page (same site only).
        $back = url()->previous();
        $sameSite = str_starts_with($back, url('/'));

        return redirect()->to($sameSite ? $back : route('home'));
    }
}
