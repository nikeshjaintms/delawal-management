<?php

namespace Tests\Feature;

use App\Models\Firm;
use App\Models\Invoice;
use App\Models\InvoiceItemType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceItemTypeMasterTest extends TestCase
{
    protected User $admin;
    protected Firm $firmOne;
    protected Firm $firmTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSqliteSchema();

        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_12_22_120000_create_invoice_item_types_table.php',
        ]);

        $adminRole = Role::create(['name' => 'Super Admin', 'description' => 'Full Access']);

        $this->firmOne = Firm::create([
            'firm_name' => 'Essa Developers',
            'status'    => 'active',
        ]);
        $this->firmTwo = Firm::create([
            'firm_name' => 'Alpha Builders',
            'status'    => 'active',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin-iit@example.test',
            'password' => bcrypt('password'),
            'role_id'  => $adminRole->id,
            'firm_id'  => $this->firmOne->id,
            'status'   => 'active',
        ]);
    }

    private function createSqliteSchema(): void
    {
        Schema::create('roles', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('description')->nullable(), $t->timestamps()]);
        Schema::create('permissions', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('slug')->nullable(), $t->timestamps()]);
        Schema::create('role_permissions', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('role_id'), $t->unsignedBigInteger('permission_id'), $t->timestamps()]);
        Schema::create('firms', fn (Blueprint $t) => [$t->id(), $t->string('firm_name'), $t->string('firm_logo')->nullable(), $t->string('digital_signature')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('email')->unique(), $t->string('password'), $t->foreignId('role_id')->nullable(), $t->foreignId('firm_id')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('projects', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('project_name'), $t->string('project_code')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('customers', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('name'), $t->string('mobile')->nullable(), $t->string('email')->nullable(), $t->string('address')->nullable(), $t->string('gst_no')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('tenants', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('name'), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('contractors', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('contractor_name')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('vendors', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->string('name')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('property_sales', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->foreignId('customer_id')->nullable(), $t->foreignId('property_id')->nullable(), $t->string('agreement_no')->nullable(), $t->decimal('sale_amount', 15, 2)->default(0), $t->timestamps()]);
        Schema::create('bookings', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->foreignId('customer_id')->nullable(), $t->foreignId('property_id')->nullable(), $t->string('booking_code')->nullable(), $t->decimal('final_amount', 15, 2)->default(0), $t->timestamps()]);
        Schema::create('rentals', fn (Blueprint $t) => [$t->id(), $t->foreignId('firm_id')->nullable(), $t->foreignId('tenant_id')->nullable(), $t->foreignId('property_id')->nullable(), $t->string('agreement_no')->nullable(), $t->string('tenant_name')->nullable(), $t->decimal('rent_amount', 15, 2)->default(0), $t->timestamps()]);
        Schema::create('payment_modes', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('financial_years', fn (Blueprint $t) => [$t->id(), $t->string('year_name'), $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('invoice_settings', fn (Blueprint $t) => [$t->id(), $t->string('sales_prefix')->default('INV'), $t->string('rental_prefix')->default('RNT'), $t->string('payment_prefix')->default('PAY'), $t->integer('current_number')->default(1), $t->unsignedBigInteger('financial_year_id')->nullable(), $t->string('status')->default('active'), $t->timestamps()]);
        Schema::create('tax_gst_setting_firm', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('invoice_setting_id'), $t->unsignedBigInteger('firm_id'), $t->timestamps()]);

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->string('invoice_no')->unique();
            $t->string('invoice_type')->default('custom');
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
            $t->string('item_type')->default('custom');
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

        Schema::create('invoice_payments', fn (Blueprint $t) => [$t->id(), $t->foreignId('invoice_id'), $t->date('payment_date'), $t->decimal('amount', 15, 2)->default(0), $t->timestamps()]);
        Schema::create('audit_logs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id')->nullable(), $t->string('user_name')->nullable(), $t->string('user_role')->nullable(), $t->string('module_name')->nullable(), $t->string('action_type')->nullable(), $t->text('description')->nullable(), $t->string('ip_address')->nullable(), $t->timestamps()]);
    }

    public function test_default_item_types_seeded_and_admin_can_crud_master(): void
    {
        $this->assertTrue(InvoiceItemType::where('code', 'plot_unit')->exists());
        $this->assertTrue(InvoiceItemType::where('code', 'custom')->exists());

        // Master page renders with sidebar links
        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoice-item-types.index'))
            ->assertOk()
            ->assertSee('Invoice Item Types')
            ->assertSee('Item Type Master')
            ->assertSee('Plot / Unit')
            ->assertSee('Custom Item');

        // AJAX Quick Add from /invoices/create
        $jsonRes = $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->postJson(route('invoice-item-types.store'), [
                'name'            => 'Parking Charge',
                'default_hsn_sac' => '997299',
                'default_unit'    => 'Slot',
            ]);

        $jsonRes->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_type.code', 'parking_charge')
            ->assertJsonPath('item_type.name', 'Parking Charge');

        // New item type appears in Generate Invoice dropdown
        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('Parking Charge')
            ->assertSee('value="parking_charge"', false);

        // Update & Delete via Master
        $created = InvoiceItemType::where('code', 'parking_charge')->firstOrFail();
        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->put(route('invoice-item-types.update', $created->id), [
                'name'            => 'Covered Parking Fee',
                'default_hsn_sac' => '997299',
                'default_unit'    => 'Slot',
                'status'          => 'active',
                'sort_order'      => 15,
            ])->assertRedirect(route('invoice-item-types.index'));

        $this->assertDatabaseHas('invoice_item_types', [
            'id'   => $created->id,
            'name' => 'Covered Parking Fee',
        ]);

        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->delete(route('invoice-item-types.destroy', $created->id))
            ->assertRedirect(route('invoice-item-types.index'));

        $this->assertDatabaseMissing('invoice_item_types', ['id' => $created->id]);
    }

    public function test_firm_isolation_for_custom_item_types_and_edit_invoice_preserves_legacy_code(): void
    {
        $firmOneSession = [
            'login_type' => 'firm',
            'firm_id'    => $this->firmOne->id,
            'firm_name'  => $this->firmOne->firm_name,
        ];

        $otherFirmType = InvoiceItemType::create([
            'firm_id'      => $this->firmTwo->id,
            'code'         => 'alpha_exclusive',
            'name'         => 'Alpha Exclusive Fee',
            'default_unit' => 'Nos',
            'status'       => 'active',
        ]);

        // Firm One adds its own custom item type -> auto-scoped to Firm One
        $this->withSession($firmOneSession)
            ->postJson(route('invoice-item-types.store'), [
                'name'    => 'Clubhouse Membership',
                'firm_id' => $this->firmTwo->id, // tampered firm_id ignored for firm session
            ])->assertCreated()
            ->assertJsonPath('item_type.firm_id', $this->firmOne->id);

        // Firm One sees Global + Own, NEVER Alpha's custom type
        $this->withSession($firmOneSession)
            ->get(route('invoice-item-types.index'))
            ->assertOk()
            ->assertSee('Clubhouse Membership')
            ->assertDontSee('Alpha Exclusive Fee');

        // Firm One cannot edit or delete Global system default OR Firm Two's type
        $globalType = InvoiceItemType::where('code', 'plot_unit')->firstOrFail();
        $this->withSession($firmOneSession)
            ->put(route('invoice-item-types.update', $globalType->id), [
                'name'   => 'Hacked Plot',
                'status' => 'active',
            ])->assertForbidden();

        $this->withSession($firmOneSession)
            ->delete(route('invoice-item-types.destroy', $otherFirmType->id))
            ->assertForbidden();

        // Edit Invoice renders both master types and preserves legacy 'rental' item_type
        $inv = Invoice::create([
            'firm_id'        => $this->firmOne->id,
            'invoice_no'     => 'INV-LEGACY-1',
            'invoice_type'   => 'rental',
            'invoice_date'   => '2026-12-01',
            'recipient_name' => 'Tenant',
            'subtotal'       => 1000,
            'total_amount'   => 1000,
            'balance_amount' => 1000,
        ]);
        $inv->items()->create([
            'item_type'        => 'rental',
            'item_description' => 'Monthly Rent',
            'quantity'         => 1,
            'unit_price'       => 1000,
            'total_price'      => 1000,
        ]);

        $this->withSession($firmOneSession)
            ->get(route('invoices.edit', $inv->id))
            ->assertOk()
            ->assertSee('Clubhouse Membership')
            ->assertSee('value="rental" selected', false);
    }
}
