<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — {{ $date_range_label }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        @page {
            size: A4 portrait;
            margin: 12mm 10mm 14mm 10mm;
        }

        :root {
            --ink: #1c3633;
            --ink-soft: #345853;
            --ink-muted: #5c7571;
            --teal: #4a8b80;
            --teal-dark: #356f66;
            --gold: #c08f34;
            --gold-dark: #9a6f1f;
            --emerald: #047857;
            --rose: #b91c1c;
            --border: #dfe7e5;
            --border-strong: #cbd8d5;
            --surface: #ffffff;
            --surface-muted: #f5f8f7;
            --accent: {{ $is_silver ? '#4a8b80' : '#c08f34' }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            font-size: 13px;
            line-height: 1.48;
            color: var(--ink);
            margin: 0;
            padding: 20px 16px 40px;
            background: linear-gradient(180deg, #f3f7f6 0%, #e9f1ef 100%);
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* Screen-only Action Toolbar */
        .toolbar {
            max-width: 920px;
            margin: 0 auto 14px;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid var(--border-strong);
            background: var(--surface);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .toolbar-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .toolbar-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
        }

        .toolbar-sub {
            font-size: 12px;
            color: var(--ink-muted);
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 36px;
            padding: 0 15px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 140ms ease, border-color 140ms ease, color 140ms ease;
            text-decoration: none;
        }

        .btn-primary {
            border: 1px solid var(--ink);
            background: var(--ink);
            color: #ffffff;
        }

        .btn-primary:hover {
            background: var(--teal-dark);
            border-color: var(--teal-dark);
        }

        .btn-secondary {
            border: 1px solid var(--border-strong);
            background: var(--surface);
            color: var(--ink-soft);
        }

        .btn-secondary:hover {
            background: var(--surface-muted);
            color: var(--ink);
        }

        /* Printable A4 Sheet */
        .sheet {
            max-width: 920px;
            margin: 0 auto;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 26px 28px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
        }

        /* Brand Header Card */
        .hero-card {
            background: var(--ink);
            color: #ffffff;
            border-radius: 10px;
            padding: 16px 20px;
            border-bottom: 4px solid var(--accent);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 14px;
        }

        .brand-eyebrow {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: {{ $is_silver ? '#9bc5bd' : '#e5c278' }};
            margin: 0 0 4px;
        }

        .store-name {
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #ffffff;
            margin: 0 0 4px;
        }

        .store-meta {
            font-size: 11.5px;
            color: #c4ddd8;
            margin: 0;
            line-height: 1.5;
        }

        .hero-right {
            text-align: right;
            flex-shrink: 0;
        }

        .period-pill {
            display: inline-block;
            background: {{ $is_silver ? '#356f66' : '#c08f34' }};
            color: #ffffff;
            border-radius: 9999px;
            padding: 3px 11px;
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .report-title {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin: 0 0 3px;
        }

        .gen-meta {
            font-size: 11px;
            color: #b6cbc7;
            margin: 2px 0 0;
        }

        /* Active Filters Strip */
        .filters-bar {
            background: var(--surface-muted);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 14px;
            font-size: 11.5px;
            color: var(--ink-soft);
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .filter-pill {
            display: inline-block;
            background: #ffffff;
            border: 1px solid var(--border-strong);
            border-radius: 9999px;
            padding: 2px 9px;
            font-weight: 600;
            color: var(--ink);
            font-size: 11px;
        }

        /* 4-Card KPI Strip */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 18px;
        }

        .kpi-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 12px 14px;
        }

        .kpi-card--have {
            border-left: 3.5px solid var(--teal);
            background: #f9fcfb;
        }

        .kpi-card--sold {
            border-left: 3.5px solid #10b981;
            background: #f7fcfa;
        }

        .kpi-card--added {
            border-left: 3.5px solid var(--gold);
            background: #fdfbf6;
        }

        .kpi-card--catalog {
            border-left: 3.5px solid var(--ink);
            background: #f8faf9;
        }

        .kpi-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--ink-muted);
            margin-bottom: 5px;
        }

        .kpi-value {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink);
            line-height: 1.2;
            margin-bottom: 5px;
            font-variant-numeric: tabular-nums;
        }

        .kpi-value--emerald { color: var(--emerald); }
        .kpi-value--gold { color: var(--gold-dark); }

        .kpi-sub {
            font-size: 11px;
            color: var(--ink-muted);
            line-height: 1.48;
            font-variant-numeric: tabular-nums;
        }

        .kpi-sub strong { color: var(--ink); }

        /* Section Headings */
        .section-bar {
            margin: 20px 0 9px;
            padding: 0 0 6px 10px;
            border-left: 3px solid var(--accent);
            border-bottom: 1px solid var(--border);
            break-after: avoid;
            page-break-after: avoid;
        }

        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .section-sub {
            font-size: 11.5px;
            color: var(--ink-muted);
            margin: 2px 0 0;
        }

        /* Clean Clinical Tables */
        table.clean-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 12px;
            border: 1px solid var(--border);
            font-variant-numeric: tabular-nums;
        }

        table.clean-table thead {
            display: table-header-group;
        }

        table.clean-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.clean-table th {
            background: #f2f7f6;
            color: var(--ink-soft);
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.055em;
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid var(--border-strong);
            white-space: nowrap;
        }

        table.clean-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #edf2f0;
            color: var(--ink);
            vertical-align: top;
        }

        table.clean-table tbody tr:last-child td {
            border-bottom: 0;
        }

        table.clean-table tfoot td {
            background: var(--surface-muted);
            font-weight: 700;
            border-top: 1.5px solid var(--border-strong);
            color: var(--ink);
            padding: 8px 10px;
        }

        .num { text-align: right !important; white-space: nowrap; }
        .center { text-align: center !important; }
        .muted { color: var(--ink-muted); }
        .small-sub { font-size: 10.5px; color: var(--ink-muted); }
        .text-emerald { color: var(--emerald); font-weight: 700; }
        .text-teal { color: var(--teal-dark); font-weight: 700; }

        .code-pill {
            display: inline-block;
            background: #f2f7f6;
            border: 1px solid #d5e2df;
            border-radius: 5px;
            padding: 1px 6px;
            font-size: 11px;
            font-weight: 700;
            color: var(--ink);
            white-space: nowrap;
        }

        .badge {
            display: inline-block;
            border-radius: 9999px;
            padding: 2px 8px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .badge-stock {
            background: #e6f7f0;
            color: var(--emerald);
            border: 1px solid #a7e3cb;
        }

        .badge-sold {
            background: #fdecec;
            color: var(--rose);
            border: 1px solid #f5bcbc;
        }

        /* Day Register Group */
        .day-group {
            margin-top: 14px;
        }

        .day-header {
            background: #eef4f3;
            border: 1px solid var(--border-strong);
            border-bottom: 0;
            padding: 8px 12px;
            font-size: 12.5px;
            font-weight: 700;
            color: var(--ink);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            break-after: avoid;
            page-break-after: avoid;
        }

        .day-header-right {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--ink-soft);
            font-variant-numeric: tabular-nums;
        }

        .sub-strip {
            background: #ffffff;
            border-left: 3px solid #10b981;
            border-right: 1px solid var(--border);
            border-top: 1px solid var(--border);
            padding: 5px 10px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--emerald);
            break-after: avoid;
            page-break-after: avoid;
        }

        .sub-strip--added {
            border-left-color: var(--teal);
            color: var(--teal-dark);
        }

        .empty-state {
            border: 1px dashed var(--border-strong);
            border-radius: 8px;
            padding: 18px;
            text-align: center;
            color: var(--ink-muted);
            font-size: 12.5px;
            background: #fafcfb;
        }

        .footer-disclaimer {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid var(--border);
            font-size: 11px;
            color: var(--ink-muted);
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        @media screen and (max-width: 768px) {
            body { padding: 10px 8px 28px; }
            .toolbar { padding: 10px 12px; }
            .toolbar-actions { width: 100%; }
            .toolbar-actions .btn { flex: 1 1 auto; }
            .sheet { padding: 14px; border-radius: 10px; }
            .hero-card { flex-direction: column; padding: 14px; }
            .hero-right { text-align: left; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
            table.clean-table { display: block; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        }

        @media screen and (max-width: 440px) {
            .kpi-grid { grid-template-columns: 1fr; }
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                font-size: 10.5px;
            }

            .toolbar {
                display: none !important;
            }

            .sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }

            .kpi-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 8px;
            }

            .kpi-value {
                font-size: 15px;
            }

            table.clean-table {
                font-size: 10px;
            }

            table.clean-table th,
            table.clean-table td,
            table.clean-table tfoot td {
                padding: 5.5px 7px;
            }
        }
    </style>
