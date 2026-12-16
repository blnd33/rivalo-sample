<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Website home page. */
class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('site.home');
    }
}
