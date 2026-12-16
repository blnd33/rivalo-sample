<?php

namespace App\Http\Controllers\Site;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\PickupLocation;
use App\Models\ProductVariant;
use App\Services\StoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The signed-in side of the store on the website: the bag, checkout (one shop at a time, D22),
 * the player's orders and cancelling one. Every rule lives in StoreService; orders are shown
 * through OrderResource, the same shape the app gets.
 *
 * "Order on WhatsApp" places the order first (channel whatsapp), then the order page sends the
 * customer to the shop's WhatsApp with the order number and items filled in.
 */
class OrderController extends Controller
{
    public function __construct(private readonly StoreService $store) {}

    private function assertOpen(): void
    {
        abort_unless(StoreController::open(), 404);
    }

    public function bag(Request $request): View
    {
        $this->assertOpen();
        $bag = $this->store->bag($request->user());

        return view('site.me.bag', ['bag' => $bag]);
    }

    public function updateBag(Request $request, ProductVariant $variant): RedirectResponse
    {
        $this->assertOpen();
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);
        try {
            $this->store->setQuantity($request->user(), $variant->loadMissing('product.seller'), $data['quantity']);
        } catch (DomainRuleException $e) {
            return redirect()->route('bag')->withErrors(['bag' => $e->getMessage()]);
        }

        return redirect()->route('bag')->with('status', $data['quantity'] === 0 ? __('Removed from your bag.') : __('Bag updated.'));
    }

    /** The checkout of one group of the bag: RIVALO's items (no shop) or one shop's. */
    public function checkout(Request $request): View|RedirectResponse
    {
        $this->assertOpen();
        $request->validate(['shop' => ['nullable', 'string', 'max:80']]);
        $user = $request->user();
        $bag = $this->store->bag($user);
        $key = (string) $request->query('shop', '');
        $group = collect($bag['groups'])->first(fn ($g) => ($g['shop']['slug'] ?? '') === $key);
        if (! $group) {
            return redirect()->route('bag');
        }
        $lines = array_values(array_filter($bag['lines'], fn ($l) => ($l['shop'] ?? '') === $key));
        $last = Order::where('user_id', $user->id)->whereNotNull('recipient_phone')->latest('placed_at')->first(['recipient_name', 'recipient_phone', 'delivery_address']);

        return view('site.me.checkout', [
            'group' => $group,
            'lines' => $lines,
            'currency' => $bag['currency'],
            'pickupLocations' => $group['shop'] ? collect() : PickupLocation::where('is_active', true)->orderBy('name')->get(['id', 'name', 'address', 'opening_hours']),
            'deliveryZones' => $group['shop'] ? collect() : DeliveryZone::where('is_active', true)->orderBy('name')->get(['id', 'name', 'fee_minor', 'estimate']),
            'prefill' => [
                'recipient_name' => $last?->recipient_name ?? $user->display_name,
                'recipient_phone' => $last?->recipient_phone ?? $user->phone,
                'delivery_address' => $last?->delivery_address,
            ],
            'verified' => $user->hasVerifiedEmail(),
        ]);
    }

    public function placeOrder(Request $request): RedirectResponse
    {
        $this->assertOpen();
        $data = $request->validate([
            'shop' => ['nullable', 'string', 'max:80'],
            'fulfillment' => ['required', Rule::enum(Fulfillment::class)],
            'pickup_location_id' => ['nullable', 'integer'],
            'delivery_zone_id' => ['nullable', 'integer'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+()\s-]{6,32}$/'],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'expected_total_minor' => ['nullable', 'integer', 'min:0'],
            'share_contact' => ['nullable', 'in:1,on,true,yes'],
            'send' => ['nullable', Rule::in(['website', 'whatsapp'])],
        ], ['recipient_phone.regex' => __('Enter a valid phone number.')]);

        $whatsapp = ($data['send'] ?? 'website') === 'whatsapp';
        try {
            $order = $this->store->checkout($request->user(), [
                'shop' => filled($data['shop'] ?? null) ? $data['shop'] : null,
                'channel' => $whatsapp ? OrderChannel::WhatsApp->value : OrderChannel::Website->value,
                'share_contact' => (bool) ($data['share_contact'] ?? false),
            ] + array_intersect_key($data, array_flip(['fulfillment', 'pickup_location_id', 'delivery_zone_id', 'recipient_name', 'recipient_phone', 'delivery_address', 'note', 'expected_total_minor'])));
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', array_filter(['order' => $order->number, 'send' => $whatsapp ? 'whatsapp' : null]))
            ->with('status', $whatsapp ? __('Order :number placed. Send it to the shop on WhatsApp.', ['number' => $order->number]) : __('Order :number placed.', ['number' => $order->number]));
    }

    public function index(Request $request): View
    {
        $this->assertOpen();
        $orders = Order::where('user_id', $request->user()->id)
            ->with(['items.variant.product.images', 'items.seller', 'pickupLocation', 'deliveryZone', 'seller'])
            ->latest('placed_at')->paginate(20);

        return view('site.me.orders', [
            'orders' => OrderResource::collection($orders->getCollection())->resolve($request),
            'page' => $orders,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->assertOpen();
        // Someone else's order is simply "not found": order numbers reveal nothing.
        abort_unless($order->user_id === $request->user()->id, 404);
        $o = OrderResource::make($order->load(['items.variant.product.images', 'items.seller', 'pickupLocation', 'deliveryZone', 'seller']))->resolve($request);

        return view('site.me.order', [
            'o' => $o,
            'sendNow' => $request->query('send') === 'whatsapp' && $o['shop']['whatsapp_url'] !== null && $order->status->isOpen(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->assertOpen();
        abort_unless($order->user_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        try {
            $this->store->cancelByCustomer($order, $request->user(), $data['reason'] ?? null);
        } catch (DomainRuleException $e) {
            return redirect()->route('orders.show', $order)->withErrors(['order' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order)->with('status', __('Order cancelled.'));
    }
}
