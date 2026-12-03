<?php

namespace App\Models;

use App\Models\Scopes\FiscalYearScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestorPurchase extends Model
{
    protected $fillable = [
        'fiscal_year_id',
        'investor_id',
        'investor_capital_transaction_id',
        'product_id',
        'quantity',
        'unit_price',
        'date',
        'description',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new FiscalYearScope);

        static::creating(function (InvestorPurchase $purchase) {
            $purchase->fiscal_year_id ??= getActiveFiscalYear();
        });
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function capitalTransaction(): BelongsTo
    {
        return $this->belongsTo(InvestorCapitalTransaction::class, 'investor_capital_transaction_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function totalPrice(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price, 2);
    }
}
