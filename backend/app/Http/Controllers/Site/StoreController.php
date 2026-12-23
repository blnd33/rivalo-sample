<?php

namespace App\Http\Controllers\Site;

use App\Enums\ProductCategory;
use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SellerResource;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Seller;
use App\Services\SellerService;
use App\Services\StockAlertService;
use App\Services\StoreService;
use App\Support\FeatureFlags;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public store pages: the store home (products, with category and shop filters, and the shops),
 * a product and a shop. Products can be searched by name (any language) or shop name. Shapes come from the app's whitelists (ProductResource, SellerResource),
 * so the website never shows more than the app: no commission, subscription or contact details.
 * Closed with the store_enabled flag; shops also need marketplace_enabled.
 */
class StoreController extends Controller
{
    private const PER_PAGE = 24;

    public function __construct(private readonly StoreService $store) {}

    public static function open(): bool
    {
        return FeatureFlags::enabled(FeatureFlags::STORE);
    }

    public function index(Request $request): View
    {
        abort_unless(self::open(), 404);
        $data = $request->validate([
            'category' => ['nullable', Rule::enum(ProductCategory::class)],
            'shop' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:'.StoreService::SEARCH_MAX],
        ]);
        $query = trim((string) ($data['q'] ?? ''));
        $marketplace = SellerService::marketplaceOpen();
        $shops = $marketplace
            ? Seller::takingOrders()->whereHas('products', fn ($q) => $q->onSale())->orderBy('name')->limit(50)->get()
            : collect();
        $shop = isset($data['shop']) ? $shops->firstWhere('slug', $data['shop']) : null;

        $page = Product::onSale()
            ->when($data['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($shop, fn ($q) => $q->where('seller_id', $shop->id))
            ->when($query !== '', fn ($q) => StoreService::search($q, $query))
            ->with(['variants', 'images', 'sport', 'seller'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('site.store.index', [
            'products' => ProductResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'category' => $data['category'] ?? null,
            'shop' => $shop,
            'query' => $query,
            'shops' => SellerResource::collection($shops)->resolve($request),
        ]);
    }

    public function product(Request $request, Product $product): View
    {
        abort_unless(self::open(), 404);
        $product->load(['variants', 'images', 'sport', 'seller']);
        abort_unless($product->isOnSale(), 404);
        $shop = StoreService::handedOverBy($product);

        return view('site.store.product', [
            'p' => ProductResource::make($product)->resolve($request),
            'shop' => $shop ? SellerResource::make($shop)->resolve($request) : null,
            'seller' => $product->seller ? SellerResource::make($product->seller)->resolve($request) : null,
            'waitingFor' => app(StockAlertService::class)->waitingFor($product, $request->user()),
        ]);
    }

    /** "Tell me when it's back" for a sold-out size. */
    public function alert(Request $request, ProductVariant $variant): RedirectResponse
    {
        abort_unless(self::open(), 404);
        try {
            app(StockAlertService::class)->request($variant, $request->user());
        } catch (DomainRuleException $e) {
            return back()->withErrors(['stock_alert' => $e->getMessage()]);
        }

        return back()->with('stock_alert', __('Done. We’ll send you a message when :size is back.', ['size' => $variant->option_label]));
    }

    public function cancelAlert(Request $request, ProductVariant $variant): RedirectResponse
    {
        app(StockAlertService::class)->cancel($variant, $request->user());

        return back()->with('stock_alert', __('You won’t get a message about :size.', ['size' => $variant->option_label]));
    }

    public function shop(Request $request, Seller $seller): View
    {
        abort_unless(self::open() && SellerService::marketplaceOpen() && $seller->takesOrders(), 404);
        $products = Product::onSale()->where('seller_id', $seller->id)
            ->with(['variants', 'images', 'sport', 'seller'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
            ->limit(200)->get();

        return view('site.store.shop', [
            's' => SellerResource::make($seller)->resolve($request),
            'products' => ProductResource::collection($products)->resolve($request),
        ]);
    }

    /** "Add to bag" from a product page. The bag keeps the item; checking out happens per shop. */
    public function add(Request $request): RedirectResponse
    {
        abort_unless(self::open(), 404);
        $data = $request->validate([
            'variant' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
        $variant = ProductVariant::with('product.seller')->findOrFail($data['variant']);
        $user = $request->user();
        $inBag = (int) CartItem::where('user_id', $user->id)->where('product_variant_id', $variant->id)->value('quantity');

        try {
            $this->store->setQuantity($user, $variant, $inBag + $data['quantity']);
        } catch (DomainRuleException $e) {
            return back()->withInput()->withErrors(['bag' => $e->getMessage()]);
        }

        return redirect()->route('bag')->with('status', __('Added to your bag.'));
    }
}
