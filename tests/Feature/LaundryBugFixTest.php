<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Level;
use App\Models\TransOrder;
use App\Models\TypeOfService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaundryBugFixTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $operator;
    private User $pimpinan;
    private Customer $customer;
    private TypeOfService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();

        $this->admin = User::where('email', 'admin@laundry.test')->firstOrFail();
        $this->operator = User::where('email', 'operator@laundry.test')->firstOrFail();
        $this->pimpinan = User::where('email', 'pimpinan@laundry.test')->firstOrFail();

        $this->customer = Customer::create([
            'customer_name' => 'Andi Wijaya',
            'phone' => '081234567890',
            'address' => 'Jl. Sudirman No. 10',
        ]);

        $this->service = TypeOfService::firstOrFail();
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed();

        $this->assertEquals(3, Level::count());
        $this->assertEquals(3, User::count());
        $this->assertEquals(4, TypeOfService::count());
    }

    public function test_login_page_renders_successfully(): void
    {
        $this->assertFileExists(public_path('images/login-illustration.jpg'));

        $response = $this->get('/login');
        $response->assertOk()
            ->assertSee('Selamat Datang')
            ->assertSee('images/login-illustration.jpg')
            ->assertSee('autocomplete="current-password"', false);
    }

    public function test_pimpinan_cannot_access_tracking_or_archive_routes(): void
    {
        $this->actingAs($this->pimpinan)->get(route('tracking.index'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('archive.index'))->assertForbidden();
        $this->actingAs($this->pimpinan)->delete(route('archive.resetAll'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('transaction.index'))->assertForbidden();
        $this->actingAs($this->pimpinan)->get(route('pickup.index'))->assertForbidden();
    }

    public function test_pimpinan_report_and_dashboard_render_without_delete_button(): void
    {
        $response = $this->actingAs($this->pimpinan)->get(route('report.index'));
        $response->assertOk()->assertDontSee('Hapus Riwayat')->assertDontSee('Reset Data');

        $this->actingAs($this->pimpinan)->delete(route('report.reset'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('report.index'))->assertOk()->assertSee('Reset Data');

        $dashboard = $this->actingAs($this->pimpinan)->get(route('dashboard'));
        $dashboard->assertOk()->assertSee('Lihat Laporan Omzet')->assertDontSee('Transaksi Baru');
    }

    public function test_transaction_store_recalculates_total_server_side_and_supports_decimal_qty_and_null_end_date(): void
    {
        $qty = 2.5;
        $expectedSubtotal = (int) round($qty * $this->service->price);
        $tax = 1250;
        $expectedTotal = $expectedSubtotal + $tax;

        $response = $this->actingAs($this->operator)->post(route('transaction.store'), [
            'id_customer' => $this->customer->id,
            'order_date' => now()->format('Y-m-d\TH:i'),
            'order_end_date' => null,
            'payment_method' => 'awal',
            'tax' => $tax,
            'total' => 1, // Attempted tampering
            'items' => [
                [
                    'id_service' => $this->service->id,
                    'qty' => $qty,
                    'subtotal' => 1, // Attempted tampering
                ],
            ],
        ]);

        $order = TransOrder::firstOrFail();
        $response->assertRedirect(route('tracking.payment.edit', ['id' => $order->id, 'source' => 'pos']));

        $this->assertNull($order->order_end_date);
        $this->assertEquals($expectedTotal, $order->total);
        $this->assertEquals($qty, (float) $order->details->first()->qty);
        $this->assertEquals($expectedSubtotal, $order->details->first()->subtotal);
    }

    public function test_payment_flow_redirects_to_paid_invoice_without_error(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-TEST-001',
            'order_date' => now(),
            'order_end_date' => now()->addDays(2),
            'order_status' => 0,
            'total' => 10000,
            'order_pay' => 0,
            'order_change' => 0,
        ]);

        $order->details()->create([
            'id_service' => $this->service->id,
            'qty' => 2,
            'subtotal' => 10000,
            'notes' => null,
        ]);

        $this->actingAs($this->operator)
            ->from(route('tracking.payment.edit', $order->id))
            ->post(route('tracking.payment', $order->id), [
                'order_pay' => 15000,
                'payment_method' => 'Cash',
            ])
            ->assertRedirect(route('tracking.payment.edit', $order->id))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertEquals(15000, $order->order_pay);
        $this->assertEquals(5000, $order->order_change);

        // Viewing the paid invoice must succeed (not redirect with error)
        $this->actingAs($this->operator)
            ->get(route('tracking.payment.edit', $order->id))
            ->assertOk()
            ->assertSee('Invoice Lunas!');
    }

    public function test_weighing_updates_qty_tax_and_clears_flag(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-TEST-002',
            'order_date' => now(),
            'order_end_date' => now()->addDays(2),
            'order_status' => 0,
            'total' => $this->service->price,
            'order_pay' => 0,
            'order_change' => 0,
        ]);

        $detail = $order->details()->create([
            'id_service' => $this->service->id,
            'qty' => 1,
            'subtotal' => $this->service->price,
            'notes' => '[BELUM_DITIMBANG] Pisahkan putih',
        ]);

        $this->actingAs($this->operator)
            ->post(route('tracking.weighing', $order->id), [
                'qty' => [$detail->id => 3.5],
                'tax' => 2000,
            ])
            ->assertRedirect(route('tracking.index'));

        $order->refresh();
        $expectedSubtotal = (int) round(3.5 * $this->service->price);
        $this->assertEquals($expectedSubtotal + 2000, $order->total);
        $this->assertStringNotContainsString('[BELUM_DITIMBANG]', $order->note);
        $this->assertEquals('Pisahkan putih', $order->note);
    }

    public function test_soft_deleted_customer_phone_can_be_reregistered_and_views_do_not_crash(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-TEST-003',
            'order_date' => now(),
            'order_end_date' => now()->addDays(2),
            'order_status' => 1,
            'total' => 10000,
            'order_pay' => 10000,
            'order_change' => 0,
        ]);
        $order->details()->create([
            'id_service' => $this->service->id,
            'qty' => 2,
            'subtotal' => 10000,
            'notes' => null,
        ]);

        $this->customer->delete();

        // Views must still render cleanly with soft-deleted customer
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertSee('Andi Wijaya');
        $this->actingAs($this->admin)->get(route('transaction.index'))->assertOk()->assertSee('Andi Wijaya');
        $this->actingAs($this->admin)->get(route('tracking.index'))->assertOk()->assertSee('Andi Wijaya');
        $this->actingAs($this->admin)->get(route('report.index'))->assertOk()->assertSee('Andi Wijaya');

        // Phone number can be reused after soft delete
        $this->actingAs($this->admin)->post(route('customer.store'), [
            'customer_name' => 'Andi Baru',
            'phone' => '081234567890',
            'address' => 'Jl. Baru No. 20',
        ])->assertRedirect(route('customer.index'));
    }

    public function test_dashboard_and_report_revenue_match_and_exclude_unpaid_orders(): void
    {
        // Paid completed order
        $paid = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-PAID',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 2,
            'total' => 25000,
            'order_pay' => 25000,
            'order_change' => 0,
        ]);
        $paid->pickup()->create([
            'id_customer' => $this->customer->id,
            'pickup_date' => now(),
            'notes' => 'OK',
        ]);

        // Unpaid finished order (must NOT count as revenue)
        TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-UNPAID',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 1,
            'total' => 99000,
            'order_pay' => 0,
            'order_change' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalPendapatan', 25000)
            ->assertViewHas('selesaiDiambil', 1);

        $this->actingAs($this->pimpinan)
            ->get(route('report.index'))
            ->assertOk()
            ->assertViewHas('totalRevenue', 25000);
    }

    public function test_profile_shows_email_and_enforces_min_8_password(): void
    {
        $this->actingAs($this->operator)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee($this->operator->email);

        $this->actingAs($this->operator)
            ->put(route('profile.password.update'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_cannot_cancel_payment_or_change_status_after_pickup(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-PICKED',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 2,
            'total' => 10000,
            'order_pay' => 10000,
            'order_change' => 0,
        ]);
        $order->pickup()->create([
            'id_customer' => $this->customer->id,
            'pickup_date' => now(),
            'notes' => 'Diambil sendiri',
        ]);

        $this->actingAs($this->operator)
            ->post(route('tracking.payment.cancel', $order->id))
            ->assertSessionHasErrors();

        $this->actingAs($this->operator)
            ->patch(route('tracking.update-status', $order->id), ['status' => 0])
            ->assertSessionHasErrors();

        $this->assertEquals(10000, $order->fresh()->order_pay);
        $this->assertEquals(2, $order->fresh()->order_status);
    }

    public function test_payment_invoice_displays_accurate_method_before_payment(): void
    {
        $awal = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-AWAL',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 0,
            'total' => 10000,
            'order_pay' => 0,
            'order_change' => 0,
        ]);
        $awal->details()->create([
            'id_service' => $this->service->id,
            'qty' => 2,
            'subtotal' => 10000,
            'notes' => null,
        ]);

        $akhir = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-AKHIR',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 0,
            'total' => 10000,
            'order_pay' => 0,
            'order_change' => 0,
        ]);
        $akhir->details()->create([
            'id_service' => $this->service->id,
            'qty' => 2,
            'subtotal' => 10000,
            'notes' => '[BELUM_DITIMBANG]',
        ]);

        $this->actingAs($this->operator)
            ->get(route('tracking.payment.edit', $awal->id))
            ->assertOk()
            ->assertSee('Bayar Langsung / Tunai')
            ->assertDontSee('Bayar Nanti (Penimbangan)');

        $this->actingAs($this->operator)
            ->get(route('tracking.payment.edit', $akhir->id))
            ->assertOk()
            ->assertSee('Bayar Nanti (Penimbangan)');
    }

    public function test_core_pages_render_and_admin_routes_are_protected(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-RENDER',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 3,
            'total' => 10000,
            'order_pay' => 10000,
            'order_change' => 0,
        ]);
        $order->details()->create([
            'id_service' => $this->service->id,
            'qty' => 2,
            'subtotal' => 10000,
            'notes' => null,
        ]);

        // Soft-delete service and ensure edit/payment/print views still render safely
        $this->service->delete();

        $this->actingAs($this->admin)->get(route('customer.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('service.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('user.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('transaction.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('transaction.edit', $order->id))->assertOk();
        $this->actingAs($this->admin)->get(route('pickup.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('pickup.create', $order->id))->assertOk();
        $this->actingAs($this->admin)->get(route('tracking.payment.print', $order->id))->assertOk();
        $this->actingAs($this->admin)->get(route('archive.index'))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('report.print'))->assertOk();

        // Operator cannot access admin master data
        $this->actingAs($this->operator)->get(route('customer.index'))->assertForbidden();
        $this->actingAs($this->operator)->get(route('service.index'))->assertForbidden();
        $this->actingAs($this->operator)->get(route('user.index'))->assertForbidden();
    }

    public function test_vercel_json_is_valid(): void
    {
        $raw = file_get_contents(base_path('vercel.json'));
        $decoded = json_decode($raw, true);

        $this->assertSame(JSON_ERROR_NONE, json_last_error(), json_last_error_msg());
        $this->assertEquals(2, $decoded['version']);
        $this->assertSame(['sin1'], $decoded['regions']);
        $this->assertSame('public', $decoded['outputDirectory']);
        $this->assertArrayHasKey('api/index.php', $decoded['functions']);
        $routeSources = array_column($decoded['routes'], 'src');
        $this->assertContains('/images/(.*)', $routeSources);
        $this->assertSame('array', $decoded['env']['CACHE_STORE']);
        $this->assertSame('cookie', $decoded['env']['SESSION_DRIVER']);
        $this->assertSame('sync', $decoded['env']['QUEUE_CONNECTION']);
        $this->assertSame('stderr', $decoded['env']['LOG_CHANNEL']);
    }

    public function test_security_headers_are_attached(): void
    {
        $response = $this->get('/login');
        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@laundry.test',
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post('/login', [
            'email' => 'admin@laundry.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_pickup_order_id_is_unique(): void
    {
        $order = TransOrder::create([
            'id_customer' => $this->customer->id,
            'order_code' => 'LAUNDRY-UNIQUE-PICKUP',
            'order_date' => now(),
            'order_end_date' => now()->addDays(1),
            'order_status' => 2,
            'total' => 10000,
            'order_pay' => 10000,
            'order_change' => 0,
        ]);

        $order->pickup()->create([
            'id_customer' => $this->customer->id,
            'pickup_date' => now(),
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        \App\Models\TransLaundryPickup::create([
            'id_order' => $order->id,
            'id_customer' => $this->customer->id,
            'pickup_date' => now(),
        ]);
    }
}
