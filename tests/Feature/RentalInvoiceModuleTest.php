<?php

namespace Tests\Feature;

use App\Models\Firm;
use App\Models\Invoice;
use App\Models\Ledger;
use App\Models\PaymentMode;
use App\Models\Project;
use App\Models\Property;
use App\Models\Receipt;
use App\Models\Rental;
use App\Models\RentalPayment;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RentalInvoiceModuleTest extends TestCase
{
    protected User $admin;
    protected Firm $firmOne;
    protected Firm $firmTwo;
    protected Rental $rentalOne;
    protected Rental $rentalTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSqliteSchema();

        $adminRole = Role::create(['name' => 'Super Admin', 'description' => 'Full Access']);

        $this->firmOne = Firm::create([
            'firm_name'  => 'Essa Developers',
            'owner_name' => 'Owner One',
            'email'      => 'essa@example.test',
            'mobile'     => '9876543210',
            'status'     => 'active',
        ]);

        $this->firmTwo = Firm::create([
            'firm_name'  => 'Alpha Builders',
            'owner_name' => 'Owner Two',
            'email'      => 'alpha@example.test',
            'mobile'     => '9876543211',
            'status'     => 'active',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin-ri@example.test',
            'password' => bcrypt('password'),
            'role_id'  => $adminRole->id,
            'firm_id'  => $this->firmOne->id,
            'status'   => 'active',
        ]);

        PaymentMode::create(['name' => 'Cash', 'status' => 'active']);

        $proj1 = Project::create([
            'firm_id'      => $this->firmOne->id,
            'project_name' => 'Essa Arcade',
            'project_code' => 'EA-01',
            'status'       => 'active',
        ]);
        $prop1 = Property::create([
            'firm_id'       => $this->firmOne->id,
            'project_id'    => $proj1->id,
            'property_name' => 'Shop 101',
            'property_code' => 'S-101',
            'unit_no'       => '101',
            'status'        => 'rented',
        ]);
        $tenant1 = Tenant::create([
            'firm_id' => $this->firmOne->id,
            'name'    => 'Rohan Mehta',
            'mobile'  => '9000011111',
            'email'   => 'rohan@example.test',
            'address' => 'Bharuch',
            'status'  => 'active',
        ]);
        $this->rentalOne = Rental::create([
            'firm_id'            => $this->firmOne->id,
            'property_id'        => $prop1->id,
            'tenant_id'          => $tenant1->id,
            'agreement_no'       => 'RA-ESSA-01',
            'tenant_name'        => 'Rohan Mehta',
            'tenant_mobile'      => '9000011111',
            'tenant_email'       => 'rohan@example.test',
            'rent_amount'        => 25000,
            'maintenance_amount' => 2000,
            'security_deposit'   => 50000,
            'rent_start_date'    => '2026-01-01',
            'rent_due_date'      => 10,
            'payment_status'     => 'pending',
            'rental_status'      => 'active',
        ]);

        $proj2 = Project::create([
            'firm_id'      => $this->firmTwo->id,
            'project_name' => 'Delawala Square',
            'project_code' => 'DS-01',
            'status'       => 'active',
        ]);
        $prop2 = Property::create([
            'firm_id'       => $this->firmTwo->id,
            'project_id'    => $proj2->id,
            'property_name' => 'Office 202',
            'property_code' => 'O-202',
            'unit_no'       => '202',
            'status'        => 'rented',
        ]);
        $tenant2 = Tenant::create([
            'firm_id' => $this->firmTwo->id,
            'name'    => 'Kiran Patel',
            'mobile'  => '9000022222',
            'status'  => 'active',
        ]);
        $this->rentalTwo = Rental::create([
            'firm_id'            => $this->firmTwo->id,
            'property_id'        => $prop2->id,
            'tenant_id'          => $tenant2->id,
            'agreement_no'       => 'RA-DEL-02',
            'tenant_name'        => 'Kiran Patel',
            'tenant_mobile'      => '9000022222',
            'rent_amount'        => 40000,
            'maintenance_amount' => 0,
            'security_deposit'   => 80000,
            'rent_start_date'    => '2026-01-01',
            'rent_due_date'      => 5,
            'payment_status'     => 'pending',
            'rental_status'      => 'active',
        ]);
    }

    private function createSqliteSchema(): void
    {
        Schema::create('roles', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('description')->nullable(), $t->timestamps()]);
        Schema::create('permissions', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('slug')->nullable(), $t->timestamps()]);
        Schema::create('role_permissions', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('role_id'), $t->unsignedBigInteger('permission_id'), $t->timestamps()]);

        Schema::create('firms', function (Blueprint $t) {
            $t->id();
            $t->string('firm_name');
            $t->string('owner_name')->nullable();
            $t->string('email')->nullable();
            $t->string('mobile')->nullable();
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('pincode')->nullable();
            $t->string('gst_no')->nullable();
            $t->string('gst_number')->nullable();
            $t->string('bank_name')->nullable();
            $t->string('bank_account_no')->nullable();
            $t->string('account_number')->nullable();
            $t->string('bank_ifsc')->nullable();
            $t->string('ifsc_code')->nullable();
            $t->string('bank_branch')->nullable();
            $t->string('branch_name')->nullable();
            $t->string('firm_logo')->nullable();
            $t->string('digital_signature')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->foreignId('role_id')->nullable();
            $t->foreignId('firm_id')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('firmables', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('firm_id');
            $t->unsignedBigInteger('firmable_id');
            $t->string('firmable_type');
            $t->timestamps();
        });

        Schema::create('payment_modes', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('projects', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('project_name'), $t->string('project_code')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('properties', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->foreignId('project_id')->nullable(), $t->string('property_name'), $t->string('property_code')->nullable(), $t->string('unit_no')->nullable(), $t->string('status')->default('available'), $t->timestamps()]);
        Schema::create('tenants', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('name'), $t->string('mobile')->nullable(), $t->string('email')->nullable(), $t->string('address')->nullable(), $t->string('gst_no')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('customers', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('name'), $t->string('mobile')->nullable(), $t->string('email')->nullable(), $t->string('address')->nullable(), $t->string('gst_no')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('contractors', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->timestamps()]);
        Schema::create('vendors', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->timestamps()]);

        Schema::create('rentals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('tenant_id')->nullable();
            $t->string('agreement_no')->nullable();
            $t->string('tenant_name')->nullable();
            $t->string('tenant_mobile')->nullable();
            $t->string('tenant_email')->nullable();
            $t->decimal('rent_amount', 15, 2)->default(0);
            $t->decimal('maintenance_amount', 15, 2)->default(0);
            $t->decimal('security_deposit', 15, 2)->default(0);
            $t->date('rent_start_date')->nullable();
            $t->date('rent_end_date')->nullable();
            $t->integer('rent_due_date')->nullable();
            $t->string('payment_status')->default('pending');
            $t->string('rental_status')->default('active');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('rental_property', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('rental_id'), $t->unsignedBigInteger('property_id'), $t->timestamps()]);

        Schema::create('rental_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('rental_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->string('payment_month')->nullable();
            $t->integer('payment_year')->nullable();
            $t->decimal('rent_amount', 15, 2)->default(0);
            $t->decimal('maintenance_amount', 15, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('pending_amount', 15, 2)->default(0);
            $t->date('payment_date')->nullable();
            $t->string('payment_mode')->nullable();
            $t->string('payment_status')->default('pending');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('financial_years', fn (Blueprint $t) => [$t->id(), $t->string('year_name'), $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('invoice_settings', fn (Blueprint $t) => [$t->id(), $t->string('sales_prefix')->default('INV'), $t->string('rental_prefix')->default('RNT'), $t->integer('current_number')->default(1), $t->unsignedBigInteger('financial_year_id')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('tax_gst_setting_firm', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('invoice_setting_id'), $t->unsignedBigInteger('firm_id'), $t->timestamps()]);

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->string('invoice_no')->unique();
            $t->string('invoice_type')->default('rental');
            $t->date('invoice_date');
            $t->date('due_date')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('tenant_id')->nullable();
            $t->unsignedBigInteger('contractor_id')->nullable();
            $t->unsignedBigInteger('vendor_id')->nullable();
            $t->string('recipient_name');
            $t->string('recipient_phone')->nullable();
            $t->string('recipient_email')->nullable();
            $t->text('recipient_address')->nullable();
            $t->string('recipient_gstin')->nullable();
            $t->unsignedBigInteger('property_sale_id')->nullable();
            $t->unsignedBigInteger('rental_id')->nullable();
            $t->unsignedBigInteger('purchase_order_id')->nullable();
            $t->decimal('subtotal', 15, 2)->default(0);
            $t->string('discount_type')->default('fixed');
            $t->decimal('discount_value', 15, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->string('tax_type')->default('none');
            $t->decimal('tax_percent', 5, 2)->default(0);
            $t->decimal('cgst_amount', 15, 2)->default(0);
            $t->decimal('sgst_amount', 15, 2)->default(0);
            $t->decimal('igst_amount', 15, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->decimal('round_off', 8, 2)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('balance_amount', 15, 2)->default(0);
            $t->string('payment_status')->default('unpaid');
            $t->string('payment_mode')->nullable();
            $t->unsignedBigInteger('payment_mode_id')->nullable();
            $t->string('status')->default('issued');
            $t->string('bank_name')->nullable();
            $t->string('bank_account_no')->nullable();
            $t->string('bank_ifsc')->nullable();
            $t->string('bank_branch')->nullable();
            $t->text('terms_conditions')->nullable();
            $t->text('notes')->nullable();
            $t->string('signature_image')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id');
            $t->string('item_type')->default('rental');
            $t->text('item_description');
            $t->string('hsn_sac_code')->nullable();
            $t->decimal('quantity', 12, 2)->default(1);
            $t->string('unit')->nullable();
            $t->decimal('unit_price', 15, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->decimal('tax_percent', 5, 2)->default(0);
            $t->decimal('tax_amount', 15, 2)->default(0);
            $t->decimal('total_price', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id');
            $t->date('payment_date');
            $t->decimal('amount', 15, 2)->default(0);
            $t->unsignedBigInteger('payment_mode_id')->nullable();
            $t->string('payment_mode')->nullable();
            $t->string('transaction_reference')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('received_by')->nullable();
            $t->timestamps();
        });

        Schema::create('ledgers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->date('ledger_date')->nullable();
            $t->unsignedBigInteger('property_id')->nullable();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('vendor_id')->nullable();
            $t->unsignedBigInteger('broker_id')->nullable();
            $t->string('transaction_type')->nullable();
            $t->string('transaction_title')->nullable();
            $t->decimal('debit_amount', 15, 2)->default(0);
            $t->decimal('credit_amount', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->string('reference_no')->nullable();
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('receipt_no')->nullable();
            $t->date('receipt_date')->nullable();
            $t->string('received_from')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->unsignedBigInteger('payment_mode_id')->nullable();
            $t->string('reference_no')->nullable();
            $t->text('remarks')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name')->nullable();
            $t->string('user_role')->nullable();
            $t->string('module_name')->nullable();
            $t->string('action_type')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->timestamps();
        });
    }

    public function test_rental_invoices_dashboard_lists_coming_rents_and_respects_firm_isolation(): void
    {
        // Admin sees both firms' coming rents
        $res = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('rental-invoices.index', ['month' => 'December', 'year' => 2026]));

        $res->assertOk();
        $res->assertSee('Rohan Mehta');
        $res->assertSee('Kiran Patel');
        $res->assertSee('RA-ESSA-01');

        // Firm session login sees ONLY its own firm's rental
        $firmRes = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'firm', 'firm_id' => $this->firmOne->id])
            ->get(route('rental-invoices.index', ['month' => 'December', 'year' => 2026]));

        $firmRes->assertOk();
        $firmRes->assertSee('Rohan Mehta');
        $firmRes->assertDontSee('Kiran Patel');
    }

    public function test_create_custom_rental_invoice_with_extra_charge_and_print_redirect(): void
    {
        $res = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->post(route('rental-invoices.store'), [
                'rental_id'        => $this->rentalOne->id,
                'firm_id'          => $this->firmOne->id,
                'invoice_no'       => 'INV-RENT-2026-001',
                'billing_month'    => 'December',
                'billing_year'     => 2026,
                'invoice_date'     => '2026-12-01',
                'due_date'         => '2026-12-10',
                'recipient_name'   => 'Rohan Mehta',
                'recipient_phone'  => '9000011111',
                'tax_type'         => 'gst_intra',
                'tax_percent'      => 18,
                'discount_type'    => 'fixed',
                'discount_value'   => 0,
                'round_off'        => 0,
                'submit_action'    => 'save_and_print',
                'items'            => [
                    [
                        'item_type'        => 'rental',
                        'item_description' => 'Monthly Rent for Shop 101 — December 2026',
                        'hsn_sac_code'     => '9972',
                        'quantity'         => 1,
                        'unit'             => 'Month',
                        'unit_price'       => 25000,
                    ],
                    [
                        'item_type'        => 'rental',
                        'item_description' => 'Monthly Maintenance — December 2026',
                        'hsn_sac_code'     => '9972',
                        'quantity'         => 1,
                        'unit'             => 'Month',
                        'unit_price'       => 2000,
                    ],
                    [
                        'item_type'        => 'rental',
                        'item_description' => 'Electricity Meter Bill',
                        'quantity'         => 1,
                        'unit'             => 'Nos',
                        'unit_price'       => 1000,
                    ],
                ],
            ]);

        $invoice = Invoice::where('invoice_no', 'INV-RENT-2026-001')->firstOrFail();
        $res->assertRedirect(route('invoices.print', $invoice->id));

        // Subtotal = 25000 + 2000 + 1000 = 28000; 18% GST = 5040 -> Total = 33040
        $this->assertEquals(28000.0, (float) $invoice->subtotal);
        $this->assertEquals(5040.0, (float) $invoice->tax_amount);
        $this->assertEquals(33040.0, (float) $invoice->total_amount);
        $this->assertStringContainsString('[Rent Period: December 2026]', (string) $invoice->notes);

        // Print view renders cleanly with rental unit & firm details
        $printRes = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoices.print', $invoice->id));
        $printRes->assertOk();
        $printRes->assertSee('Shop 101');
        $printRes->assertSee('RA-ESSA-01');
    }

    public function test_quick_generate_prevents_duplicates_and_avoids_double_counting_existing_rent_payment(): void
    {
        // Tenant already paid via Rent Collection -> Tally creates RNT# receipt & ledger once
        $rp = RentalPayment::create([
            'firm_id'            => $this->firmOne->id,
            'rental_id'          => $this->rentalOne->id,
            'property_id'        => $this->rentalOne->property_id,
            'payment_month'      => 'December',
            'payment_year'       => 2026,
            'rent_amount'        => 25000,
            'maintenance_amount' => 2000,
            'total_amount'       => 27000,
            'paid_amount'        => 27000,
            'pending_amount'     => 0,
            'payment_date'       => '2026-12-05',
            'payment_mode'       => 'Cash',
            'payment_status'     => 'paid',
        ]);

        $ledgerCountBefore = Ledger::count();
        $receiptCountBefore = Receipt::count();

        $res = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->post(route('rental-invoices.quick-generate'), [
                'rental_id' => $this->rentalOne->id,
                'month'     => 'December',
                'year'      => 2026,
                'gst_mode'  => 'without_gst',
            ]);

        $res->assertRedirect();
        $invoice = Invoice::where('rental_id', $this->rentalOne->id)->firstOrFail();
        $this->assertEquals(27000.0, (float) $invoice->total_amount);
        $this->assertEquals(27000.0, (float) $invoice->paid_amount);
        $this->assertSame('paid', $invoice->payment_status);

        // Zero duplicate Tally entries!
        $this->assertSame($ledgerCountBefore, Ledger::count());
        $this->assertSame($receiptCountBefore, Receipt::count());

        // Second quick-generate click for same month does not duplicate the invoice
        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->post(route('rental-invoices.quick-generate'), [
                'rental_id' => $this->rentalOne->id,
                'month'     => 'December',
                'year'      => 2026,
                'gst_mode'  => 'without_gst',
            ]);

        $this->assertSame(1, Invoice::where('rental_id', $this->rentalOne->id)->count());
    }

    public function test_invoice_controller_rental_autofill_and_autogenerate_use_rent_amount(): void
    {
        $ajaxRes = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoices.ajax-data', ['type' => 'rental', 'id' => $this->rentalOne->id]));

        $ajaxRes->assertOk();
        $ajaxRes->assertJsonFragment(['unit_price' => 27000.0]);

        $autoRes = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoices.auto-generate', [
                'source_type' => 'rental',
                'source_id'   => $this->rentalTwo->id,
                'gst_mode'    => 'without_gst',
            ]));

        $autoRes->assertRedirect();
        $inv2 = Invoice::where('rental_id', $this->rentalTwo->id)->firstOrFail();
        $this->assertEquals(40000.0, (float) $inv2->total_amount);
    }

    public function test_firm_login_works_strictly_firm_based_and_blocks_cross_firm_access(): void
    {
        $firmSession = [
            'login_type'          => 'firm',
            'firm_id'             => $this->firmOne->id,
            'firm_name'           => $this->firmOne->firm_name,
            'financial_year_id'   => 1,
            'financial_year_name' => '2026-2027',
        ];

        // 1. Real Firm login (no Laravel Auth user) sees only Firm One's coming rents
        $indexRes = $this->withSession($firmSession)
            ->get(route('rental-invoices.index', ['month' => 'December', 'year' => 2026]));
        $indexRes->assertOk();
        $indexRes->assertSee('Rohan Mehta');
        $indexRes->assertDontSee('Kiran Patel');

        // 2. Create page scopes dropdowns strictly to Firm One and blocks Firm Two's rental
        $createRes = $this->withSession($firmSession)->get(route('rental-invoices.create'));
        $createRes->assertOk();
        $createRes->assertSee('Essa Developers');
        $createRes->assertDontSee('Alpha Builders');
        $this->assertSame([$this->firmOne->id], $createRes->viewData('firms')->pluck('id')->all());

        // Global data_isolation hides Firm Two's Rental from Firm One (404 / validation failure)
        $this->withSession($firmSession)
            ->get(route('rental-invoices.create', ['rental_id' => $this->rentalTwo->id]))
            ->assertNotFound();

        // 3. Firm One cannot quick-generate or store an invoice for Firm Two
        $quickCrossRes = $this->withSession($firmSession)
            ->post(route('rental-invoices.quick-generate'), [
                'rental_id' => $this->rentalTwo->id,
                'month'     => 'December',
                'year'      => 2026,
            ]);
        $this->assertTrue(in_array($quickCrossRes->getStatusCode(), [302, 403, 404], true));
        $this->assertDatabaseMissing('invoices', ['rental_id' => $this->rentalTwo->id]);

        $this->withSession($firmSession)
            ->post(route('rental-invoices.store'), [
                'rental_id'      => $this->rentalOne->id,
                'firm_id'        => $this->firmTwo->id,
                'invoice_no'     => 'INV-TAMPER-01',
                'billing_month'  => 'December',
                'billing_year'   => 2026,
                'invoice_date'   => '2026-12-01',
                'recipient_name' => 'Rohan Mehta',
                'items'          => [
                    ['item_description' => 'Rent', 'quantity' => 1, 'unit_price' => 25000],
                ],
            ])->assertForbidden();

        // 4. Firm One can generate & print its own invoice, while Firm Two's invoice is blocked (403)
        $this->withSession($firmSession)
            ->post(route('rental-invoices.quick-generate'), [
                'rental_id' => $this->rentalOne->id,
                'month'     => 'December',
                'year'      => 2026,
                'gst_mode'  => 'without_gst',
            ])->assertRedirect();

        $inv1 = Invoice::where('rental_id', $this->rentalOne->id)->firstOrFail();
        $this->withSession($firmSession)->get(route('invoices.print', $inv1->id))->assertOk()->assertSee('Essa Developers');

        // Create an invoice under Firm Two and ensure Firm One cannot view/print it
        $inv2 = Invoice::create([
            'firm_id'        => $this->firmTwo->id,
            'invoice_no'     => 'INV-DEL-ONLY-1',
            'invoice_type'   => 'rental',
            'invoice_date'   => '2026-12-01',
            'recipient_name' => 'Kiran Patel',
            'rental_id'      => $this->rentalTwo->id,
            'subtotal'       => 40000,
            'total_amount'   => 40000,
            'balance_amount' => 40000,
        ]);

        $this->withSession($firmSession)->get(route('invoices.print', $inv2->id))->assertForbidden();
        $this->withSession($firmSession)->get(route('invoices.show', $inv2->id))->assertForbidden();
    }

    public function test_pdf_and_invoice_hide_logo_when_firm_has_no_logo_image(): void
    {
        $inv = Invoice::create([
            'firm_id'        => $this->firmOne->id,
            'invoice_no'     => 'INV-NOLOGO-1',
            'invoice_type'   => 'rental',
            'invoice_date'   => '2026-12-01',
            'recipient_name' => 'Rohan Mehta',
            'rental_id'      => $this->rentalOne->id,
            'subtotal'       => 25000,
            'total_amount'   => 25000,
            'balance_amount' => 25000,
        ]);

        $res = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoices.print', $inv->id));

        $res->assertOk();
        $res->assertDontSee('class="inv-logo-img"', false);
        $res->assertDontSee('class="pdf-bar-logo-wrap"', false);
        $res->assertDontSee('images/logo 1.png', false);
        $res->assertDontSee('assets/logos/logo 1.png', false);

        // Shared pdf-header partial also omits logo wrapper when firm_logo is empty
        $headerHtml = view('admin.components.pdf-header', [
            'firm' => $this->firmOne,
            'title' => 'Sample Statement',
        ])->render();
        $this->assertStringNotContainsString('class="dph-logo-wrap"', $headerHtml);
        $this->assertStringNotContainsString('<img ', $headerHtml);
        $this->assertStringNotContainsString('images/logo', $headerHtml);

        // When firm_logo points to an existing file, resolveFirmLogoUrl resolves it and shows the logo
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('firms/essa-logo.png', 'fake-png');
        $this->firmOne->update(['firm_logo' => 'firms/essa-logo.png']);

        $this->assertNotNull(resolveFirmLogoUrl($this->firmOne));
        $headerWithLogo = view('admin.components.pdf-header', [
            'firm' => $this->firmOne->fresh(),
            'title' => 'Sample Statement',
        ])->render();
        $this->assertStringContainsString('class="dph-logo-wrap"', $headerWithLogo);
        $this->assertStringContainsString('essa-logo.png', $headerWithLogo);
    }
}
