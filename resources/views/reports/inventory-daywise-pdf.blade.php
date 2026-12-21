<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — {{ $date_range_label }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 13mm 11mm 15mm 11mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 8.6pt;
            line-height: 1.42;
            color: #1c3633;
            margin: 0;
            padding: 0;
            background: #ffffff;
        }

        /* Executive Dark-Ink Brand Header Card */
        .hero-card {
            background: #1c3633;
            color: #ffffff;
            border-radius: 8px;
            padding: 13px 16px;
            border-bottom: 3px solid {{ $is_silver ? '#4a8b80' : '#c08f34' }};
            margin-bottom: 12px;
        }

        .hero-table {
            width: 100%;
            border-collapse: collapse;
        }

        .hero-table td {
            vertical-align: top;
        }

        .brand-eyebrow {
            font-size: 6.8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: {{ $is_silver ? '#9bc5bd' : '#e5c278' }};
            margin: 0 0 3px 0;
        }

        .store-name {
            font-size: 14.5pt;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 4px 0;
            letter-spacing: -0.01em;
        }

        .store-meta {
            font-size: 7.3pt;
            color: #c4ddd8;
            margin: 0;
            line-height: 1.45;
        }

        .report-title {
            font-size: 11.5pt;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 3px 0;
        }

        .period-pill {
            display: inline-block;
            background: {{ $is_silver ? '#356f66' : '#c08f34' }};
            color: #ffffff;
            border-radius: 99px;
            padding: 2.5px 9px;
            font-size: 7.5pt;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .gen-meta {
            font-size: 6.9pt;
            color: #b6cbc7;
            margin: 2px 0 0 0;
        }

        /* Active Filter Bar */
        .filters-bar {
            background: #f5f8f7;
            border: 1px solid #dfe7e5;
            border-radius: 6px;
            padding: 5.5px 9px;
            margin-bottom: 12px;
            font-size: 7.3pt;
            color: #345853;
        }

        .filter-pill {
            display: inline-block;
            background: #ffffff;
            border: 1px solid #cbd8d5;
            border-radius: 99px;
            padding: 1.5px 7px;
            margin-right: 4px;
            font-weight: 600;
            color: #1c3633;
        }

        /* 4-Card Executive KPI Strip */
        .kpi-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 7px 0;
            margin: 0 -7px 14px -7px;
        }

        .kpi-card {
            width: 25%;
            background: #ffffff;
            border: 1px solid #dfe7e5;
            border-radius: 7px;
            padding: 9px 10px;
            vertical-align: top;
        }

        .kpi-card--have {
            border-left: 3.5px solid #4a8b80;
            background: #f9fcfb;
        }

        .kpi-card--sold {
            border-left: 3.5px solid #10b981;
            background: #f7fcfa;
        }

        .kpi-card--added {
            border-left: 3.5px solid #c08f34;
            background: #fdfbf6;
        }

        .kpi-card--catalog {
            border-left: 3.5px solid #1c3633;
            background: #f8faf9;
        }

        .kpi-label {
            font-size: 6.6pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #5c7571;
            margin-bottom: 4px;
        }

        .kpi-value {
            font-size: 13pt;
            font-weight: 700;
            color: #1c3633;
            line-height: 1.15;
            margin-bottom: 4px;
        }

        .kpi-value--emerald {
            color: #047857;
        }

        .kpi-value--gold {
            color: #9a6f1f;
        }

        .kpi-sub {
            font-size: 7pt;
            color: #5c7571;
            line-height: 1.4;
        }

        .kpi-sub strong {
            color: #1c3633;
        }

        /* Clean Section Headings */
        .section-bar {
            margin: 15px 0 7px 0;
            padding: 0 0 4px 8px;
            border-left: 3px solid {{ $is_silver ? '#4a8b80' : '#c08f34' }};
            border-bottom: 1px solid #dfe7e5;
            page-break-after: avoid;
        }

        .section-title {
            font-size: 9.6pt;
            font-weight: 700;
            color: #1c3633;
            margin: 0;
        }

        .section-sub {
            font-size: 7.1pt;
            color: #5c7571;
            margin: 1px 0 0 0;
        }

        /* Clinical Horizontal-Hairline Tables (border-collapse: separate avoids DomPDF O(N^2) cellmap memory blowup) */
        table.clean-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 10px;
            font-size: 7.7pt;
            border: 1px solid #dfe7e5;
        }

        table.clean-table.chunked-table {
            margin-bottom: 0;
            border-bottom: 0;
        }

        table.clean-table.chunked-table--last {
            margin-bottom: 10px;
            border-bottom: 1px solid #dfe7e5;
        }

        table.clean-table thead {
            display: table-header-group;
        }

        table.clean-table tr {
            page-break-inside: avoid;
        }

        table.clean-table th {
            background: #f2f7f6;
            color: #345853;
            font-size: 6.7pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 6.5px 7px;
            text-align: left;
            border-bottom: 1px solid #cbd8d5;
        }

        table.clean-table td {
            padding: 6px 7px;
            border-bottom: 1px solid #edf2f0;
            color: #1c3633;
            vertical-align: top;
        }

        table.clean-table tbody tr:last-child td {
            border-bottom: 0;
        }

        table.clean-table tfoot td {
            background: #f5f8f7;
            font-weight: 700;
            border-top: 1.5px solid #cbd8d5;
            color: #1c3633;
            padding: 6.5px 7px;
        }

        .num {
            text-align: right !important;
            white-space: nowrap;
        }

        .center {
            text-align: center !important;
        }

        .muted {
            color: #5c7571;
        }

        .small-sub {
            font-size: 6.8pt;
            color: #5c7571;
        }

        .text-emerald {
            color: #047857;
            font-weight: 700;
        }

        .text-teal {
            color: #356f66;
            font-weight: 700;
        }

        .text-gold {
            color: #9a6f1f;
            font-weight: 700;
        }

        .text-rose {
            color: #b91c1c;
            font-weight: 700;
        }

        .code-pill {
            display: inline-block;
            background: #f2f7f6;
            border: 1px solid #d5e2df;
            border-radius: 4px;
            padding: 1px 5px;
            font-size: 7.1pt;
            font-weight: 700;
            color: #1c3633;
        }

        .badge {
            display: inline-block;
            border-radius: 99px;
            padding: 1.5px 6px;
            font-size: 6.5pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .badge-stock {
            background: #e6f7f0;
            color: #047857;
            border: 1px solid #a7e3cb;
        }

        .badge-sold {
            background: #fdecec;
            color: #b91c1c;
            border: 1px solid #f5bcbc;
        }

        /* Day Register Group */
        .day-group {
            margin-top: 11px;
        }

        .day-header {
            background: #eef4f3;
            border: 1px solid #cbd8d5;
            border-bottom: 0;
            padding: 6px 9px;
            font-size: 8.2pt;
            font-weight: 700;
            color: #1c3633;
            page-break-after: avoid;
        }

        .day-header-right {
            float: right;
            font-size: 7.3pt;
            font-weight: 600;
            color: #345853;
        }

        .sub-strip {
            background: #ffffff;
            border-left: 3px solid #10b981;
            border-right: 1px solid #dfe7e5;
            border-top: 1px solid #dfe7e5;
            padding: 4px 8px;
            font-size: 7.1pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #047857;
            page-break-after: avoid;
        }

        .sub-strip--added {
            border-left-color: #4a8b80;
            color: #356f66;
        }

        .empty-state {
            border: 1px dashed #cbd8d5;
            border-radius: 6px;
            padding: 14px;
            text-align: center;
            color: #5c7571;
            font-size: 8pt;
            background: #fafcfb;
        }

        .page-break {
            page-break-before: always;
        }

        .footer-disclaimer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #dfe7e5;
            font-size: 6.9pt;
            color: #5c7571;
        }
    </style>
