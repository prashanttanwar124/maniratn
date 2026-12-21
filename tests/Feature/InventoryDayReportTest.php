<?php

use App\Models\Category;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Purity;
use App\Models\SilverProduct;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryDayReportService;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function () {
    Carbon::setTestNow('2026-04-10 11:00:00');
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
});

afterEach(function () {
    Carbon::setTestNow();
});

it('downloads a day-wise gold inventory pdf report and excludes cancelled invoices', function () {
    actingAs($this->admin);

    $category = Category::create(['name' => 'Ring', 'code' => 'RNG', 'metal_type' => 'GOLD']);
    $purity = Purity::create(['name' => '22K 916']);
    $counter = Counter::create(['name' => 'Counter A']);
    $supplier = Supplier::create(['company_name' => 'Raj Bullion', 'contact_person' => 'Raj', 'mobile' => '9876543210', 'type' => 'GOLD']);
    $customer = Customer::create(['name' => 'Aarav Shah', 'mobile' => '9999988888', 'city' => 'Mumbai']);

    $goldAdded = Product::create([
        'name' => '22K Bridal Ring',
        'category_id' => $category->id,
        'purity_id' => $purity->id,
        'supplier_id' => $supplier->id,
        'counter_id' => $counter->id,
        'gross_weight' => 12.500,
        'net_weight' => 12.000,
        'making_charge' => 10,
        'making_charge_type' => 'percentage',
        'is_sold' => false,
    ]);

    $goldSold = Product::create([
        'name' => '22K Band',
        'category_id' => $category->id,
        'purity_id' => $purity->id,
        'supplier_id' => $supplier->id,
        'counter_id' => $counter->id,
        'gross_weight' => 8.200,
        'net_weight' => 8.000,
        'making_charge' => 10,
        'making_charge_type' => 'percentage',
        'is_sold' => true,
    ]);

    $validInvoice = Invoice::create([
        'invoice_number' => 'INV-2026-0001',
        'customer_id' => $customer->id,
        'user_id' => $this->admin->id,
        'date' => '2026-04-10',
        'gold_rate_applied' => 7000,
        'tax_amount' => 1848,
        'total_amount' => 63448,
        'status' => 'PAID',
    ]);

    InvoiceItem::create([
        'invoice_id' => $validInvoice->id,
        'product_id' => $goldSold->id,
        'description' => $goldSold->name,
        'purity' => '22K 916',
        'weight' => 8.000,
        'rate' => 7000,
        'making_charges' => 5600,
        'final_price' => 63448,
    ]);

    $cancelledInvoice = Invoice::create([
        'invoice_number' => 'INV-2026-0002',
        'customer_id' => $customer->id,
        'user_id' => $this->admin->id,
        'date' => '2026-04-10',
        'gold_rate_applied' => 7000,
        'tax_amount' => 1320,
        'total_amount' => 45320,
        'status' => 'CANCELLED',
    ]);

    InvoiceItem::create([
        'invoice_id' => $cancelledInvoice->id,
        'product_id' => $goldAdded->id,
        'description' => $goldAdded->name,
        'purity' => '22K 916',
        'weight' => 12.000,
        'rate' => 7000,
        'making_charges' => 4000,
        'final_price' => 45320,
    ]);

    $service = app(InventoryDayReportService::class);
    $data = $service->buildData('GOLD', ['from_date' => '2026-04-10', 'to_date' => '2026-04-10'], $this->admin->name);

    expect($data['totals']['added_count'])->toBe(2)
        ->and($data['totals']['added_net'])->toBe(20.0)
        ->and($data['totals']['sold_count'])->toBe(1)
        ->and($data['totals']['sold_value'])->toBe(63448.0)
        ->and($data['in_stock_snapshot']['count'])->toBe(1)
        ->and($data['overall_snapshot']['total_skus'])->toBe(2)
        ->and($data['overall_snapshot']['sold_count'])->toBe(1)
        ->and($data['current_in_stock_items'])->toHaveCount(1);

    $response = get(route('products.report.pdf', [
        'from_date' => '2026-04-10',
        'to_date' => '2026-04-10',
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('gold-full-report-2026-04-10.pdf');
    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

it('downloads a day-wise silver inventory pdf report and supports inline preview', function () {
    actingAs($this->admin);

    $category = Category::create(['name' => 'Payal', 'code' => 'PYL', 'metal_type' => 'SILVER']);
    $counter = Counter::create(['name' => 'Silver Counter']);
    $supplier = Supplier::create(['company_name' => 'Silver House', 'contact_person' => 'Dev', 'mobile' => '9876543211', 'type' => 'SILVER']);

    SilverProduct::create([
        'name' => '925 Anklet Pair',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'counter_id' => $counter->id,
        'pricing_mode' => 'WEIGHT',
        'quantity' => 2,
        'gross_weight' => 45.500,
        'net_weight' => 44.000,
        'making_charge' => 15,
        'making_charge_type' => 'per_gram',
        'is_sold' => false,
    ]);

    $response = get(route('silver-products.report.pdf', [
        'from_date' => '2026-04-08',
        'to_date' => '2026-04-10',
        'disposition' => 'inline',
    ]));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
    expect($response->headers->get('content-disposition'))->toContain('inline');
    expect($response->headers->get('content-disposition'))->toContain('silver-full-report-2026-04-08-to-2026-04-10.pdf');
    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});

it('blocks users without manage_products permission from generating inventory reports', function () {
    $unauthorized = User::factory()->create();
    actingAs($unauthorized);

    get(route('products.report.pdf'))->assertForbidden();
    get(route('silver-products.report.pdf'))->assertForbidden();
});
