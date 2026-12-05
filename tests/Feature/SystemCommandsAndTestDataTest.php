<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Firm;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Models\PartnerShare;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertySale;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemCommandsAndTestDataTest extends TestCase
{
    protected User $admin;
    protected User $staff;
    protected Firm $firmOne;
    protected Firm $firmTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSqliteSchema();

        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_11_27_160000_create_partner_profit_sharing_tables.php',
        ]);

        $adminRole = Role::create(['name' => 'Super Admin', 'description' => 'Admin']);
        $staffRole = Role::create(['name' => 'Staff', 'description' => 'Staff']);

        $this->firmOne = Firm::create(['firm_name' => 'DELAWALA PROPERTIES', 'status' => 'active']);
        $this->firmTwo = Firm::create(['firm_name' => 'ESSA DEVELOPERS', 'status' => 'active']);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@delawala.test',
            'password' => bcrypt('secret'),
            'role_id'  => $adminRole->id,
            'status'   => 'active',
        ]);

        $this->staff = User::create([
            'name'     => 'Staff User',
            'email'    => 'staff@delawala.test',
            'password' => bcrypt('secret'),
            'role_id'  => $staffRole->id,
            'firm_id'  => $this->firmOne->id,
            'role'     => 'staff',
            'status'   => 'active',
        ]);
    }

    private function createMinimalSqliteSchema(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('role_name')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('key')->nullable();
            $t->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
            $t->timestamps();
        });

        Schema::create('firms', function (Blueprint $t) {
            $t->id();
            $t->string('firm_name');
            $t->string('city')->nullable();
            $t->string('state')->nullable();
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
            $t->string('role')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('payment_modes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('description')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('property_types', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('sellers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('seller_type')->nullable();
            $t->string('contact_person')->nullable();
            $t->string('mobile')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('mobile')->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('brokers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('mobile')->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->decimal('commission_percentage', 8, 2)->default(0);
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('mobile')->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('customer_type')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('mobile')->nullable();
            $t->string('email')->nullable();
            $t->string('city')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('contractors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('contractor_name');
            $t->string('mobile')->nullable();
            $t->decimal('contract_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('due_amount', 15, 2)->default(0);
            $t->string('payment_status')->nullable();
            $t->string('work_type')->nullable();
            $t->date('contract_date')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('property_masters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('property_name');
            $t->string('property_code')->nullable();
            $t->string('property_type')->nullable();
            $t->decimal('purchase_price', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('due_amount', 15, 2)->default(0);
            $t->date('purchase_date')->nullable();
            $t->decimal('total_area', 15, 2)->default(0);
            $t->string('area_unit')->nullable();
            $t->integer('total_units_count')->default(0);
            $t->foreignId('seller_id')->nullable();
            $t->string('seller_name')->nullable();
            $t->foreignId('broker_id')->nullable();
            $t->string('broker_name')->nullable();
            $t->string('payment_status')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->string('project_name');
            $t->string('project_code')->nullable();
            $t->string('project_type')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_master_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->foreignId('property_type_id')->nullable();
            $t->string('property_code')->nullable();
            $t->string('property_name');
            $t->string('unit_no')->nullable();
            $t->decimal('size', 12, 2)->default(0);
            $t->string('size_unit')->nullable();
            $t->decimal('price', 15, 2)->default(0);
            $t->decimal('purchase_rate', 15, 2)->default(0);
            $t->date('purchase_date')->nullable();
            $t->string('city')->nullable();
            $t->string('status')->default('available');
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->string('booking_type')->nullable();
            $t->foreignId('customer_id')->nullable();
            $t->foreignId('broker_id')->nullable();
            $t->string('broker_name')->nullable();
            $t->date('booking_date')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('discount_amount', 15, 2)->default(0);
            $t->decimal('final_amount', 15, 2)->default(0);
            $t->decimal('booking_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->foreignId('payment_mode_id')->nullable();
            $t->string('payment_mode')->nullable();
            $t->string('transaction_ref')->nullable();
            $t->string('status')->default('confirmed');
            $t->string('payment_status')->default('pending');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('property_sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('customer_id')->nullable();
            $t->foreignId('seller_id')->nullable();
            $t->string('seller_name')->nullable();
            $t->foreignId('broker_id')->nullable();
            $t->string('broker_name')->nullable();
            $t->date('sale_date')->nullable();
            $t->string('invoice_no')->nullable();
            $t->decimal('purchase_cost', 15, 2)->default(0);
            $t->decimal('property_expenses', 15, 2)->default(0);
            $t->decimal('sale_amount', 15, 2)->default(0);
            $t->decimal('taxable_amount', 15, 2)->default(0);
            $t->decimal('grand_total', 15, 2)->default(0);
            $t->decimal('booking_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->string('payment_status')->default('pending');
            $t->string('sale_status')->default('sold');
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_sale_id')->nullable();
            $t->foreignId('customer_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('pending_amount', 15, 2)->default(0);
            $t->decimal('payment_amount', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->string('transaction_ref')->nullable();
            $t->date('payment_date')->nullable();
            $t->string('status')->default('received');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('rentals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('tenant_id')->nullable();
            $t->string('agreement_no')->nullable();
            $t->string('tenant_name')->nullable();
            $t->string('tenant_mobile')->nullable();
            $t->decimal('rent_amount', 15, 2)->default(0);
            $t->decimal('security_deposit', 15, 2)->default(0);
            $t->decimal('maintenance_amount', 15, 2)->default(0);
            $t->date('rent_start_date')->nullable();
            $t->date('rent_end_date')->nullable();
            $t->integer('rent_due_date')->nullable();
            $t->string('payment_status')->nullable();
            $t->string('rental_status')->nullable();
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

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
            $t->string('payment_status')->default('paid');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('vendor_id')->nullable();
            $t->foreignId('expense_category_id')->nullable();
            $t->string('expense_category')->nullable();
            $t->string('expense_type')->nullable();
            $t->string('expense_title')->nullable();
            $t->date('expense_date')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->decimal('taxable_amount', 15, 2)->default(0);
            $t->decimal('grand_total', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->string('reference_no')->nullable();
            $t->string('paid_to')->nullable();
            $t->string('approval_status')->default('Approved');
            $t->text('remarks')->nullable();
            $t->timestamps();
        });

        Schema::create('incomes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->date('income_date')->nullable();
            $t->string('income_type')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->foreignId('payment_mode_id')->nullable();
            $t->string('received_from')->nullable();
            $t->string('reference_no')->nullable();
            $t->text('description')->nullable();
            $t->string('status')->default('received');
            $t->timestamps();
        });

        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->integer('expiration');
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

    public function test_system_commands_require_admin_and_valid_env_password(): void
    {
        // Firm and Staff users cannot open or invoke System Commands
        $this->withSession(['login_type' => 'firm', 'firm_id' => $this->firmOne->id])
            ->get(route('system-commands.index'))
            ->assertStatus(403);

        $this->flushSession();
        $this->actingAs($this->staff)
            ->withSession(['login_type' => 'admin'])
            ->get(route('system-commands.index'))
            ->assertStatus(403);

        // Admin access works
        Config::set('app.system_command_password', '');
        $this->flushSession();
        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->get(route('system-commands.index'))
            ->assertStatus(200)
            ->assertSee('Set SYSTEM_COMMAND_PASSWORD in .env');

        // Running while unconfigured fails cleanly
        $this->post(route('system-commands.run'), [
            'action'           => 'view:clear',
            'command_password' => 'anything',
        ])->assertSessionHas('command_error');

        // Configure secret password
        Config::set('app.system_command_password', 'StrongSecret#2026');
        RateLimiter::clear('system-cmd-auth:' . $this->admin->id . '|127.0.0.1');

        // Wrong password rejected and logged
        $this->post(route('system-commands.run'), [
            'action'           => 'view:clear',
            'command_password' => 'wrong-pass',
        ])->assertSessionHasErrors('command_password');

        $this->assertDatabaseHas('audit_logs', [
            'module_name' => 'System Commands',
            'action_type' => 'Auth Failed',
        ]);

        // Disallowed command blocked by allow-list validation
        $this->post(route('system-commands.run'), [
            'action'           => 'migrate:fresh',
            'command_password' => 'StrongSecret#2026',
        ])->assertSessionHasErrors('action');

        // Correct password runs allow-listed command cleanly
        $this->post(route('system-commands.run'), [
            'action'           => 'view:clear',
            'command_password' => 'StrongSecret#2026',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('audit_logs', [
            'module_name' => 'System Commands',
            'action_type' => 'Execute Command',
        ]);

        // CLI command validates password too
        $this->artisan('system:maintenance', ['action' => 'view:clear', '--password' => 'wrong'])
            ->assertExitCode(1);

        $this->artisan('system:maintenance', ['action' => 'view:clear', '--password' => 'StrongSecret#2026'])
            ->assertExitCode(0);
    }

    public function test_seed_firms_command_adds_isolated_test_data_for_each_firm_idempotently(): void
    {
        // Pre-existing client data must never be modified or removed
        $realCustomer = Customer::create([
            'firm_id' => $this->firmOne->id,
            'name'    => 'Real Client Forever',
            'mobile'  => '9999900000',
            'status'  => 'active',
        ]);

        Config::set('app.system_command_password', 'StrongSecret#2026');

        $this->actingAs($this->admin)
            ->withSession(['login_type' => 'admin'])
            ->post(route('system-commands.run'), [
                'action'           => 'test:seed-firms',
                'command_password' => 'StrongSecret#2026',
            ])
            ->assertSessionHas('success');

        // Both Firm #1 and Firm #2 received isolated [TSTxx] data across modules
        foreach ([$this->firmOne, $this->firmTwo] as $firm) {
            $tag = 'TST' . str_pad((string) $firm->id, 2, '0', STR_PAD_LEFT);

            $this->assertTrue(Project::where('firm_id', $firm->id)->where('project_code', "{$tag}-PRJ")->exists());
            $this->assertEquals(3, Property::where('firm_id', $firm->id)->where('property_code', 'like', "{$tag}-U%")->count());
            $this->assertTrue(Booking::where('firm_id', $firm->id)->where('transaction_ref', "{$tag}-BK-01")->exists());
            $this->assertTrue(PropertySale::where('firm_id', $firm->id)->where('invoice_no', "{$tag}-SALE-01")->exists());
            $this->assertEquals(1, Partner::where('firm_id', $firm->id)->where('name', "[{$tag}] Paper Partner")->count());
            $this->assertEquals(1, Partner::where('firm_id', $firm->id)->where('name', "[{$tag}] Silent Partner")->count());
            $this->assertTrue(PartnerShare::where('firm_id', $firm->id)->exists());
            $this->assertTrue(PartnerPayout::where('firm_id', $firm->id)->where('reference_no', "{$tag}-PP-01")->exists());
        }

        // Pre-existing client record remains completely intact
        $this->assertDatabaseHas('customers', [
            'id'      => $realCustomer->id,
            'firm_id' => $this->firmOne->id,
            'name'    => 'Real Client Forever',
        ]);

        $totalProjectsAfterFirst = Project::count();
        $totalBookingsAfterFirst = Booking::count();

        // Running again is idempotent (creates 0 duplicates)
        $this->artisan('test:seed-firms')
            ->expectsOutputToContain('0 new test record(s) created')
            ->assertExitCode(0);

        $this->assertSame($totalProjectsAfterFirst, Project::count());
        $this->assertSame($totalBookingsAfterFirst, Booking::count());
    }
}
