<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('invoice_item_types')) {
            Schema::create('invoice_item_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('firm_id')->nullable()->constrained('firms')->nullOnDelete();
                $table->string('code', 60)->unique();
                $table->string('name', 120);
                $table->string('default_hsn_sac', 30)->nullable();
                $table->string('default_unit', 30)->nullable()->default('Nos');
                $table->string('status', 20)->default('active');
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            ['code' => 'plot_unit',   'name' => 'Plot / Unit',    'default_hsn_sac' => '9954',   'default_unit' => 'Sq.Ft', 'sort_order' => 1],
            ['code' => 'rent_month',  'name' => 'Rent / Lease',   'default_hsn_sac' => '997212', 'default_unit' => 'Month', 'sort_order' => 2],
            ['code' => 'labour_work', 'name' => 'Labour Work',    'default_hsn_sac' => '9954',   'default_unit' => 'Nos',   'sort_order' => 3],
            ['code' => 'material',    'name' => 'Material',       'default_hsn_sac' => '',       'default_unit' => 'Nos',   'sort_order' => 4],
            ['code' => 'service',     'name' => 'Service Charge', 'default_hsn_sac' => '9972',   'default_unit' => 'Nos',   'sort_order' => 5],
            ['code' => 'custom',      'name' => 'Custom Item',    'default_hsn_sac' => '',       'default_unit' => 'Nos',   'sort_order' => 6],
        ];

        foreach ($defaults as $row) {
            $exists = DB::table('invoice_item_types')->where('code', $row['code'])->exists();
            if (!$exists) {
                DB::table('invoice_item_types')->insert([
                    'firm_id'         => null,
                    'code'            => $row['code'],
                    'name'            => $row['name'],
                    'default_hsn_sac' => $row['default_hsn_sac'],
                    'default_unit'    => $row['default_unit'],
                    'status'          => 'active',
                    'sort_order'      => $row['sort_order'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_item_types');
    }
};
