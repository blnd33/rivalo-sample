<?php

namespace App\Http\Controllers\Site;

use App\Enums\ProductCategory;
use App\Enums\SellerApplicationStatus;
use App\Enums\SellerStatus;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Seller;
use App\Models\SellerApplication;
use App\Services\SellerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Sell on RIVALO" (Milestone 9, D22/D23): what a shop gets and pays, and the application form.
 * Public while the store and the marketplace are open; applying needs a signed-in player with a
 * verified email. Every rule (one application under review, no second shop) is in SellerService,
 * the same as the app's API. Fee amounts are agreed per shop at approval, so none are shown here.
 */
class SellController extends Controller
{
    public function __construct(private readonly SellerService $sellers) {}

    public function show(Request $request): View
    {
        abort_unless(SellerService::marketplaceOpen(), 404);
        $user = $request->user();
        $seller = $user ? Seller::where('user_id', $user->id)->first() : null;
        $application = $user ? SellerApplication::where('user_id', $user->id)->latest('id')->first() : null;
        $pending = $application?->status === SellerApplicationStatus::Pending;

        return view('site.sell', [
            'user' => $user,
            'seller' => $seller,
            'sellerActive' => $seller?->status === SellerStatus::Active,
            'application' => $application,
            'pending' => $pending,
            'rejected' => ! $seller && $application?->status === SellerApplicationStatus::Rejected,
            'canApply' => $user && ! $seller && ! $pending,
            'verified' => (bool) $user?->hasVerifiedEmail(),
            'categories' => ProductCategory::values(),
            // Linked only once published; the legal page answers 404 before that.
            'sellerTerms' => Page::where('slug', Page::SELLER_TERMS)->where('current_version', '>', 0)->exists(),
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        abort_unless(SellerService::marketplaceOpen(), 404);
        $data = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:32', 'regex:/^[0-9+()\s-]{6,32}$/'],
            'city' => ['required', 'string', 'min:2', 'max:80'],
            'categories' => ['required', 'array', 'min:1', 'max:4'],
            'categories.*' => [Rule::enum(ProductCategory::class)],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
            'link' => ['nullable', 'string', 'max:255'],
            'terms' => ['accepted'],
        ], [
            'contact_phone.regex' => __('Enter a valid phone number.'),
            'categories.required' => __('Choose what you would sell.'),
            'terms.accepted' => __('Confirm that you understand how selling on RIVALO works.'),
        ]);

        try {
            $this->sellers->apply($request->user(), $data);
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['apply' => $e->getMessage()]);
        }

        return redirect()->route('sell')->with('status', __('Application sent. RIVALO will contact you.'));
    }

    public function withdraw(Request $request): RedirectResponse
    {
        abort_unless(SellerService::marketplaceOpen(), 404);
        $application = SellerApplication::where('user_id', $request->user()->id)
            ->where('status', SellerApplicationStatus::Pending->value)
            ->first();
        if (! $application) {
            return redirect()->route('sell');
        }

        try {
            $this->sellers->withdraw($application, $request->user());
        } catch (DomainRuleException $e) {
            return redirect()->route('sell')->withErrors(['apply' => $e->getMessage()]);
        }

        return redirect()->route('sell')->with('status', __('Application withdrawn.'));
    }
}
