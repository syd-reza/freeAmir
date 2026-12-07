<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Enums\InvoiceType;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WebsiteCustomer;
use App\Models\WebsiteOrder;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WooCommerceStoreService
{
    public function __construct(private readonly ProductService $productService) {}

    public function baseUrl(): string
    {
        return rtrim((string) config('woocommerce.base_url'), '/');
    }

    public function storeApiUrl(): string
    {
        return $this->baseUrl().'/wp-json/wc/store/products';
    }

    /**
     * Fetch one page of products from the public WooCommerce Store API.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchPage(int $page = 1): array
    {
        $options = [];
        $caBundle = config('woocommerce.ca_bundle');

        if (is_string($caBundle) && is_file($caBundle)) {
            $options['verify'] = $caBundle;
        }

        $request = Http::acceptJson()->timeout(30)->retry(2, 500)->withOptions($options);

        if (config('woocommerce.consumer_key') && config('woocommerce.consumer_secret')) {
            $request = $request->withBasicAuth(
                (string) config('woocommerce.consumer_key'),
                (string) config('woocommerce.consumer_secret')
            );
        }

        $response = $request->get($this->storeApiUrl(), [
            'per_page' => max(1, min(100, (int) config('woocommerce.per_page', 100))),
            'page' => $page,
        ]);

        if ($response->failed()) {
            throw new RuntimeException(__('The store product API returned :status.', ['status' => $response->status()]));
        }

        $products = $response->json();

        if (! is_array($products)) {
            throw new RuntimeException(__('The store product API returned an unexpected response.'));
        }

        return $products;
    }

    /**
     * Synchronise the store catalogue into the current fiscal year products.
     *
     * Accounting stock (quantity / warehouse stocks) is intentionally never
     * overwritten: the website stock is stored separately so invoices and
     * inventory cost flows stay consistent.
     *
     * @return array{created: int, updated: int, skipped: int, pages: int, total: int, errors: array<int, string>}
     */
    public function sync(bool $createMissing = true, int $maxPages = 50): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'pages' => 0, 'total' => 0, 'errors' => []];
        $group = $createMissing ? $this->defaultGroup() : null;

        for ($page = 1; $page <= $maxPages; $page++) {
            $items = $this->fetchPage($page);

            if ($items === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($items);

            foreach ($items as $item) {
                try {
                    $result = $this->syncProduct($item, $createMissing, $group);
                    $summary[$result]++;
                } catch (\Throwable $exception) {
                    $summary['skipped']++;
                    $summary['errors'][] = ($item['name'] ?? '#'.$page).': '.$exception->getMessage();
                }
            }

            if (count($items) < (int) config('woocommerce.per_page', 100)) {
                break;
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-sync:last', $summary, now()->addYear());

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return 'created'|'updated'|'skipped'
     */
    public function syncProduct(array $data, bool $createMissing, ?ProductGroup $group): string
    {
        $websiteId = isset($data['id']) ? (int) $data['id'] : 0;
        $sku = trim((string) ($data['sku'] ?? ''));
        $link = isset($data['permalink']) ? (string) $data['permalink'] : null;
        $name = trim(html_entity_decode(strip_tags((string) ($data['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($websiteId === 0 || $name === '') {
            return 'skipped';
        }

        $product = $this->matchProduct($websiteId, $sku, $link);

        $price = $this->price($data);
        $stock = $this->stock($data);

        if (! $product) {
            if (! $createMissing || ! $group) {
                return 'skipped';
            }

            $product = $this->productService->create([
                'code' => $this->availableCode($sku, $websiteId),
                'name' => mb_substr($name, 0, 60),
                'group' => $group->id,
                'quantity' => 0,
                'quantity_warning' => 0,
                'oversell' => 0,
                'selling_price' => $price,
                'vat' => (float) ($group->vat ?? config('woocommerce.sync_vat_rate', 10)),
                'description' => mb_substr(trim(strip_tags((string) ($data['short_description'] ?? ''))), 0, 150),
                'website_id' => $websiteId,
                'purchase_price' => 0,
                'website_price' => $price,
                'website_stock' => $stock,
                'website_synced_at' => now(),
                'websites' => $link ? [['link' => $link]] : [],
            ]);

            $this->rememberLink($product, $link);

            return 'created';
        }

        $product->forceFill([
            'website_id' => $websiteId,
            'name' => mb_substr($name, 0, 60),
            'selling_price' => $price,
            'website_price' => $price,
            'website_stock' => $stock,
            'website_synced_at' => now(),
        ])->save();

        if ($link) {
            $this->rememberLink($product, $link);
        }

        return 'updated';
    }

    /**
     * Find the local product that belongs to a store row, using the same
     * matching rules as the real sync.
     */
    private function matchProduct(int $websiteId, string $sku, ?string $link): ?Product
    {
        $product = Product::query()->where('website_id', $websiteId)->first();

        if (! $product && $link) {
            $product = Product::query()
                ->whereHas('productWebsites', fn ($query) => $query->where('link', $link))
                ->first();
        }

        if (! $product && $sku !== '') {
            $product = Product::query()->where('code', mb_substr($sku, 0, 20))->first();
        }

        return $product;
    }

    /**
     * Compare the store catalogue with the local products without writing
     * anything, so the sync page can tell whether "Sync now" has work to do.
     *
     * @return array{created: int, updated: int, unchanged: int, skipped: int, pages: int, total: int, errors: array<int, string>}
     */
    public function compare(int $maxPages = 50): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'pages' => 0, 'total' => 0, 'errors' => []];
        $createMissing = (bool) config('woocommerce.create_missing_products', true);
        $perPage = max(1, min(100, (int) config('woocommerce.per_page', 100)));

        for ($page = 1; $page <= $maxPages; $page++) {
            $items = $this->fetchPage($page);

            if ($items === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($items);

            foreach ($items as $item) {
                try {
                    $summary[$this->compareProduct($item, $createMissing)]++;
                } catch (\Throwable $exception) {
                    $summary['skipped']++;
                    $summary['errors'][] = ($item['name'] ?? '#'.$page).': '.$exception->getMessage();
                }
            }

            if (count($items) < $perPage) {
                break;
            }
        }

        return $summary;
    }

    /**
     * Read the store catalogue once and keep the products that need a write,
     * so the apply step can write them without querying the store again.
     *
     * @return array{created: int, updated: int, unchanged: int, skipped: int, pages: int, total: int, staged: int, errors: array<int, string>, finished_at: string}
     */
    public function stage(int $maxPages = 50): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'pages' => 0, 'total' => 0, 'staged' => 0, 'errors' => []];
        $createMissing = (bool) config('woocommerce.create_missing_products', true);
        $perPage = max(1, min(100, (int) config('woocommerce.per_page', 100)));
        $staged = [];

        for ($page = 1; $page <= $maxPages; $page++) {
            $items = $this->fetchPage($page);

            if ($items === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($items);

            foreach ($items as $item) {
                try {
                    $action = $this->compareProduct($item, $createMissing);
                    $summary[$action]++;

                    if ($action === 'created' || $action === 'updated') {
                        $staged[] = $this->stagedItem($item);
                    }
                } catch (\Throwable $exception) {
                    $summary['skipped']++;
                    $summary['errors'][] = ($item['name'] ?? '#'.$page).': '.$exception->getMessage();
                }
            }

            if (count($items) < $perPage) {
                break;
            }
        }

        $summary['staged'] = count($staged);
        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put($this->stagedCacheKey(), $staged, now()->addHour());

        return $summary;
    }

    /**
     * Write the products kept by the last status check, without reading the
     * store again. The staged payload expires, so a fresh check is required.
     *
     * @return array{created: int, updated: int, skipped: int, total: int, errors: array<int, string>, finished_at?: string}
     */
    public function applyStaged(): array
    {
        $staged = Cache::get($this->stagedCacheKey());

        if (! is_array($staged)) {
            throw new RuntimeException(__('Check the store status before applying the sync.'));
        }

        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'total' => 0, 'errors' => []];

        if ($staged === []) {
            Cache::forget($this->stagedCacheKey());

            return $summary;
        }

        $createMissing = (bool) config('woocommerce.create_missing_products', true);
        $group = $createMissing ? $this->defaultGroup() : null;

        foreach ($staged as $item) {
            $summary['total']++;

            try {
                $summary[$this->syncProduct($item, $createMissing, $group)]++;
            } catch (\Throwable $exception) {
                $summary['skipped']++;
                $summary['errors'][] = ($item['name'] ?? '#'.$summary['total']).': '.$exception->getMessage();
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-sync:last', $summary, now()->addYear());
        Cache::forget($this->stagedCacheKey());

        return $summary;
    }

    /**
     * Keep only the fields the writer needs, so the staged payload stays small.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function stagedItem(array $data): array
    {
        return [
            'id' => $data['id'] ?? null,
            'sku' => $data['sku'] ?? null,
            'name' => $data['name'] ?? null,
            'permalink' => $data['permalink'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'prices' => $data['prices'] ?? [],
            'stock_quantity' => $data['stock_quantity'] ?? null,
            'is_in_stock' => $data['is_in_stock'] ?? null,
        ];
    }

    /**
     * Staged changes belong to the fiscal year that was checked.
     */
    private function stagedCacheKey(): string
    {
        return 'store-sync:staged:'.getActiveFiscalYear();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return 'created'|'updated'|'unchanged'|'skipped'
     */
    private function compareProduct(array $data, bool $createMissing): string
    {
        $websiteId = isset($data['id']) ? (int) $data['id'] : 0;
        $sku = trim((string) ($data['sku'] ?? ''));
        $link = isset($data['permalink']) ? (string) $data['permalink'] : null;
        $name = trim(html_entity_decode(strip_tags((string) ($data['name'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($websiteId === 0 || $name === '') {
            return 'skipped';
        }

        $product = $this->matchProduct($websiteId, $sku, $link);

        if (! $product) {
            return $createMissing ? 'created' : 'skipped';
        }

        $price = $this->price($data);
        $stock = $this->stock($data);
        $name = mb_substr($name, 0, 60);

        $changed = (int) $product->website_id !== $websiteId
            || (string) $product->name !== $name
            || round((float) $product->selling_price, 2) !== round($price, 2)
            || round((float) $product->website_price, 2) !== round($price, 2)
            || ($stock !== null && round((float) $product->website_stock, 2) !== round($stock, 2));

        return $changed ? 'updated' : 'unchanged';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function price(array $data): float
    {
        $prices = $data['prices'] ?? [];
        $minorUnit = (int) ($prices['currency_minor_unit'] ?? 0);
        $raw = (float) ($prices['price'] ?? 0);

        return round($raw / (10 ** max(0, $minorUnit)), 2);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function stock(array $data): ?float
    {
        if (array_key_exists('is_in_stock', $data) && ! $data['is_in_stock']) {
            return 0.0;
        }

        $quantity = $data['stock_quantity'] ?? null;

        return is_numeric($quantity) ? (float) $quantity : null;
    }

    /**
     * Authenticated WooCommerce REST endpoint URL (wc/v3).
     */
    public function apiUrl(string $endpoint): string
    {
        return $this->baseUrl().'/wp-json/wc/v3/'.ltrim($endpoint, '/');
    }

    public function hasApiCredentials(): bool
    {
        return filled(config('woocommerce.consumer_key')) && filled(config('woocommerce.consumer_secret'));
    }

    private function apiRequest(): PendingRequest
    {
        if (! $this->hasApiCredentials()) {
            throw new RuntimeException(__('WooCommerce REST API keys are not configured.'));
        }

        $options = [];
        $caBundle = config('woocommerce.ca_bundle');

        if (is_string($caBundle) && is_file($caBundle)) {
            $options['verify'] = $caBundle;
        }

        return Http::acceptJson()
            ->timeout(30)
            ->retry(2, 500)
            ->withOptions($options)
            ->withBasicAuth(
                (string) config('woocommerce.consumer_key'),
                (string) config('woocommerce.consumer_secret')
            );
    }

    /**
     * Read one product from the authenticated WooCommerce REST API.
     *
     * @return array<string, mixed>
     */
    public function fetchProduct(int $websiteId): array
    {
        $response = $this->apiRequest()->get($this->apiUrl('products/'.$websiteId));

        if ($response->failed()) {
            throw new RuntimeException(__('The store product API returned :status.', ['status' => $response->status()]));
        }

        $product = $response->json();

        if (! is_array($product)) {
            throw new RuntimeException(__('The store product API returned an unexpected response.'));
        }

        return $product;
    }

    /**
     * Adjust the website stock of one product by the given quantity.
     *
     * @return array{before: float, after: float}
     */
    public function adjustProductStock(int $websiteId, float $delta): array
    {
        $product = $this->fetchProduct($websiteId);

        if (($product['type'] ?? 'simple') !== 'simple') {
            throw new RuntimeException(__('Only simple products can have their website stock updated automatically.'));
        }

        if (array_key_exists('manage_stock', $product) && ! $product['manage_stock']) {
            throw new RuntimeException(__('Stock management is disabled for this product on the website.'));
        }

        $current = is_numeric($product['stock_quantity'] ?? null) ? (float) $product['stock_quantity'] : 0.0;
        $newStock = $current + $delta;

        $response = $this->apiRequest()->post($this->apiUrl('products/'.$websiteId), [
            'stock_quantity' => $newStock,
        ]);

        if ($response->failed()) {
            throw new RuntimeException(__('The store product API returned :status.', ['status' => $response->status()]));
        }

        $updated = $response->json();

        return [
            'before' => $current,
            'after' => is_array($updated) && is_numeric($updated['stock_quantity'] ?? null)
                ? (float) $updated['stock_quantity']
                : $newStock,
        ];
    }

    /**
     * Fetch one page of orders from the authenticated WooCommerce REST API.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchOrders(int $page = 1, int $perPage = 100, ?string $after = null): array
    {
        $query = [
            'per_page' => max(1, min(100, $perPage)),
            'page' => max(1, $page),
            'orderby' => 'date',
            'order' => 'asc',
        ];

        if ($after) {
            $query['after'] = $after;
        }

        $response = $this->apiRequest()->get($this->apiUrl('orders'), $query);

        if ($response->failed()) {
            throw new RuntimeException(__('The store order API returned :status.', ['status' => $response->status()]));
        }

        $orders = $response->json();

        if (! is_array($orders)) {
            throw new RuntimeException(__('The store order API returned an unexpected response.'));
        }

        return $orders;
    }

    /**
     * Fetch one page of customers from the authenticated WooCommerce REST API.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchCustomers(int $page = 1, int $perPage = 100): array
    {
        $response = $this->apiRequest()->get($this->apiUrl('customers'), [
            'per_page' => max(1, min(100, $perPage)),
            'page' => max(1, $page),
            'orderby' => 'registered_date',
            'order' => 'asc',
        ]);

        if ($response->failed()) {
            throw new RuntimeException(__('The store customer API returned :status.', ['status' => $response->status()]));
        }

        $customers = $response->json();

        if (! is_array($customers)) {
            throw new RuntimeException(__('The store customer API returned an unexpected response.'));
        }

        return $customers;
    }

    /**
     * Mirror website orders and their line items into local reporting tables.
     *
     * Orders are stored separately from accounting invoices so the books stay
     * untouched until an order is explicitly turned into an invoice.
     *
     * @return array{created: int, updated: int, items: int, pages: int, total: int, errors: array<int, string>, finished_at?: string}
     */
    public function syncOrders(int $maxPages = 50, ?string $after = null): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'items' => 0, 'pages' => 0, 'total' => 0, 'errors' => []];
        $productMap = Product::query()->whereNotNull('website_id')->pluck('id', 'website_id');
        $perPage = max(1, min(100, (int) config('woocommerce.per_page', 100)));

        for ($page = 1; $page <= $maxPages; $page++) {
            $orders = $this->fetchOrders($page, $perPage, $after);

            if ($orders === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($orders);

            foreach ($orders as $order) {
                try {
                    // An order is only stored once its items and accounting
                    // customer exist, otherwise a failed row would stay half synced.
                    $result = DB::transaction(fn () => $this->syncOrder($order, $productMap->all()));
                    $summary[$result['state']]++;
                    $summary['items'] += $result['items'];
                } catch (\Throwable $exception) {
                    $summary['errors'][] = 'Order #'.($order['id'] ?? '?').': '.$exception->getMessage();
                }
            }

            if (count($orders) < $perPage) {
                break;
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-orders-sync:last', $summary, now()->addYear());

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, int>  $productMap
     * @return array{state: 'created'|'updated', items: int}
     */
    public function syncOrder(array $data, array $productMap): array
    {
        $websiteId = (int) ($data['id'] ?? 0);

        if ($websiteId === 0) {
            throw new RuntimeException('Order has no website id.');
        }

        $billing = is_array($data['billing'] ?? null) ? $data['billing'] : [];
        $shipping = is_array($data['shipping'] ?? null) ? $data['shipping'] : [];
        $name = trim((string) ($billing['first_name'] ?? '').' '.(string) ($billing['last_name'] ?? ''));
        $shippingName = trim((string) ($shipping['first_name'] ?? '').' '.(string) ($shipping['last_name'] ?? ''));
        $order = WebsiteOrder::query()->firstOrNew(['website_id' => $websiteId]);
        $state = $order->exists ? 'updated' : 'created';

        $order->fill([
            'number' => (string) ($data['number'] ?? $websiteId),
            'status' => (string) ($data['status'] ?? 'unknown'),
            'currency' => (string) ($data['currency'] ?? 'IRT'),
            'total' => (float) ($data['total'] ?? 0),
            'discount_total' => (float) ($data['discount_total'] ?? 0),
            'shipping_total' => (float) ($data['shipping_total'] ?? 0),
            'total_tax' => (float) ($data['total_tax'] ?? 0),
            'payment_method' => $data['payment_method'] ?? null,
            'payment_method_title' => $data['payment_method_title'] ?? null,
            'website_customer_id' => ((int) ($data['customer_id'] ?? 0)) ?: null,
            'billing_name' => $name !== '' ? mb_substr($name, 0, 150) : null,
            'billing_phone' => $billing['phone'] ?? null,
            'billing_email' => $billing['email'] ?? null,
            'billing_city' => $billing['city'] ?? null,
            'billing_address' => $this->formatAddress($billing),
            'shipping_name' => $shippingName !== '' ? mb_substr($shippingName, 0, 150) : null,
            'shipping_address' => $this->formatAddress($shipping),
            'date_created' => $data['date_created'] ?? null,
            'date_paid' => $data['date_paid'] ?? null,
            'synced_at' => now(),
        ])->save();

        $order->items()->delete();
        $itemCount = 0;

        foreach (($data['line_items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $websiteProductId = (int) ($item['product_id'] ?? 0);
            $itemName = trim((string) ($item['name'] ?? ''));
            $order->items()->create([
                'website_product_id' => $websiteProductId ?: null,
                'product_id' => $websiteProductId ? ($productMap[$websiteProductId] ?? null) : null,
                'name' => mb_substr(html_entity_decode(strip_tags($itemName), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 0, 200),
                'sku' => mb_substr((string) ($item['sku'] ?? ''), 0, 80),
                'quantity' => (float) ($item['quantity'] ?? 0),
                'total' => (float) ($item['total'] ?? 0),
            ]);
            $itemCount++;
        }

        $order->forceFill(['item_count' => $itemCount])->save();

        // Keep the accounting customers list in sync with site buyers.
        $this->resolveCustomer($order);

        return ['state' => $state, 'items' => $itemCount];
    }

    /**
     * Mirror website customers into a local reporting table.
     *
     * @return array{created: int, updated: int, pages: int, total: int, errors: array<int, string>}
     */
    public function syncCustomers(int $maxPages = 20): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'pages' => 0, 'total' => 0, 'errors' => []];
        $perPage = max(1, min(100, (int) config('woocommerce.per_page', 100)));

        for ($page = 1; $page <= $maxPages; $page++) {
            $customers = $this->fetchCustomers($page, $perPage);

            if ($customers === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($customers);

            foreach ($customers as $customer) {
                $websiteId = (int) ($customer['id'] ?? 0);

                if ($websiteId === 0) {
                    continue;
                }

                try {
                    $billing = is_array($customer['billing'] ?? null) ? $customer['billing'] : [];
                    $name = trim((string) ($customer['first_name'] ?? '').' '.(string) ($customer['last_name'] ?? ''));
                    $model = WebsiteCustomer::query()->firstOrNew(['website_id' => $websiteId]);
                    $state = $model->exists ? 'updated' : 'created';
                    $model->fill([
                        'name' => $name !== '' ? mb_substr($name, 0, 150) : mb_substr((string) ($billing['company'] ?? ''), 0, 150),
                        'email' => $customer['email'] ?? null,
                        'phone' => $billing['phone'] ?? null,
                        'city' => $billing['city'] ?? null,
                        'address' => $this->formatAddress($billing),
                        'orders_count' => (int) ($customer['orders_count'] ?? 0),
                        'total_spent' => (float) ($customer['total_spent'] ?? 0),
                        'date_created' => $customer['date_created'] ?? null,
                        'synced_at' => now(),
                    ])->save();
                    $summary[$state]++;
                } catch (\Throwable $exception) {
                    $summary['errors'][] = 'Customer #'.$websiteId.': '.$exception->getMessage();
                }
            }

            if (count($customers) < $perPage) {
                break;
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-customers-sync:last', $summary, now()->addYear());

        return $summary;
    }

    /**
     * Compare the store customers with the local mirror without writing
     * anything, using the same rules as syncCustomers().
     *
     * @return array{created: int, updated: int, unchanged: int, pages: int, total: int, errors: array<int, string>}
     */
    public function compareCustomers(int $maxPages = 20): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'pages' => 0, 'total' => 0, 'errors' => []];
        $perPage = max(1, min(100, (int) config('woocommerce.per_page', 100)));

        for ($page = 1; $page <= $maxPages; $page++) {
            $customers = $this->fetchCustomers($page, $perPage);

            if ($customers === []) {
                break;
            }

            $summary['pages']++;
            $summary['total'] += count($customers);

            foreach ($customers as $customer) {
                if ((int) ($customer['id'] ?? 0) === 0) {
                    continue;
                }

                try {
                    $summary[$this->compareCustomer($customer)]++;
                } catch (\Throwable $exception) {
                    $summary['errors'][] = 'Customer #'.($customer['id'] ?? '?').': '.$exception->getMessage();
                }
            }

            if (count($customers) < $perPage) {
                break;
            }
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $customer
     * @return 'created'|'updated'|'unchanged'
     */
    private function compareCustomer(array $customer): string
    {
        $billing = is_array($customer['billing'] ?? null) ? $customer['billing'] : [];
        $name = trim((string) ($customer['first_name'] ?? '').' '.(string) ($customer['last_name'] ?? ''));
        $name = $name !== '' ? mb_substr($name, 0, 150) : mb_substr((string) ($billing['company'] ?? ''), 0, 150);
        $model = WebsiteCustomer::query()->where('website_id', (int) $customer['id'])->first();

        if (! $model) {
            return 'created';
        }

        $changed = (string) $model->name !== $name
            || (string) $model->email !== (string) ($customer['email'] ?? '')
            || (string) $model->phone !== (string) ($billing['phone'] ?? '')
            || (string) $model->city !== (string) ($billing['city'] ?? '')
            || (string) $model->address !== (string) $this->formatAddress($billing)
            || (int) $model->orders_count !== (int) ($customer['orders_count'] ?? 0)
            || round((float) $model->total_spent, 2) !== round((float) ($customer['total_spent'] ?? 0), 2);

        return $changed ? 'updated' : 'unchanged';
    }

    /**
     * Create unapproved SELL invoices for completed website orders that have
     * not yet been invoiced. Processing orders are still being fulfilled, so
     * they wait until they are completed. Orders are linked to the invoice.
     *
     * @return array{created: int, skipped: int, errors: array<int, string>}
     */
    public function syncInvoices(): array
    {
        $summary = ['created' => 0, 'skipped' => 0, 'total' => 0, 'errors' => []];

        $user = User::query()->first();
        if (! $user) {
            throw new RuntimeException(__('No user is available to create invoices.'));
        }

        $warehouse = Warehouse::query()->first();
        if (! $warehouse) {
            throw new RuntimeException(__('No warehouse is configured.'));
        }

        $orders = WebsiteOrder::query()->invoiceable()->whereNull('invoice_id')->get();
        $summary['total'] = $orders->count();

        foreach ($orders as $order) {
            try {
                $items = [];
                foreach ($order->items as $orderItem) {
                    $productId = $orderItem->product_id;
                    if (! $productId) {
                        continue;
                    }
                    $quantity = (float) ($orderItem->quantity ?: 1);
                    $unit = $quantity > 0 ? round((float) $orderItem->total / $quantity, 2) : 0.0;
                    $items[] = [
                        'itemable_type' => 'product',
                        'itemable_id' => $productId,
                        'quantity' => $quantity,
                        'unit' => $unit,
                        'discount' => 0,
                        'vat' => 0,
                        'description' => $orderItem->name,
                    ];
                }

                if ($items === []) {
                    $summary['skipped']++;

                    continue;
                }

                $customer = $this->resolveCustomer($order);

                $number = (int) (Invoice::query()->where('invoice_type', InvoiceType::SELL)->max('number') ?? 0) + 1;

                $details = array_filter([
                    __('Website order #:number', ['number' => $order->number]),
                    $order->billing_name ? __('Customer: :name', ['name' => $order->billing_name]) : null,
                    $order->billing_phone ? __('Phone: :phone', ['phone' => $order->billing_phone]) : null,
                    $order->billing_email ? __('Email: :email', ['email' => $order->billing_email]) : null,
                    $order->billing_city ? __('City: :city', ['city' => $order->billing_city]) : null,
                    $order->billing_address ? __('Address: :address', ['address' => $order->billing_address]) : null,
                    $order->shipping_address ? __('Shipping address: :address', ['address' => $order->shipping_address]) : null,
                    $order->payment_method_title ? __('Payment: :method', ['method' => $order->payment_method_title]) : null,
                ]);

                $result = InvoiceService::createInvoice($user, [
                    'title' => __('Website order #:number', ['number' => $order->number]).($order->billing_name ? ' - '.$order->billing_name : ''),
                    'date' => ($order->date_created ?? now())->toDateString(),
                    'invoice_type' => InvoiceType::SELL,
                    'customer_id' => $customer->id,
                    'warehouse_id' => $warehouse->id,
                    'number' => $number,
                    'subtraction' => 0,
                    'description' => mb_substr(implode(' | ', $details), 0, 1000),
                ], $items, false);

                $order->update([
                    'invoice_id' => $result['invoice']->id,
                    'invoiced_at' => now(),
                ]);

                $summary['created']++;
            } catch (\Throwable $exception) {
                $summary['skipped']++;
                $summary['errors'][] = 'Order #'.($order->number ?? $order->id).': '.$exception->getMessage();
            }
        }

        $summary['finished_at'] = now()->toDateTimeString();
        Cache::put('store-invoices-sync:last', $summary, now()->addYear());

        return $summary;
    }

    private function formatAddress(array $address): ?string
    {
        $parts = array_filter([
            trim((string) ($address['address_1'] ?? '')),
            trim((string) ($address['address_2'] ?? '')),
            trim((string) ($address['city'] ?? '')),
            trim((string) ($address['state'] ?? '')),
            trim((string) ($address['postcode'] ?? '')),
            trim((string) ($address['country'] ?? '')),
        ]);

        if ($parts === []) {
            return null;
        }

        return mb_substr(implode(', ', $parts), 0, 500);
    }

    private function resolveCustomer(WebsiteOrder $order): Customer
    {
        $phone = $this->customerPhone($order->billing_phone);

        if ($phone !== null) {
            $variants = $this->phoneVariants($phone);
            $customer = Customer::query()
                ->where(function ($query) use ($variants): void {
                    $query->whereIn('mobile', $variants)->orWhereIn('phone', $variants);
                })
                ->first();

            // Buyers stored in another format (+98…, 0098…, spaces) are the same person.
            $customer ??= $this->findCustomerByNationalNumber($phone);

            if ($customer) {
                if (filled($order->billing_address) && blank($customer->address)) {
                    $customer->update(['address' => $this->customerAddress($order->billing_address)]);
                }

                return $customer;
            }
        }

        $group = CustomerGroup::query()->first();
        if (! $group) {
            $group = app(CustomerGroupService::class)->create([
                'name' => __('Website customers'),
                'fiscal_year_id' => getActiveFiscalYear(),
            ]);
        }

        return app(CustomerService::class)->create([
            'name' => $this->customerName($order->billing_name),
            'mobile' => $phone,
            'phone' => $phone,
            'email' => $this->customerEmail($order->billing_email),
            'address' => $this->customerAddress($order->billing_address),
            'group_id' => $group->id,
            'fiscal_year_id' => getActiveFiscalYear(),
            'type' => CustomerType::INDIVIDUAL,
        ]);
    }

    /**
     * Keep the buyer phone in one comparable form: English digits only,
     * limited to what customers.mobile / customers.phone (varchar 15) accept.
     */
    private function customerPhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', trim(toEnglish((string) $phone)));

        if ($digits === '') {
            return null;
        }

        // Store Iranian numbers in their national form (09xxxxxxxxx) so the same
        // buyer is not created twice for the 0… and +98… variants.
        if (str_starts_with($digits, '98') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, -10);
        }

        return mb_substr($digits, 0, 15);
    }

    /**
     * @return array<int, string>
     */
    private function phoneVariants(string $phone): array
    {
        $digits = preg_replace('/\D/', '', $phone);
        $variants = [$phone, $digits, ltrim($digits, '0')];

        if (strlen($digits) >= 10) {
            $national = '0'.substr($digits, -10);
            $variants[] = $national;
            $variants[] = substr($national, 1);
        }

        return array_values(array_unique(array_filter($variants, fn ($variant) => $variant !== '')));
    }

    /**
     * Match a buyer by the last ten digits so older records saved as +98… or
     * with separators still resolve to the same accounting customer.
     */
    private function findCustomerByNationalNumber(string $phone): ?Customer
    {
        $digits = preg_replace('/\D/', '', $phone);

        if (strlen($digits) < 10) {
            return null;
        }

        $lastTen = substr($digits, -10);

        return Customer::query()
            ->where(function ($query) use ($lastTen): void {
                $query->where('mobile', 'like', '%'.$lastTen)
                    ->orWhere('phone', 'like', '%'.$lastTen);
            })
            ->first();
    }

    private function customerName(?string $name): string
    {
        $name = mb_substr(trim((string) $name), 0, 100);

        return $name !== '' ? $name : mb_substr(__('Website customer'), 0, 100);
    }

    private function customerEmail(?string $email): ?string
    {
        $email = trim((string) $email);

        return $email === '' ? null : mb_substr($email, 0, 64);
    }

    private function customerAddress(?string $address): ?string
    {
        $address = trim((string) $address);

        return $address === '' ? null : mb_substr($address, 0, 500);
    }

    private function defaultGroup(): ProductGroup
    {
        return ProductGroup::query()->firstOrCreate([
            'name' => (string) config('woocommerce.default_group', 'کالاهای فروشگاه'),
            'fiscal_year_id' => getActiveFiscalYear(),
        ]);
    }

    private function rememberLink(Product $product, ?string $link): void
    {
        if (! $link) {
            return;
        }

        $product->productWebsites()->firstOrCreate(['link' => $link]);
    }

    private function availableCode(string $sku, int $websiteId): string
    {
        $code = $sku !== '' ? mb_substr($sku, 0, 20) : 'WP-'.$websiteId;

        if (! Product::query()->where('code', $code)->exists()) {
            return $code;
        }

        return mb_substr($code, 0, 12).'-'.$websiteId;
    }
}
