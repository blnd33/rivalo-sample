<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use App\Support\InboxLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The signed-in player's inbox on the website. Players only ever see their own messages. */
class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('site.me.inbox', [
            'messages' => UserNotification::where('user_id', $user->id)->latest('id')->paginate(30),
            'unread' => UserNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
        ]);
    }

    /** Marks the message read and opens what it is about (or its place in the inbox). */
    public function open(Request $request, int $id): RedirectResponse
    {
        $n = UserNotification::where('user_id', $request->user()->id)->findOrFail($id);
        if ($n->read_at === null) {
            $n->forceFill(['read_at' => now()])->save();
        }

        return redirect()->to(InboxLink::url($n) ?? route('inbox', ['page' => $request->integer('page') ?: null]).'#n-'.$n->id);
    }

    public function readAll(Request $request): RedirectResponse
    {
        UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return redirect()->route('inbox')->with('status', __('All messages marked as read.'));
    }
}
