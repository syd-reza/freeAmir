<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One website stock adjustment caused by an invoice item.
 *
 * A negative quantity means stock was deducted from the store, a positive
 * quantity means it was returned to the store.
 */
class WebsiteStockLog extends Model
{
    protected $fillable = [
        'invoice_id',
        'invoice_number',
        'invoice_type',
        'product_id',
        'product_name',
        'website_id',
        'quantity',
        'stock_before',
        'stock_after',
        'status',
        'message',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'stock_before' => 'decimal:2',
        'stock_after' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function statusLabel(): string
    {
        return $this->status === 'failed' ? __('Failed') : __('Applied');
    }

    public function statusBadgeClass(): string
    {
        return $this->status === 'failed' ? 'badge-error' : 'badge-success';
    }
}
