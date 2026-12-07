<?php

namespace App\Http\Controllers;

use App\Models\InvoiceItem;
use App\Models\WebsiteCustomer;
use App\Models\WebsiteOrder;
use App\Services\WooCommerceStoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WebsiteOrderController extends Controller
{
    public function index(Request $request): View
    {
        $statuses = WebsiteOrder::statusOptions();
        $selectedStatus = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $invoiceFilter = $request->string('invoice')->toString();
        $pendingInvoicesOnly = $invoiceFilter === 'pending';
        $invoicedOrdersOnly = $invoiceFilter === 'invoiced';
        $paidOnly = $request->boolean('paid');
        $query = WebsiteOrder::query();

        if (array_key_exists($selectedStatus, $statuses)) {
            $query->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($builder) use ($like): void {
                $builder->where('number', 'like', $like)
                    ->orWhere('billing_name', 'like', $like)
                    ->orWhere('billing_phone', 'like', $like);
            });
        }

        if ($pendingInvoicesOnly) {
            $query->invoiceable()->whereNull('invoice_id');
        }

        if ($invoicedOrdersOnly) {
            $query->whereNotNull('invoice_id');
        }

        if ($paidOnly) {
            $query->paid();
        }

        // Orders whose sell invoice lines are not tied to a purchase invoice
        // (purchase lot) leave the cost of goods undetermined.
        $invoicedOrders = WebsiteOrder::query()->whereNotNull('invoice_id')->count();
        $invoicedWithoutPurchaseInvoice = WebsiteOrder::query()
            ->whereNotNull('invoice_id')
            ->whereIn('invoice_id', InvoiceItem::query()
                ->whereNull('purchase_invoice_item_id')
                ->select('invoice_id'))
            ->count();

        return view('website-orders.index', [
            'orders' => $query->orderByDesc('date_created')->paginate(25)->withQueryString(),
            'statuses' => $statuses,
            'selectedStatus' => $selectedStatus,
            'search' => $search,
            'pendingInvoicesOnly' => $pendingInvoicesOnly,
            'invoicedOrdersOnly' => $invoicedOrdersOnly,
            'paidOnly' => $paidOnly,
            'pendingInvoiceCount' => WebsiteOrder::query()->invoiceable()->whereNull('invoice_id')->count(),
            'totalOrders' => WebsiteOrder::query()->count(),
            'paidSales' => (float) WebsiteOrder::query()->paid()->sum('total'),
            'paidOrders' => WebsiteOrder::query()->paid()->count(),
            'invoicedOrders' => $invoicedOrders,
            'invoicedWithoutPurchaseInvoice' => $invoicedWithoutPurchaseInvoice,
            'invoicedWithoutPurchaseInvoicePercent' => $invoicedOrders > 0
                ? round($invoicedWithoutPurchaseInvoice * 100 / $invoicedOrders, 1)
                : 0.0,
            'customersCount' => WebsiteCustomer::query()->count(),
        ]);
    }

    /**
     * Turn the paid orders that have no invoice yet into unapproved sell invoices.
     * The orders themselves are left untouched; only the invoice link is recorded.
     */
    public function storePendingInvoices(WooCommerceStoreService $service): RedirectResponse
    {
        try {
            $summary = $service->syncInvoices();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', __('Invoice sync failed: :message', ['message' => $exception->getMessage()]));
        }

        return redirect()
            ->route('website-orders.index', ['invoice' => 'pending'])
            ->with('success', __('Sales invoices created: :created, skipped: :skipped.', [
                'created' => localizeNumber($summary['created']),
                'skipped' => localizeNumber($summary['skipped']),
            ]));
    }

    public function show(WebsiteOrder $websiteOrder): View
    {
        $websiteOrder->load(['items.product', 'customer']);

        return view('website-orders.show', [
            'order' => $websiteOrder,
        ]);
    }
}