</head>
<body>
    @php
        $fmtMoney = fn ($v) => '₹' . number_format((float) ($v ?? 0), 0, '.', ',');
        $fmtWt = fn ($v) => number_format((float) ($v ?? 0), 3, '.', ',') . ' g';
    @endphp

    <!-- 1. BRAND HEADER CARD -->
    <div class="hero-card">
        <table class="hero-table">
            <tr>
                <td style="width: 55%;">
                    <p class="brand-eyebrow">{{ $is_silver ? 'Silver Inventory Audit' : 'Gold Inventory Audit' }}</p>
                    <p class="store-name">{{ $business['store_name'] }}</p>
                    <p class="store-meta">
                        @if(!empty($business['address'])){{ $business['address'] }}<br>@endif
                        @if(!empty($business['phone']))Ph: {{ $business['phone'] }}@endif
                        @if(!empty($business['phone']) && !empty($business['gst_number'])) &nbsp;&bull;&nbsp; @endif
                        @if(!empty($business['gst_number']))GSTIN: {{ $business['gst_number'] }}@endif
                    </p>
                </td>
                <td style="width: 45%; text-align: right;">
                    <span class="period-pill">{{ $date_range_label }}</span>
                    <p class="report-title">{{ $title }}</p>
                    <p class="gen-meta">{{ $subtitle }}</p>
                    <p class="gen-meta">Generated {{ $generated_at }} &bull; {{ $generated_by }}</p>
                </td>
            </tr>
        </table>
    </div>

    <!-- ACTIVE FILTERS -->
    @if(!empty($filter_labels))
        <div class="filters-bar">
            <strong style="margin-right: 5px;">Active Scope:</strong>
            @foreach($filter_labels as $label)
                <span class="filter-pill">{{ $label }}</span>
            @endforeach
        </div>
    @endif

    <!-- 2. EXECUTIVE KPI STRIP: HOW MANY I HAVE vs HOW MANY SOLD -->
    <table class="kpi-grid">
        <tr>
            <td class="kpi-card kpi-card--have">
                <div class="kpi-label">In Stock (I Have Now)</div>
                <div class="kpi-value">{{ $in_stock_snapshot['count'] }} {{ $in_stock_snapshot['count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Net Wt: <strong>{{ $fmtWt($in_stock_snapshot['net_weight']) }}</strong><br>
                    Gross Wt: {{ $fmtWt($in_stock_snapshot['gross_weight']) }}
                    @if($is_silver)<br>Total Qty: <strong>{{ $in_stock_snapshot['quantity'] }} pcs</strong>@endif
                </div>
            </td>

            <td class="kpi-card kpi-card--sold">
                <div class="kpi-label">Sold (Selected Period)</div>
                <div class="kpi-value kpi-value--emerald">{{ $totals['sold_count'] }} {{ $totals['sold_count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Sales: <strong class="text-emerald">{{ $fmtMoney($totals['sold_value']) }}</strong><br>
                    Sold Wt: <strong>{{ $fmtWt($totals['sold_weight']) }}</strong>
                    @if($is_silver)<br>Sold Qty: <strong>{{ $totals['sold_qty'] }} pcs</strong>@endif
                </div>
            </td>

            <td class="kpi-card kpi-card--added">
                <div class="kpi-label">Added (Selected Period)</div>
                <div class="kpi-value kpi-value--gold">{{ $totals['added_count'] }} {{ $totals['added_count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Net Wt: <strong>{{ $fmtWt($totals['added_net']) }}</strong><br>
                    Gross Wt: {{ $fmtWt($totals['added_gross']) }}
                    @if($is_silver)<br>Added Qty: <strong>{{ $totals['added_qty'] }} pcs</strong>@endif
                </div>
            </td>

            <td class="kpi-card kpi-card--catalog">
                <div class="kpi-label">All-Time Catalog Position</div>
                <div class="kpi-value">{{ $overall_snapshot['total_skus'] }} Total</div>
                <div class="kpi-sub">
                    In Hand: <strong class="text-teal">{{ $overall_snapshot['in_stock_count'] }}</strong><br>
                    All-Time Sold: <strong>{{ $overall_snapshot['sold_count'] }}</strong><br>
                    Sold Wt: {{ $fmtWt($overall_snapshot['sold_net_weight']) }}
                </div>
            </td>
        </tr>
    </table>

    <!-- 3. CATEGORY-WISE FULL STOCK & PERIOD SALES -->
    @if(!empty($category_summary))
        <div class="section-bar">
            <p class="section-title">Category-Wise Stock Position &amp; Sales</p>
            <p class="section-sub">Current items in hand vs. sold items across every {{ $is_silver ? 'silver' : 'gold' }} category</p>
        </div>

        <table class="clean-table">
            <thead>
                <tr>
                    <th style="width: 24%;">Category</th>
                    <th class="num">In Stock (Have)</th>
                    @if($is_silver)<th class="num">In-Stock Qty</th>@endif
                    <th class="num">In-Stock Net Wt</th>
                    <th class="num">Sold (Period)</th>
                    <th class="num">Sold Wt (Period)</th>
                    <th class="num">Period Sales</th>
                    <th class="num">All-Time Sold</th>
                </tr>
            </thead>
            <tbody>
                @foreach($category_summary as $cat)
                    <tr>
                        <td><strong>{{ $cat['category'] }}</strong></td>
                        <td class="num text-teal">{{ $cat['in_stock_count'] }}</td>
                        @if($is_silver)<td class="num">{{ $cat['in_stock_qty'] }}</td>@endif
                        <td class="num">{{ $fmtWt($cat['in_stock_net']) }}</td>
                        <td class="num {{ $cat['period_sold_count'] > 0 ? 'text-emerald' : 'muted' }}">{{ $cat['period_sold_count'] }}</td>
                        <td class="num">{{ $fmtWt($cat['period_sold_weight']) }}</td>
                        <td class="num {{ $cat['period_sold_value'] > 0 ? 'text-emerald' : 'muted' }}">{{ $fmtMoney($cat['period_sold_value']) }}</td>
                        <td class="num muted">{{ $cat['all_time_sold_count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total ({{ count($category_summary) }} Categories)</td>
                    <td class="num">{{ $in_stock_snapshot['count'] }}</td>
                    @if($is_silver)<td class="num">{{ $in_stock_snapshot['quantity'] }}</td>@endif
                    <td class="num">{{ $fmtWt($in_stock_snapshot['net_weight']) }}</td>
                    <td class="num">{{ $totals['sold_count'] }}</td>
                    <td class="num">{{ $fmtWt($totals['sold_weight']) }}</td>
                    <td class="num">{{ $fmtMoney($totals['sold_value']) }}</td>
                    <td class="num">{{ $overall_snapshot['sold_count'] }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <!-- 4. DAY-WISE SUMMARY TABLE -->
    <div class="section-bar">
        <p class="section-title">Day-Wise Sales &amp; Stock Movement</p>
        <p class="section-sub">Daily breakdown for {{ $date_range_label }} ({{ $totals['active_days'] }} active of {{ $totals['total_days'] }} {{ $totals['total_days'] === 1 ? 'day' : 'days' }})</p>
    </div>

    <table class="clean-table">
        <thead>
            <tr>
                <th>Date</th>
                <th class="num">Added</th>
                @if($is_silver)<th class="num">Added Qty</th>@endif
                <th class="num">Added Net Wt</th>
                <th class="num">Sold</th>
                <th class="num">Sold Wt</th>
                <th class="num">Sales Value</th>
            </tr>
        </thead>
        <tbody>
            @foreach($daily_rows as $row)
                @php $quiet = $row['added_count'] === 0 && $row['sold_count'] === 0; @endphp
                <tr @if($quiet) style="color: #8aa5a0;" @endif>
                    <td><strong>{{ $row['date_label'] }}</strong> <span class="small-sub">({{ $row['day_name'] }})</span></td>
                    <td class="num">{{ $row['added_count'] }}</td>
                    @if($is_silver)<td class="num">{{ $row['added_qty'] }}</td>@endif
                    <td class="num">{{ $fmtWt($row['added_net']) }}</td>
                    <td class="num {{ $row['sold_count'] > 0 ? 'text-emerald' : '' }}">{{ $row['sold_count'] }}</td>
                    <td class="num">{{ $fmtWt($row['sold_weight']) }}</td>
                    <td class="num {{ $row['sold_value'] > 0 ? 'text-emerald' : 'muted' }}">{{ $fmtMoney($row['sold_value']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td>Period Total</td>
                <td class="num">{{ $totals['added_count'] }}</td>
                @if($is_silver)<td class="num">{{ $totals['added_qty'] }}</td>@endif
                <td class="num">{{ $fmtWt($totals['added_net']) }}</td>
                <td class="num">{{ $totals['sold_count'] }}</td>
                <td class="num">{{ $fmtWt($totals['sold_weight']) }}</td>
                <td class="num">{{ $fmtMoney($totals['sold_value']) }}</td>
            </tr>
        </tfoot>
    </table>

    <!-- 5. DAY-WISE SOLD & ADDED ITEM REGISTER -->
    <div class="section-bar">
        <p class="section-title">Day-Wise Detailed Register (Sold &amp; Added)</p>
        <p class="section-sub">Itemized breakdown for every active day in {{ $date_range_label }}</p>
    </div>

    @if(empty($daily_sections))
        <div class="empty-state">
            No {{ $is_silver ? 'silver' : 'gold' }} stock additions or sales occurred between <strong>{{ $date_range_label }}</strong> for the selected filters.
        </div>
    @else
        @foreach($daily_sections as $section)
            @php $m = $section['meta']; @endphp
            <div class="day-group">
                <div class="day-header">
                    {{ $m['date_label'] }} ({{ $m['day_name'] }})
                    <span class="day-header-right">
                        Sold: {{ $m['sold_count'] }} ({{ $fmtMoney($m['sold_value']) }}) &nbsp;&bull;&nbsp; Added: {{ $m['added_count'] }} ({{ $fmtWt($m['added_net']) }})
                    </span>
                </div>

                @if(!empty($section['sold']))
                    <div class="sub-strip">Items Sold ({{ count($section['sold']) }})</div>
                    <table class="clean-table" style="margin-bottom: 6px;">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Invoice #</th>
                                <th style="width: 12%;">Barcode</th>
                                <th style="width: 24%;">Item &amp; Category</th>
                                <th style="width: 18%;">Customer</th>
                                <th class="num" style="width: 11%;">{{ $is_silver ? 'Qty / Wt' : 'Sold Wt' }}</th>
                                <th class="num" style="width: 9%;">Rate</th>
                                <th class="num" style="width: 11%;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['sold'] as $sale)
                                <tr>
                                    <td><span class="code-pill">{{ $sale['invoice_number'] }}</span></td>
                                    <td>{{ $sale['barcode'] }}</td>
                                    <td>
                                        <strong>{{ $sale['name'] }}</strong><br>
                                        <span class="small-sub">{{ $sale['category'] }}@if(!$is_silver && !empty($sale['purity'])) &bull; {{ $sale['purity'] }}@endif</span>
                                    </td>
                                    <td>{{ $sale['customer_name'] }}</td>
                                    <td class="num">
                                        @if($is_silver)
                                            {{ $sale['quantity'] }} pc<br>
                                            <span class="small-sub">{{ $fmtWt($sale['weight']) }}</span>
                                        @else
                                            {{ $fmtWt($sale['weight']) }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $fmtMoney($sale['rate']) }}</td>
                                    <td class="num text-emerald">{{ $fmtMoney($sale['final_price']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if(!empty($section['added']))
                    <div class="sub-strip sub-strip--added">New Stock Added ({{ count($section['added']) }})</div>
                    <table class="clean-table">
                        <thead>
                            <tr>
                                <th style="width: 13%;">Barcode</th>
                                <th style="width: 25%;">Item &amp; Category</th>
                                <th style="width: 12%;">{{ $is_silver ? 'Mode / Qty' : 'Purity' }}</th>
                                <th style="width: 14%;">Counter</th>
                                <th style="width: 14%;">Supplier</th>
                                <th class="num" style="width: 12%;">Gross / Net</th>
                                <th class="center" style="width: 10%;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($section['added'] as $item)
                                <tr>
                                    <td><span class="code-pill">{{ $item['barcode'] }}</span></td>
                                    <td>
                                        <strong>{{ $item['name'] }}</strong><br>
                                        <span class="small-sub">{{ $item['category'] }}</span>
                                    </td>
                                    <td>
                                        @if($is_silver)
                                            {{ $item['pricing_mode'] }} &bull; {{ $item['quantity'] }} pc
                                        @else
                                            {{ $item['purity'] }}
                                        @endif
                                    </td>
                                    <td>{{ $item['counter'] }}</td>
                                    <td>{{ $item['supplier'] }}</td>
                                    <td class="num">
                                        {{ $fmtWt($item['gross_weight']) }}<br>
                                        <span class="small-sub">Net {{ $fmtWt($item['net_weight']) }}</span>
                                    </td>
                                    <td class="center">
                                        <span class="badge {{ $item['is_sold'] ? 'badge-sold' : 'badge-stock' }}">
                                            {{ $item['is_sold'] ? 'Sold' : 'In Stock' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endforeach
    @endif

    <!-- 6. COMPLETE CURRENT IN-STOCK (ITEMS I HAVE NOW) REGISTER -->
    @if($include_in_stock_list)
        <div class="section-bar">
            <p class="section-title">Current In-Stock Inventory Register ({{ $in_stock_items_total ?? count($current_in_stock_items) }} {{ ($in_stock_items_total ?? count($current_in_stock_items)) === 1 ? 'Item' : 'Items' }} Available)</p>
            <p class="section-sub">
                @if(!empty($in_stock_items_truncated))
                    Showing first {{ count($current_in_stock_items) }} of {{ $in_stock_items_total }} unsold {{ $is_silver ? 'silver' : 'gold' }} items (KPI &amp; category totals above include all {{ $in_stock_items_total }} items; filter by Category or Counter for specific sections)
                @else
                    Complete list of unsold {{ $is_silver ? 'silver' : 'gold' }} items currently in hand
                @endif
            </p>
        </div>

        @if(empty($current_in_stock_items))
            <div class="empty-state">
                No unsold {{ $is_silver ? 'silver' : 'gold' }} items currently in stock for the selected filters.
            </div>
        @else
            @php
                $stockChunks = array_chunk($current_in_stock_items, 40, true);
                $totalStockChunks = count($stockChunks);
            @endphp
            @foreach($stockChunks as $chunkIdx => $chunk)
                @php
                    $isFirstChunk = $chunkIdx === 0;
                    $isLastChunk = $chunkIdx === ($totalStockChunks - 1);
                @endphp
                <table class="clean-table chunked-table {{ $isLastChunk ? 'chunked-table--last' : '' }}" @if(!$isFirstChunk) style="border-top: 0;" @endif>
                    @if($isFirstChunk)
                        <thead>
                            <tr>
                                <th style="width: 5%;">#</th>
                                <th style="width: 12%;">Barcode</th>
                                <th style="width: 24%;">Item &amp; Category</th>
                                <th style="width: 12%;">{{ $is_silver ? 'Mode / Qty' : 'Purity' }}</th>
                                <th style="width: 13%;">Counter</th>
                                <th style="width: 13%;">Supplier</th>
                                <th class="num" style="width: 11%;">Gross / Net</th>
                                <th class="num" style="width: 10%;">Added On</th>
                            </tr>
                        </thead>
                    @endif
                    <tbody>
                        @foreach($chunk as $index => $stock)
                            <tr>
                                <td class="muted" style="width: 5%;">{{ $index + 1 }}</td>
                                <td style="width: 12%; font-weight: 700;">{{ $stock['barcode'] }}</td>
                                <td style="width: 24%;"><strong>{{ $stock['name'] }}</strong> &middot; {{ $stock['category'] }}</td>
                                <td style="width: 12%;">{{ $is_silver ? ($stock['pricing_mode'] . ' · ' . $stock['quantity'] . ' pc') : $stock['purity'] }}</td>
                                <td style="width: 13%;">{{ $stock['counter'] }}</td>
                                <td style="width: 13%;">{{ $stock['supplier'] }}</td>
                                <td class="num" style="width: 11%;">{{ $fmtWt($stock['gross_weight']) }} / {{ $fmtWt($stock['net_weight']) }}</td>
                                <td class="num muted" style="width: 10%;">{{ $stock['added_date'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if($isLastChunk)
                        <tfoot>
                            <tr>
                                <td colspan="6">Total In-Stock Available ({{ $in_stock_snapshot['count'] }} Items @if($is_silver)&bull; {{ $in_stock_snapshot['quantity'] }} pcs @endif)</td>
                                <td class="num">{{ $fmtWt($in_stock_snapshot['gross_weight']) }} / {{ $fmtWt($in_stock_snapshot['net_weight']) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @endforeach
        @endif
    @endif

    <div class="footer-disclaimer">
        {{ $business['store_name'] }} &bull; Computer-generated {{ strtolower($metal_type) }} stock &amp; sales report &bull; Voided invoices are automatically excluded from sold counts and sales revenue.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("DejaVu Sans", "normal");
            $pdf->page_text(500, 818, "Page {PAGE_NUM} of {PAGE_COUNT}", $font, 7.3, [0.36, 0.46, 0.44]);
        }
    </script>
</body>
</html>
