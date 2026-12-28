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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Public store pages: the store home (a list of shops, or products when searching), a shop
 * (only its own products) and a product. Products can be searched by name (any language) or shop name. Shapes come from the app's whitelists (ProductResource, SellerResource),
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

    /**
     * The store home. With outside shops open it lists the shops (RIVALO's own shop first), and
     * each shop page shows only that shop's products. A search, or a category link, shows
     * matching products from every shop. Without outside shops it lists RIVALO's products.
     */
    public function index(Request $request): View|RedirectResponse
    {
        abort_unless(self::open(), 404);
        $data = $request->validate([
            'category' => ['nullable', Rule::enum(ProductCategory::class)],
            'shop' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:'.StoreService::SEARCH_MAX],
        ]);
        $marketplace = SellerService::marketplaceOpen();
        if (isset($data['shop'])) {
            // Older links filtered the store by shop; the shop has its own page now.
            return redirect()->route('store.shop', $data['shop'], 301);
        }
        $query = trim((string) ($data['q'] ?? ''));
        $category = $data['category'] ?? null;

        if ($marketplace && $query === '' && ! $category) {
            return view('site.store.shops', [
                'official' => $this->officialShop($request),
                'shops' => $this->shopCards($request),
            ]);
        }

        $page = Product::onSale()
            ->when($category, fn ($q, $c) => $q->where('category', $c))
            ->when($query !== '', fn ($q) => StoreService::search($q, $query))
            ->with(['variants', 'images', 'sport', 'seller'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('site.store.index', [
            'products' => ProductResource::collection($page->getCollection())->resolve($request),
            'page' => $page,
            'category' => $category,
            'query' => $query,
            'marketplace' => $marketplace,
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

        return $this->shopPage($request, SellerResource::make($seller)->resolve($request), Product::onSale()->where('seller_id', $seller->id));
    }

    /** RIVALO's own shop: official merchandise, sold and handed over by RIVALO. */
    public function official(Request $request): View
    {
        abort_unless(self::open(), 404);

        return $this->shopPage($request, $this->officialShop($request) ?? abort(404), Product::onSale()->whereNull('seller_id'));
    }

    /** A shop page: its cover, logo and about text, then only its products, by category or a search. */
    private function shopPage(Request $request, array $s, Builder $products): View
    {
        $data = $request->validate([
            'category' => ['nullable', Rule::enum(ProductCategory::class)],
            'q' => ['nullable', 'string', 'max:'.StoreService::SEARCH_MAX],
        ]);
        $query = trim((string) ($data['q'] ?? ''));
        $categories = (clone $products)->distinct()->pluck('category')
            ->map(fn ($c) => $c instanceof ProductCategory ? $c->value : $c)->all();
        $total = (clone $products)->count();
        $list = $products
            ->when($data['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($query !== '', fn ($q) => StoreService::search($q, $query))
            ->with(['variants', 'images', 'sport', 'seller'])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')
            ->limit(200)->get();

        return view('site.store.shop', [
            's' => $s,
            'products' => ProductResource::collection($list)->resolve($request),
            'total' => $total,
            'categories' => $categories,
            'category' => $data['category'] ?? null,
            'query' => $query,
        ]);
    }

    /** RIVALO's own shop as a card, or null when it has nothing on sale. */
    private function officialShop(Request $request): ?array
    {
        $count = Product::onSale()->whereNull('seller_id')->count();
        if ($count === 0) {
            return null;
        }

        return [
            'slug' => null,
            'url' => route('store.official'),
            'name' => 'RIVALO',
            'bio' => __('Official RIVALO jerseys, apparel and gear.'),
            'logo_url' => null,
            'cover_url' => null,
            'official' => true,
            'product_count' => $count,
            'delivers_own_orders' => false,
            'handover' => null,
            'previews' => $this->previews(Product::onSale()->whereNull('seller_id'), $request),
        ];
    }

    /** @return list<array<string, mixed>> Shops taking orders, with a few of their products as a preview. */
    private function shopCards(Request $request): array
    {
        return Seller::takingOrders()
            ->whereHas('products', fn ($q) => $q->onSale())
            ->withCount(['products' => fn ($q) => $q->onSale()])
            ->orderBy('name')->limit(60)->get()
            ->map(fn (Seller $seller) => SellerResource::make($seller)->resolve($request) + [
                'url' => route('store.shop', $seller->slug),
                'official' => false,
                'previews' => $this->previews(Product::onSale()->where('seller_id', $seller->id), $request),
            ])
            ->all();
    }

    /** @return list<array{url: ?string, category: string, slug: string}> Up to three products for a shop card. */
    private function previews(Builder $products, Request $request): array
    {
        return $products->with('images')->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id')->limit(3)->get()
            ->map(fn (Product $p) => [
                'url' => $p->images->first()?->url(),
                'category' => $p->category instanceof ProductCategory ? $p->category->value : (string) $p->category,
                'slug' => $p->slug,
            ])->all();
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
