<?php

namespace App\Services;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Counter;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purity;
use App\Models\SilverProduct;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class InventoryDayReportService
{
    public const TIMEZONE = 'Asia/Kolkata';

    /**
     * Build complete full + day-wise report payload for GOLD or SILVER inventory.
     *
     * @param  'GOLD'|'SILVER'  $metalType
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildData(string $metalType, array $filters, ?string $generatedBy = null): array
    {
        $isSilver = strtoupper($metalType) === 'SILVER';
        $today = Carbon::now(self::TIMEZONE)->startOfDay();

        $fromDate = ! empty($filters['from_date'])
            ? Carbon::parse((string) $filters['from_date'], self::TIMEZONE)->startOfDay()
            : $today->copy();

        $toDate = ! empty($filters['to_date'])
            ? Carbon::parse((string) $filters['to_date'], self::TIMEZONE)->startOfDay()
            : $fromDate->copy();

        if ($toDate->lt($fromDate)) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        if ($fromDate->diffInDays($toDate) > 92) {
            $fromDate = $toDate->copy()->subDays(92);
        }

        $rangeStartApp = $fromDate->copy()->startOfDay()->setTimezone(config('app.timezone'));
        $rangeEndApp = $toDate->copy()->endOfDay()->setTimezone(config('app.timezone'));
        $fromDateStr = $fromDate->toDateString();
        $toDateStr = $toDate->toDateString();

        $stockScope = (string) ($filters['stock_status'] ?? 'all'); // all | available | sold
        $includeInStockList = array_key_exists('include_in_stock_list', $filters)
            ? filter_var($filters['include_in_stock_list'], FILTER_VALIDATE_BOOLEAN)
            : true;

        // 1. Stock Added within the selected date range
        $addedItems = collect();
        if ($stockScope !== 'sold') {
            $addedItems = $isSilver
                ? $this->querySilverAdded($rangeStartApp, $rangeEndApp, $filters)
                : $this->queryGoldAdded($rangeStartApp, $rangeEndApp, $filters);
        }

        // 2. Stock Sold within the selected date range (non-cancelled invoices, keyed by invoice date)
        $soldItems = collect();
        if ($stockScope !== 'available') {
            $soldItems = $isSilver
                ? $this->querySilverSold($fromDateStr, $toDateStr, $filters)
                : $this->queryGoldSold($fromDateStr, $toDateStr, $filters);
        }

        // 3. Full Live Inventory Snapshot (How many items I have right now vs All-Time Sold)
        $liveInventory = $isSilver
            ? $this->querySilverFullInventory($filters)
            : $this->queryGoldFullInventory($filters);

        $inStockSnapshot = $liveInventory['in_stock_snapshot'];
        $overallSnapshot = $liveInventory['overall_snapshot'];
        $maxInStockRows = 1500;
        $inStockItemsTotalCount = count($liveInventory['in_stock_items']);
        $currentInStockItems = $includeInStockList
            ? array_slice($liveInventory['in_stock_items'], 0, $maxInStockRows)
            : [];
        $inStockItemsTruncated = $includeInStockList && $inStockItemsTotalCount > $maxInStockRows;

        // 4. Day-wise aggregation across every day in range
        $addedByDate = $addedItems->groupBy('day_key');
        $soldByDate = $soldItems->groupBy('day_key');

        $dailyRows = [];
        $dailySections = [];

        foreach (CarbonPeriod::create($fromDate, $toDate) as $day) {
            $dayKey = $day->toDateString();
            $dayAdded = $addedByDate->get($dayKey, collect());
            $daySold = $soldByDate->get($dayKey, collect());

            $addedCount = $dayAdded->count();
            $addedQty = (int) $dayAdded->sum('quantity');
            $addedGross = round((float) $dayAdded->sum('gross_weight'), 3);
            $addedNet = round((float) $dayAdded->sum('net_weight'), 3);

            $soldCount = $daySold->count();
            $soldQty = (int) $daySold->sum('quantity');
            $soldWeight = round((float) $daySold->sum('weight'), 3);
            $soldValue = round((float) $daySold->sum('final_price'), 2);

            $row = [
                'date_key' => $dayKey,
                'date_label' => $day->format('d M Y'),
                'day_name' => $day->format('D'),
                'added_count' => $addedCount,
                'added_qty' => $addedQty,
                'added_gross' => $addedGross,
                'added_net' => $addedNet,
                'sold_count' => $soldCount,
                'sold_qty' => $soldQty,
                'sold_weight' => $soldWeight,
                'sold_value' => $soldValue,
                'net_weight_delta' => round($addedNet - $soldWeight, 3),
            ];

            $dailyRows[] = $row;

            if ($addedCount > 0 || $soldCount > 0) {
                $dailySections[] = [
                    'meta' => $row,
                    'added' => $dayAdded->values()->all(),
                    'sold' => $daySold->values()->all(),
                ];
            }
        }

        // Order detailed day sections newest first
        $dailySections = array_reverse($dailySections);

        // 5. Complete Category-Wise Summary (Current In-Stock + All-Time Sold + Period Activity)
        $categoryMap = $liveInventory['category_map'];

        foreach ($addedItems as $item) {
            $cat = $item['category'] ?: 'Uncategorized';
            if (! isset($categoryMap[$cat])) {
                $categoryMap[$cat] = $this->emptyCategoryRow($cat);
            }
            $categoryMap[$cat]['period_added_count'] += 1;
            $categoryMap[$cat]['period_added_qty'] += (int) $item['quantity'];
            $categoryMap[$cat]['period_added_net'] += (float) $item['net_weight'];
        }

        foreach ($soldItems as $item) {
            $cat = $item['category'] ?: 'Uncategorized';
            if (! isset($categoryMap[$cat])) {
                $categoryMap[$cat] = $this->emptyCategoryRow($cat);
            }
            $categoryMap[$cat]['period_sold_count'] += 1;
            $categoryMap[$cat]['period_sold_qty'] += (int) $item['quantity'];
            $categoryMap[$cat]['period_sold_weight'] += (float) $item['weight'];
            $categoryMap[$cat]['period_sold_value'] += (float) $item['final_price'];
        }

        $categorySummary = collect($categoryMap)
            ->map(function (array $row) {
                $row['in_stock_gross'] = round($row['in_stock_gross'], 3);
                $row['in_stock_net'] = round($row['in_stock_net'], 3);
                $row['period_added_net'] = round($row['period_added_net'], 3);
                $row['period_sold_weight'] = round($row['period_sold_weight'], 3);
                $row['period_sold_value'] = round($row['period_sold_value'], 2);

                return $row;
            })
            ->sortByDesc(fn (array $row) => ($row['in_stock_count'] * 1000) + $row['period_sold_value'])
            ->values()
            ->all();

        // 6. Period Totals
        $totals = [
            'added_count' => $addedItems->count(),
            'added_qty' => (int) $addedItems->sum('quantity'),
            'added_gross' => round((float) $addedItems->sum('gross_weight'), 3),
            'added_net' => round((float) $addedItems->sum('net_weight'), 3),
            'sold_count' => $soldItems->count(),
            'sold_qty' => (int) $soldItems->sum('quantity'),
            'sold_weight' => round((float) $soldItems->sum('weight'), 3),
            'sold_value' => round((float) $soldItems->sum('final_price'), 2),
            'net_weight_delta' => round((float) $addedItems->sum('net_weight') - (float) $soldItems->sum('weight'), 3),
            'active_days' => count($dailySections),
            'total_days' => count($dailyRows),
        ];

        $business = BusinessSetting::first();

        return [
            'metal_type' => $isSilver ? 'SILVER' : 'GOLD',
            'is_silver' => $isSilver,
            'title' => $isSilver ? 'Silver Stock & Sales Report' : 'Gold Stock & Sales Report',
            'subtitle' => 'Complete In-Stock Inventory & Day-Wise Sales Register',
            'from_date' => $fromDateStr,
            'to_date' => $toDateStr,
            'date_range_label' => $fromDateStr === $toDateStr
                ? $fromDate->format('d M Y')
                : $fromDate->format('d M Y').' – '.$toDate->format('d M Y'),
            'generated_at' => Carbon::now(self::TIMEZONE)->format('d M Y, h:i A').' IST',
            'generated_by' => $generatedBy ?: 'System',
            'business' => [
                'store_name' => $business?->store_name ?: config('app.name', 'Maniratn Jewellers'),
                'address' => $business?->address,
                'phone' => $business?->phone,
                'gst_number' => $business?->gst_number,
            ],
            'filter_labels' => $this->resolveFilterLabels($filters, $isSilver),
            'totals' => $totals,
            'in_stock_snapshot' => $inStockSnapshot,
            'overall_snapshot' => $overallSnapshot,
            'daily_rows' => $dailyRows,
            'category_summary' => $categorySummary,
            'daily_sections' => $dailySections,
            'include_in_stock_list' => $includeInStockList,
            'current_in_stock_items' => $currentInStockItems,
            'in_stock_items_total' => $inStockItemsTotalCount,
            'in_stock_items_truncated' => $inStockItemsTruncated,
        ];
    }

    /**
     * Render and return the PDF HTTP response (download or inline preview).
     *
     * @param  'GOLD'|'SILVER'  $metalType
     * @param  array<string, mixed>  $filters
     */
    public function renderPdfResponse(string $metalType, array $filters, ?string $generatedBy = null, bool $inline = false): Response
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(120);

        $data = $this->buildData($metalType, $filters, $generatedBy);

        $fontDir = storage_path('fonts');
        try {
            File::ensureDirectoryExists($fontDir);
        } catch (\Throwable) {
            $fontDir = sys_get_temp_dir();
        }
        if (! is_writable($fontDir)) {
            $fontDir = sys_get_temp_dir();
        }

        $pdf = Pdf::loadView('reports.inventory-daywise-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('font_dir', $fontDir)
            ->setOption('font_cache', $fontDir)
            ->setOption('enable_font_subsetting', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $prefix = $data['is_silver'] ? 'silver-full-report' : 'gold-full-report';
        $dateSlug = $data['from_date'] === $data['to_date']
            ? $data['from_date']
            : "{$data['from_date']}-to-{$data['to_date']}";
        $filename = "{$prefix}-{$dateSlug}.pdf";

        return $inline ? $pdf->stream($filename) : $pdf->download($filename);
    }

    private function emptyCategoryRow(string $category): array
    {
        return [
            'category' => $category,
            'total_skus' => 0,
            'in_stock_count' => 0,
            'in_stock_qty' => 0,
            'in_stock_gross' => 0.0,
            'in_stock_net' => 0.0,
            'all_time_sold_count' => 0,
            'period_added_count' => 0,
            'period_added_qty' => 0,
            'period_added_net' => 0.0,
            'period_sold_count' => 0,
            'period_sold_qty' => 0,
            'period_sold_weight' => 0.0,
            'period_sold_value' => 0.0,
        ];
    }

    private function queryGoldFullInventory(array $filters): array
    {
        $query = Product::query()
            ->select(['id', 'barcode', 'name', 'category_id', 'purity_id', 'supplier_id', 'counter_id', 'gross_weight', 'net_weight', 'is_sold', 'created_at'])
            ->with(['category:id,name', 'purity:id,name', 'supplier:id,company_name', 'counter:id,name']);
        $this->applyCommonProductFilters($query, $filters, false);
        $all = $query->orderBy('category_id')->orderBy('barcode')->get();

        $inStock = $all->where('is_sold', false);
        $sold = $all->where('is_sold', true);

        $categoryMap = [];
        foreach ($all as $product) {
            $cat = $product->category?->name ?? 'Uncategorized';
            if (! isset($categoryMap[$cat])) {
                $categoryMap[$cat] = $this->emptyCategoryRow($cat);
            }
            $categoryMap[$cat]['total_skus'] += 1;
            if ($product->is_sold) {
                $categoryMap[$cat]['all_time_sold_count'] += 1;
            } else {
                $categoryMap[$cat]['in_stock_count'] += 1;
                $categoryMap[$cat]['in_stock_qty'] += 1;
                $categoryMap[$cat]['in_stock_gross'] += (float) ($product->gross_weight ?? 0);
                $categoryMap[$cat]['in_stock_net'] += (float) ($product->net_weight ?? 0);
            }
        }

        $inStockItems = $inStock->map(function (Product $product) {
            return [
                'barcode' => $product->barcode,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Uncategorized',
                'purity' => $product->purity?->name ?? '—',
                'pricing_mode' => null,
                'quantity' => 1,
                'counter' => $product->counter?->name ?? '—',
                'supplier' => $product->supplier?->company_name ?? '—',
                'gross_weight' => (float) ($product->gross_weight ?? 0),
                'net_weight' => (float) ($product->net_weight ?? 0),
                'added_date' => $product->created_at
                    ? Carbon::parse($product->created_at)->setTimezone(self::TIMEZONE)->format('d M Y')
                    : '—',
            ];
        })->values()->all();

        return [
            'in_stock_snapshot' => [
                'count' => $inStock->count(),
                'quantity' => $inStock->count(),
                'gross_weight' => round((float) $inStock->sum('gross_weight'), 3),
                'net_weight' => round((float) $inStock->sum('net_weight'), 3),
            ],
            'overall_snapshot' => [
                'total_skus' => $all->count(),
                'in_stock_count' => $inStock->count(),
                'sold_count' => $sold->count(),
                'sold_net_weight' => round((float) $sold->sum('net_weight'), 3),
            ],
            'category_map' => $categoryMap,
            'in_stock_items' => $inStockItems,
        ];
    }

    private function querySilverFullInventory(array $filters): array
    {
        $query = SilverProduct::query()
            ->select(['id', 'barcode', 'name', 'category_id', 'supplier_id', 'counter_id', 'pricing_mode', 'quantity', 'gross_weight', 'net_weight', 'is_sold', 'created_at'])
            ->with(['category:id,name', 'supplier:id,company_name', 'counter:id,name']);
        $this->applyCommonProductFilters($query, $filters, true);
        $all = $query->orderBy('category_id')->orderBy('barcode')->get();

        $inStock = $all->where('is_sold', false);
        $sold = $all->where('is_sold', true);

        $categoryMap = [];
        foreach ($all as $product) {
            $cat = $product->category?->name ?? 'Uncategorized';
            if (! isset($categoryMap[$cat])) {
                $categoryMap[$cat] = $this->emptyCategoryRow($cat);
            }
            $categoryMap[$cat]['total_skus'] += 1;
            if ($product->is_sold) {
                $categoryMap[$cat]['all_time_sold_count'] += 1;
            } else {
                $categoryMap[$cat]['in_stock_count'] += 1;
                $categoryMap[$cat]['in_stock_qty'] += max(1, (int) ($product->quantity ?? 1));
                $categoryMap[$cat]['in_stock_gross'] += (float) ($product->gross_weight ?? 0);
                $categoryMap[$cat]['in_stock_net'] += (float) ($product->net_weight ?? 0);
            }
        }

        $inStockItems = $inStock->map(function (SilverProduct $product) {
            return [
                'barcode' => $product->barcode,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Uncategorized',
                'purity' => null,
                'pricing_mode' => $product->pricing_mode ?? 'WEIGHT',
                'quantity' => max(1, (int) ($product->quantity ?? 1)),
                'counter' => $product->counter?->name ?? '—',
                'supplier' => $product->supplier?->company_name ?? '—',
                'gross_weight' => (float) ($product->gross_weight ?? 0),
                'net_weight' => (float) ($product->net_weight ?? 0),
                'added_date' => $product->created_at
                    ? Carbon::parse($product->created_at)->setTimezone(self::TIMEZONE)->format('d M Y')
                    : '—',
            ];
        })->values()->all();

        return [
            'in_stock_snapshot' => [
                'count' => $inStock->count(),
                'quantity' => (int) $inStock->sum('quantity'),
                'gross_weight' => round((float) $inStock->sum('gross_weight'), 3),
                'net_weight' => round((float) $inStock->sum('net_weight'), 3),
            ],
            'overall_snapshot' => [
                'total_skus' => $all->count(),
                'in_stock_count' => $inStock->count(),
                'sold_count' => $sold->count(),
                'sold_net_weight' => round((float) $sold->sum('net_weight'), 3),
            ],
            'category_map' => $categoryMap,
            'in_stock_items' => $inStockItems,
        ];
    }

    private function queryGoldAdded(Carbon $start, Carbon $end, array $filters): Collection
    {
        $query = Product::query()
            ->with(['category', 'purity', 'supplier', 'counter'])
            ->whereBetween('created_at', [$start, $end]);

        $this->applyCommonProductFilters($query, $filters, false);

        return $query->orderBy('created_at')->orderBy('id')->get()->map(function (Product $product) {
            return [
                'day_key' => Carbon::parse($product->created_at)->setTimezone(self::TIMEZONE)->toDateString(),
                'barcode' => $product->barcode,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Uncategorized',
                'purity' => $product->purity?->name ?? '—',
                'pricing_mode' => null,
                'quantity' => 1,
                'counter' => $product->counter?->name ?? '—',
                'supplier' => $product->supplier?->company_name ?? '—',
                'gross_weight' => (float) ($product->gross_weight ?? 0),
                'net_weight' => (float) ($product->net_weight ?? 0),
                'is_sold' => (bool) $product->is_sold,
            ];
        });
    }

    private function querySilverAdded(Carbon $start, Carbon $end, array $filters): Collection
    {
        $query = SilverProduct::query()
            ->with(['category', 'supplier', 'counter'])
            ->whereBetween('created_at', [$start, $end]);

        $this->applyCommonProductFilters($query, $filters, true);

        return $query->orderBy('created_at')->orderBy('id')->get()->map(function (SilverProduct $product) {
            return [
                'day_key' => Carbon::parse($product->created_at)->setTimezone(self::TIMEZONE)->toDateString(),
                'barcode' => $product->barcode,
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Uncategorized',
                'purity' => null,
                'pricing_mode' => $product->pricing_mode ?? 'WEIGHT',
                'quantity' => max(1, (int) ($product->quantity ?? 1)),
                'counter' => $product->counter?->name ?? '—',
                'supplier' => $product->supplier?->company_name ?? '—',
                'gross_weight' => (float) ($product->gross_weight ?? 0),
                'net_weight' => (float) ($product->net_weight ?? 0),
                'is_sold' => (bool) $product->is_sold,
            ];
        });
    }

    private function queryGoldSold(string $fromDateStr, string $toDateStr, array $filters): Collection
    {
        $query = InvoiceItem::query()
            ->with(['invoice.customer', 'product.category', 'product.purity', 'product.counter', 'product.supplier'])
            ->whereNotNull('product_id')
            ->whereHas('invoice', function ($invoiceQuery) use ($fromDateStr, $toDateStr) {
                $invoiceQuery->where('status', '!=', 'CANCELLED')
                    ->whereDate('date', '>=', $fromDateStr)
                    ->whereDate('date', '<=', $toDateStr);
            })
            ->whereHas('product', function ($productQuery) use ($filters) {
                $this->applyCommonProductFilters($productQuery, $filters, false);
            });

        return $query->get()->map(function (InvoiceItem $item) {
            $invoice = $item->invoice;
            if (! $invoice) {
                return null;
            }
            $product = $item->product;

            return [
                'day_key' => $invoice->date
                    ? Carbon::parse($invoice->date)->toDateString()
                    : Carbon::parse($invoice->created_at)->setTimezone(self::TIMEZONE)->toDateString(),
                'invoice_number' => $invoice->invoice_number ?? '—',
                'customer_name' => $invoice->customer?->name ?? 'Walk-in',
                'barcode' => $product?->barcode ?? '—',
                'name' => $product?->name ?? $item->description ?? 'Gold Item',
                'category' => $product?->category?->name ?? $item->category ?? 'Uncategorized',
                'purity' => $product?->purity?->name ?? $item->purity ?? '—',
                'quantity' => max(1, (int) ($item->quantity ?? 1)),
                'weight' => (float) ($item->net_weight > 0 ? $item->net_weight : ($item->weight ?: ($product?->net_weight ?? 0))),
                'rate' => (float) ($item->rate ?? 0),
                'final_price' => (float) ($item->final_price ?? $item->total_price ?? 0),
            ];
        })->filter()->sortBy(['day_key', 'invoice_number'])->values();
    }

    private function querySilverSold(string $fromDateStr, string $toDateStr, array $filters): Collection
    {
        $query = InvoiceItem::query()
            ->with(['invoice.customer', 'silverProduct.category', 'silverProduct.counter', 'silverProduct.supplier'])
            ->whereNotNull('silver_product_id')
            ->whereHas('invoice', function ($invoiceQuery) use ($fromDateStr, $toDateStr) {
                $invoiceQuery->where('status', '!=', 'CANCELLED')
                    ->whereDate('date', '>=', $fromDateStr)
                    ->whereDate('date', '<=', $toDateStr);
            })
            ->whereHas('silverProduct', function ($productQuery) use ($filters) {
                $this->applyCommonProductFilters($productQuery, $filters, true);
            });

        return $query->get()->map(function (InvoiceItem $item) {
            $invoice = $item->invoice;
            if (! $invoice) {
                return null;
            }
            $product = $item->silverProduct;

            return [
                'day_key' => $invoice->date
                    ? Carbon::parse($invoice->date)->toDateString()
                    : Carbon::parse($invoice->created_at)->setTimezone(self::TIMEZONE)->toDateString(),
                'invoice_number' => $invoice->invoice_number ?? '—',
                'customer_name' => $invoice->customer?->name ?? 'Walk-in',
                'barcode' => $product?->barcode ?? '—',
                'name' => $product?->name ?? $item->description ?? 'Silver Item',
                'category' => $product?->category?->name ?? $item->category ?? 'Uncategorized',
                'pricing_mode' => $product?->pricing_mode ?? 'WEIGHT',
                'quantity' => max(1, (int) ($item->quantity ?? 1)),
                'weight' => (float) ($item->net_weight > 0 ? $item->net_weight : ($item->weight ?: ($product?->net_weight ?? 0))),
                'rate' => (float) ($item->rate ?? 0),
                'final_price' => (float) ($item->final_price ?? $item->total_price ?? 0),
            ];
        })->filter()->sortBy(['day_key', 'invoice_number'])->values();
    }

    private function applyCommonProductFilters($query, array $filters, bool $isSilver): void
    {
        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', (int) $filters['supplier_id']);
        }

        if (! empty($filters['counter_id'])) {
            $query->where('counter_id', (int) $filters['counter_id']);
        }

        if (! $isSilver && ! empty($filters['purity_id'])) {
            $query->where('purity_id', (int) $filters['purity_id']);
        }

        if ($isSilver && ! empty($filters['pricing_mode'])) {
            $query->where('pricing_mode', (string) $filters['pricing_mode']);
        }
    }

    private function resolveFilterLabels(array $filters, bool $isSilver): array
    {
        $labels = [];

        $scope = (string) ($filters['stock_status'] ?? 'all');
        if ($scope === 'available') {
            $labels[] = 'Period Scope: Stock Added';
        } elseif ($scope === 'sold') {
            $labels[] = 'Period Scope: Sold Only';
        } else {
            $labels[] = 'Full Stock & Day-Wise Sales';
        }

        if (! empty($filters['category_id'])) {
            $name = Category::whereKey((int) $filters['category_id'])->value('name');
            if ($name) {
                $labels[] = "Category: {$name}";
            }
        }

        if (! empty($filters['counter_id'])) {
            $name = Counter::whereKey((int) $filters['counter_id'])->value('name');
            if ($name) {
                $labels[] = "Counter: {$name}";
            }
        }

        if (! empty($filters['supplier_id'])) {
            $name = Supplier::whereKey((int) $filters['supplier_id'])->value('company_name');
            if ($name) {
                $labels[] = "Supplier: {$name}";
            }
        }

        if (! $isSilver && ! empty($filters['purity_id'])) {
            $name = Purity::whereKey((int) $filters['purity_id'])->value('name');
            if ($name) {
                $labels[] = "Purity: {$name}";
            }
        }

        if ($isSilver && ! empty($filters['pricing_mode'])) {
            $labels[] = 'Pricing: '.strtoupper((string) $filters['pricing_mode']);
        }

        return $labels;
    }
}
