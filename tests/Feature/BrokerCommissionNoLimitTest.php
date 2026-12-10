<?php

namespace Tests\Feature;

use App\Http\Requests\PropertyMasterRequest;
use App\Models\Firm;
use App\Models\PropertyMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BrokerCommissionNoLimitTest extends TestCase
{
    protected Firm $firm;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('property_masters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('property_name');
            $t->string('property_code')->nullable();
            $t->string('status')->default('active');
            $t->string('broker_commission_type')->nullable();
            $t->decimal('broker_commission_rate', 15, 2)->nullable();
            $t->decimal('broker_commission_amount', 15, 2)->default(0);
            $t->decimal('broker_commission_paid', 15, 2)->default(0);
            $t->decimal('broker_commission_due', 15, 2)->default(0);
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

        $adminRole = Role::create(['name' => 'Super Admin', 'description' => 'Admin']);
        $this->firm = Firm::create(['firm_name' => 'Test Firm', 'status' => 'active']);
        $this->admin = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@test.local',
            'password' => bcrypt('secret'),
            'role_id'  => $adminRole->id,
            'status'   => 'active',
        ]);
    }

    public function test_property_master_allows_fixed_brokerage_rate_above_1000_without_limit(): void
    {
        $this->actingAs($this->admin);

        $request = PropertyMasterRequest::create('/property-masters', 'POST', [
            'firm_id'                  => $this->firm->id,
            'property_name'            => 'Test Land',
            'status'                   => 'active',
            'broker_commission_type'   => 'fixed',
            'broker_commission_rate'   => 47000,
            'broker_commission_amount' => 47000,
            'broker_commission_paid'   => 47000,
            'broker_commission_due'    => 0,
        ]);

        $rules = $request->rules();
        $validator = Validator::make($request->all(), $rules);
        $this->assertFalse($validator->fails(), implode(', ', $validator->errors()->all()));

        // Large fixed brokerage like 25,00,000 is also accepted without max cap
        $largeValidator = Validator::make(array_merge($request->all(), [
            'broker_commission_rate'   => 2500000,
            'broker_commission_amount' => 2500000,
        ]), $rules);
        $this->assertFalse($largeValidator->fails());
    }

    public function test_property_master_and_sale_brokerage_due_inputs_are_editable(): void
    {
        $pmCreate = file_get_contents(resource_path('views/admin/property-masters/create.blade.php'));
        $pmEdit   = file_get_contents(resource_path('views/admin/property-masters/edit.blade.php'));
        $psCreate = file_get_contents(resource_path('views/admin/property-sales/create.blade.php'));
        $psEdit   = file_get_contents(resource_path('views/admin/property-sales/edit.blade.php'));

        $this->assertDoesNotMatchRegularExpression('/id="pm_broker_commission_due"[^>]*\breadonly\b/', $pmCreate);
        $this->assertDoesNotMatchRegularExpression('/id="pm_broker_commission_due"[^>]*\breadonly\b/', $pmEdit);
        $this->assertDoesNotMatchRegularExpression('/id="sale_broker_comm_due"[^>]*\breadonly\b/', $psCreate);
        $this->assertDoesNotMatchRegularExpression('/id="sale_broker_comm_due"[^>]*\breadonly\b/', $psEdit);
    }
}
