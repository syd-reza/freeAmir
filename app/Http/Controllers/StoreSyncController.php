<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WebsiteCustomer;
use App\Models\WebsiteOrder;
use App\Models\WebsiteStockLog;
use App\Services\WebsiteStockService;
use App\Services\WooCommerceStoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StoreSyncController extends Controller
{
    public function index(WooCommerceStoreService $service): View
    {
        return view('store-sync.index', [
            'baseUrl' => $service->baseUrl(),
            'apiUrl' => $service->storeApiUrl(),
            'lastSync' => Cache::get('store-sync:last'),
            'syncedProducts' => Product::query()->whereNotNull('website_id')->count(),
            'totalProducts' => Product::query()->count(),
            'ordersConfigured' => $service->hasApiCredentials(),
            'syncedOrders' => WebsiteOrder::query()->count(),
            'syncedCustomers' => WebsiteCustomer::query()->count(),
            'lastOrderSync' => Cache::get('store-orders-sync:last'),
            'lastCustomerSync' => Cache::get('store-customers-sync:last'),
            'lastInvoiceSync' => Cache::get('store-invoices-sync:last'),
            'lastStockPush' => Cache::get('store-stock-push:last'),
            'paidOrders' => WebsiteOrder::query()->paid()->count(),
            'invoicedOrders' => WebsiteOrder::query()->whereNotNull('invoice_id')->count(),
            'pendingInvoiceOrders' => WebsiteOrder::query()->invoiceable()->whereNull('invoice_id')->count(),
            'stockLogs' => WebsiteStockLog::query()->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Compare the store catalogue with the local products without writing
     * anything, and keep the pending changes for the apply step.
     */
    public function status(WooCommerceStoreService $service): JsonResponse
    {
        $lastSync = Cache::get('store-sync:last');
        $finishedAt = isset($lastSync['finished_at']) ? Carbon::parse($lastSync['finished_at']) : null;

        try {
            $products = $service->stage(maxPages: 50);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'needs_sync' => true,
                'checked' => false,
                'last_sync_at' => $finishedAt?->toDateTimeString(),
                'message' => __('Could not compare the store catalogue: :message', [
                    'message' => $exception->getMessage(),
                ]),
            ]);
        }

        $customers = null;

        if ($service->hasApiCredentials()) {
            try {
                $customers = $service->compareCustomers(maxPages: 20);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $pendingProducts = $products['created'] + $products['updated'];
        $pendingCustomers = $customers ? $customers['created'] + $customers['updated'] : 0;
        $pendingInvoices = WebsiteOrder::query()->invoiceable()->whereNull('invoice_id')->count();

        $parts = array_values(array_filter([
            $pendingProducts > 0 ? __(':count products', ['count' => localizeNumber($pendingProducts)]) : null,
            $pendingInvoices > 0 ? __(':count invoices', ['count' => localizeNumber($pendingInvoices)]) : null,
            $pendingCustomers > 0 ? __(':count customers', ['count' => localizeNumber($pendingCustomers)]) : null,
        ]));

        $needsSync = $parts !== [];

        if (! $needsSync) {
            $message = __('The store is up to date.');
        } else {
            $last = array_pop($parts);
            $message = __(':parts are not up to date.', [
                'parts' => $parts === [] ? $last : implode('، ', $parts).' '.__('and').' '.$last,
            ]);
        }

        return response()->json([
            'needs_sync' => $needsSync,
            'checked' => true,
            'last_sync_at' => $finishedAt?->toDateTimeString(),
            'products' => $pendingProducts,
            'invoices' => $pendingInvoices,
            'customers' => $pendingCustomers,
            'customers_checked' => $customers !== null,
            'unchanged' => $products['unchanged'],
            'skipped' => $products['skipped'],
            'total' => $products['total'],
            'pages' => $products['pages'],
            'errors' => count($products['errors']),
            'message' => $message,
        ]);
    }

    /**
     * Apply the changes prepared by the last status check, without reading
     * the store again.
     */
    public function store(WooCommerceStoreService $service): RedirectResponse
    {
        try {
            $summary = $service->applyStaged();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', __('Store sync failed: :message', ['message' => $exception->getMessage()]));
        }

        if ($summary['total'] === 0) {
            return back()->with('info', __('There are no staged store changes to apply.'));
        }

        return back()->with('success', __('Store sync finished: :created created, :updated updated, :skipped skipped.', [
            'created' => $summary['created'],
            'updated' => $summary['updated'],
            'skipped' => $summary['skipped'],
        ]));
    }

    public function storeOrders(WooCommerceStoreService $service): RedirectResponse
    {
        try {
            $orders = $service->syncOrders(maxPages: 50);
            $customers = $service->syncCustomers(maxPages: 20);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', __('Orders and customers sync failed: :message', ['message' => $exception->getMessage()]));
        }

        return back()->with('success', __('Orders and customers sync finished: :orders orders, :customers customers.', [
            'orders' => $orders['total'],
            'customers' => $customers['total'],
        ]));
    }

    public function storeStock(): RedirectResponse
    {
        try {
            $summary = app(WebsiteStockService::class)->pushPendingInvoices();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', __('Website stock sync failed: :message', ['message' => $exception->getMessage()]));
        }

        if ($summary['errors'] !== []) {
            return back()->with('error', __('Website stock updated for :invoices invoices; :errors products failed.', [
                'invoices' => $summary['invoices'],
                'errors' => count($summary['errors']),
            ]));
        }

        return back()->with('success', __('Website stock updated for :invoices invoices and :products products.', [
            'invoices' => $summary['invoices'],
            'products' => $summary['products'],
        ]));
    }

    public function storeInvoices(WooCommerceStoreService $service): RedirectResponse
    {
        try {
            $productSummary = $service->sync(
                createMissing: (bool) config('woocommerce.create_missing_products', true),
                maxPages: 50,
            );
            $orders = $service->syncOrders(maxPages: 50);
            $customers = $service->syncCustomers(maxPages: 20);
            $summary = $service->syncInvoices();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', __('Invoice sync failed: :message', ['message' => $exception->getMessage()]));
        }

        return back()->with('success', __('Full sync finished: :products products, :orders orders, :customers customers, :invoices invoices created, :skipped skipped.', [
            'products' => $productSummary['total'] ?? 0,
            'orders' => $orders['total'],
            'customers' => $customers['total'],
            'invoices' => $summary['created'],
            'skipped' => $summary['skipped'],
        ]));
    }
}
