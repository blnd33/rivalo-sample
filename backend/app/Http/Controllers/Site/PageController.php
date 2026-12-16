<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** Small static website pages. */
class PageController extends Controller
{
    /** Shown by the service worker when there is no connection. Cached on the device. */
    public function offline(): View
    {
        return view('site.offline');
    }
}
