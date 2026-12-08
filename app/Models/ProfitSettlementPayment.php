<?php

namespace App\Models;

use App\Models\Scopes\FiscalYearScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitSettlementPayment extends Model
{
    protected $fillable = [
        'fiscal_year_id',
        'profit_settlement_id',
        'party',
        'investor_id',
        'amount',
        'reference',
        'paid_at',
        'source_account_name',
        'source_account_number',
        'destination_account_name',
        'destination_account_number',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new FiscalYearScope);

        static::creating(function (ProfitSettlementPayment $payment) {
            $payment->fiscal_year_id ??= getActiveFiscalYear();
        });
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(ProfitSettlement::class, 'profit_settlement_id');
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function partyLabel(): string
    {
        return $this->party === 'investor' ? __('Investor') : __('Team');
    }
}