</head>
<body>
    @php
        $fmtMoney = fn ($v) => '₹' . number_format((float) ($v ?? 0), 0, '.', ',');
        $fmtWt = fn ($v) => number_format((float) ($v ?? 0), 3, '.', ',') . ' g';
    @endphp

    <!-- SCREEN-ONLY PRINT TOOLBAR -->
    <div class="toolbar">
        <div class="toolbar-info">
            <span class="toolbar-title">{{ $title }} · {{ $date_range_label }}</span>
            <span class="toolbar-sub">
                In Stock: {{ $in_stock_snapshot['count'] }} items ({{ $fmtWt($in_stock_snapshot['net_weight']) }}) &bull;
                Sold in Period: {{ $totals['sold_count'] }} items ({{ $fmtMoney($totals['sold_value']) }})
            </span>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-secondary" onclick="window.close()">Close</button>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
        </div>
    </div>

    <div class="sheet">
        <!-- 1. BRAND HEADER CARD -->
        <div class="hero-card">
            <div>
                <p class="brand-eyebrow">{{ $is_silver ? 'Silver Inventory Audit' : 'Gold Inventory Audit' }}</p>
                <p class="store-name">{{ $business['store_name'] }}</p>
                <p class="store-meta">
                    @if(!empty($business['address'])){{ $business['address'] }}<br>@endif
                    @if(!empty($business['phone']))Ph: {{ $business['phone'] }}@endif
                    @if(!empty($business['phone']) && !empty($business['gst_number'])) &nbsp;&bull;&nbsp; @endif
                    @if(!empty($business['gst_number']))GSTIN: {{ $business['gst_number'] }}@endif
                </p>
            </div>
            <div class="hero-right">
                <span class="period-pill">{{ $date_range_label }}</span>
                <p class="report-title">{{ $title }}</p>
                <p class="gen-meta">{{ $subtitle }}</p>
                <p class="gen-meta">Generated {{ $generated_at }} &bull; {{ $generated_by }}</p>
            </div>
        </div>

        <!-- ACTIVE FILTERS -->
        @if(!empty($filter_labels))
            <div class="filters-bar">
                <strong>Active Scope:</strong>
                @foreach($filter_labels as $label)
                    <span class="filter-pill">{{ $label }}</span>
                @endforeach
            </div>
        @endif

        <!-- 2. EXECUTIVE KPI STRIP: HOW MANY I HAVE vs HOW MANY SOLD -->
        <div class="kpi-grid">
            <div class="kpi-card kpi-card--have">
                <div class="kpi-label">In Stock (I Have Now)</div>
                <div class="kpi-value">{{ $in_stock_snapshot['count'] }} {{ $in_stock_snapshot['count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Net Wt: <strong>{{ $fmtWt($in_stock_snapshot['net_weight']) }}</strong><br>
                    Gross Wt: {{ $fmtWt($in_stock_snapshot['gross_weight']) }}
                    @if($is_silver)<br>Total Qty: <strong>{{ $in_stock_snapshot['quantity'] }} pcs</strong>@endif
                </div>
            </div>

            <div class="kpi-card kpi-card--sold">
                <div class="kpi-label">Sold (Selected Period)</div>
                <div class="kpi-value kpi-value--emerald">{{ $totals['sold_count'] }} {{ $totals['sold_count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Sales: <strong class="text-emerald">{{ $fmtMoney($totals['sold_value']) }}</strong><br>
                    Sold Wt: <strong>{{ $fmtWt($totals['sold_weight']) }}</strong>
                    @if($is_silver)<br>Sold Qty: <strong>{{ $totals['sold_qty'] }} pcs</strong>@endif
                </div>
            </div>

            <div class="kpi-card kpi-card--added">
                <div class="kpi-label">Added (Selected Period)</div>
                <div class="kpi-value kpi-value--gold">{{ $totals['added_count'] }} {{ $totals['added_count'] === 1 ? 'Item' : 'Items' }}</div>
                <div class="kpi-sub">
                    Net Wt: <strong>{{ $fmtWt($totals['added_net']) }}</strong><br>
                    Gross Wt: {{ $fmtWt($totals['added_gross']) }}
                    @if($is_silver)<br>Added Qty: <strong>{{ $totals['added_qty'] }} pcs</strong>@endif
                </div>
            </div>

            <div class="kpi-card kpi-card--catalog">
                <div class="kpi-label">All-Time Catalog Position</div>
                <div class="kpi-value">{{ $overall_snapshot['total_skus'] }} Total</div>
                <div class="kpi-sub">
                    In Hand: <strong class="text-teal">{{ $overall_snapshot['in_stock_count'] }}</strong><br>
                    All-Time Sold: <strong>{{ $overall_snapshot['sold_count'] }}</strong><br>
                    Sold Wt: {{ $fmtWt($overall_snapshot['sold_net_weight']) }}
                </div>
            </div>
        </div>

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
                        <span>{{ $m['date_label'] }} ({{ $m['day_name'] }})</span>
                        <span class="day-header-right">
                            Sold: {{ $m['sold_count'] }} ({{ $fmtMoney($m['sold_value']) }}) &nbsp;&bull;&nbsp; Added: {{ $m['added_count'] }} ({{ $fmtWt($m['added_net']) }})
                        </span>
                    </div>

                    @if(!empty($section['sold']))
                        <div class="sub-strip">Items Sold ({{ count($section['sold']) }})</div>
                        <table class="clean-table" style="margin-bottom: 8px;">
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
                <p class="section-sub">Complete list of all unsold {{ $is_silver ? 'silver' : 'gold' }} items currently in hand</p>
            </div>

            @if(empty($current_in_stock_items))
                <div class="empty-state">
                    No unsold {{ $is_silver ? 'silver' : 'gold' }} items currently in stock for the selected filters.
                </div>
            @else
                <table class="clean-table">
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
                    <tbody>
                        @foreach($current_in_stock_items as $index => $stock)
                            <tr>
                                <td class="muted">{{ $index + 1 }}</td>
                                <td><span class="code-pill">{{ $stock['barcode'] }}</span></td>
                                <td>
                                    <strong>{{ $stock['name'] }}</strong><br>
                                    <span class="small-sub">{{ $stock['category'] }}</span>
                                </td>
                                <td>
                                    @if($is_silver)
                                        {{ $stock['pricing_mode'] }} &bull; {{ $stock['quantity'] }} pc
                                    @else
                                        {{ $stock['purity'] }}
                                    @endif
                                </td>
                                <td>{{ $stock['counter'] }}</td>
                                <td>{{ $stock['supplier'] }}</td>
                                <td class="num">
                                    {{ $fmtWt($stock['gross_weight']) }}<br>
                                    <span class="small-sub">Net {{ $fmtWt($stock['net_weight']) }}</span>
                                </td>
                                <td class="num muted">{{ $stock['added_date'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6">Total In-Stock Available ({{ $in_stock_snapshot['count'] }} Items @if($is_silver)&bull; {{ $in_stock_snapshot['quantity'] }} pcs @endif)</td>
                            <td class="num">
                                {{ $fmtWt($in_stock_snapshot['gross_weight']) }}<br>
                                <span class="small-sub">Net {{ $fmtWt($in_stock_snapshot['net_weight']) }}</span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            @endif
        @endif

        <div class="footer-disclaimer">
            <span>{{ $business['store_name'] }} &bull; Computer-generated {{ strtolower($metal_type) }} stock &amp; sales report</span>
            <span>Voided invoices are excluded from sold counts &amp; sales revenue.</span>
        </div>
    </div>
</body>
</html>
