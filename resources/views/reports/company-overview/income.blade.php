<article class="company-overview-chart card min-w-0 border border-base-300 bg-base-100/90 shadow-sm">
    <div id="reports-company-overview-income-1" class="card-body p-3 lg:p-4">
        <div id="reports-company-overview-income-2" class="flex items-start justify-between gap-2">
            <div id="reports-company-overview-income-3">
                <h2 class="card-title text-sm leading-5 lg:text-base lg:leading-normal">{{ __('Income') }}</h2>
                <p class="text-xs text-base-content/55">{{ __('Monthly income vs. cost') }}</p>
            </div>
        </div>

        <div id="reports-company-overview-income-4" class="mt-3">
            <x-charts.bar-chart chart-id="monthlyIncomeCostChart" heightClass="h-64" :datasets="[
                ['data' => $monthlyIncome, 'backgroundColor' => '#22c55ecc', 'borderColor' => '#22c55e'],
                ['data' => $monthlyCost, 'backgroundColor' => '#ef4444cc', 'borderColor' => '#ef4444'],
            ]" />
        </div>
    </div>
</article>