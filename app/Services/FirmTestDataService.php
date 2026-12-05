<?php

namespace App\Services;

use App\Models\AgriFarm;
use App\Models\Booking;
use App\Models\Broker;
use App\Models\Contractor;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Firm;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\Loan;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Models\PartnerShare;
use App\Models\Payment;
use App\Models\PaymentMode;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyMaster;
use App\Models\PropertySale;
use App\Models\PropertyType;
use App\Models\PurchaseOrder;
use App\Models\Rental;
use App\Models\RentalPayment;
use App\Models\Seller;
use App\Models\Tenant;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FirmTestDataService
{
    /**
     * Seed additive, isolated, idempotent testing data for every firm without
     * modifying, resetting, or deleting any existing records.
     *
     * @param int|null $onlyFirmId
     * @return array<int, array<string, mixed>>
     */
    public function seedForAllFirms(?int $onlyFirmId = null): array
    {
        $firmsQuery = Firm::orderBy('id');
        if ($onlyFirmId) {
            $firmsQuery->where('id', $onlyFirmId);
        } else {
            $active = Firm::where('status', 'active')->orderBy('id')->get();
            $firms = $active->isNotEmpty() ? $active : $firmsQuery->get();
        }

        if ($onlyFirmId) {
            $firms = $firmsQuery->get();
        }

        $summary = [];
        foreach ($firms as $firm) {
            $summary[] = DB::transaction(fn () => $this->seedForFirm($firm));
        }

        return $summary;
    }

    /**
     * Seed isolated [TSTxx] sample records across ERP modules for a single Firm.
     *
     * @return array<string, mixed>
     */
    public function seedForFirm(Firm $firm): array
    {
        $tag = 'TST' . str_pad((string) $firm->id, 2, '0', STR_PAD_LEFT);
        $created = 0;
        $today = Carbon::today();

        $paymentMode = Schema::hasTable('payment_modes')
            ? PaymentMode::firstOrCreate(['name' => 'Bank Transfer'], ['description' => 'NEFT / RTGS / IMPS', 'status' => 'active'])
            : null;

        $propertyType = Schema::hasTable('property_types')
            ? (PropertyType::first() ?: PropertyType::create(['name' => 'Plot', 'status' => 'active']))
            : null;

        $expenseCategory = Schema::hasTable('expense_categories')
            ? (ExpenseCategory::first() ?: ExpenseCategory::create(['name' => 'Site Material', 'status' => 'active']))
            : null;

        $seller = null;
        if (Schema::hasTable('sellers')) {
            [$seller, $wasCreated] = $this->findOrCreateModel(
                Seller::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Test Land Seller"],
                [
                    'seller_type'    => 'Individual',
                    'contact_person' => "[{$tag}] Seller Contact",
                    'mobile'         => '98000' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'city'           => $firm->city ?: 'Bharuch',
                    'state'          => $firm->state ?: 'Gujarat',
                    'status'         => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $vendor = null;
        if (Schema::hasTable('vendors')) {
            [$vendor, $wasCreated] = $this->findOrCreateModel(
                Vendor::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Test Material Vendor"],
                [
                    'mobile' => '98100' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'email'  => strtolower($tag) . '.vendor@example.test',
                    'city'   => $firm->city ?: 'Bharuch',
                    'status' => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $broker = null;
        if (Schema::hasTable('brokers')) {
            [$broker, $wasCreated] = $this->findOrCreateModel(
                Broker::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Test Channel Broker"],
                [
                    'mobile'                => '98200' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'email'                 => strtolower($tag) . '.broker@example.test',
                    'city'                  => $firm->city ?: 'Bharuch',
                    'commission_percentage' => 2.00,
                    'status'                => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $customer = null;
        if (Schema::hasTable('customers')) {
            [$customer, $wasCreated] = $this->findOrCreateModel(
                Customer::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Test Buyer Customer"],
                [
                    'mobile'        => '98300' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'email'         => strtolower($tag) . '.buyer@example.test',
                    'city'          => $firm->city ?: 'Bharuch',
                    'customer_type' => 'individual',
                    'status'        => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $tenant = null;
        if (Schema::hasTable('tenants')) {
            [$tenant, $wasCreated] = $this->findOrCreateModel(
                Tenant::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Test Commercial Tenant"],
                [
                    'mobile' => '98400' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'email'  => strtolower($tag) . '.tenant@example.test',
                    'city'   => $firm->city ?: 'Bharuch',
                    'status' => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $contractor = null;
        if (Schema::hasTable('contractors')) {
            [$contractor, $wasCreated] = $this->findOrCreateModel(
                Contractor::class,
                ['firm_id' => $firm->id, 'contractor_name' => "[{$tag}] Test Civil Contractor"],
                [
                    'mobile'          => '98500' . str_pad((string) ($firm->id % 100000), 5, '0', STR_PAD_LEFT),
                    'contract_amount' => 500000,
                    'paid_amount'     => 200000,
                    'due_amount'      => 300000,
                    'payment_status'  => 'partial',
                    'work_type'       => 'Civil & Boundary Wall',
                    'contract_date'   => $today->copy()->subDays(20)->toDateString(),
                    'status'          => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $propertyMaster = null;
        if (Schema::hasTable('property_masters')) {
            [$propertyMaster, $wasCreated] = $this->findOrCreateModel(
                PropertyMaster::class,
                ['firm_id' => $firm->id, 'property_code' => "{$tag}-PM"],
                [
                    'property_name'     => "[{$tag}] {$firm->firm_name} Test Estate",
                    'property_type'     => $propertyType?->name ?: 'Plot',
                    'purchase_price'    => 4500000,
                    'paid_amount'       => 2500000,
                    'due_amount'        => 2000000,
                    'purchase_date'     => $today->copy()->subDays(45)->toDateString(),
                    'total_area'        => 15000,
                    'area_unit'         => 'Sq.Ft',
                    'total_units_count' => 3,
                    'seller_id'         => $seller?->id,
                    'seller_name'       => $seller?->name,
                    'broker_id'         => $broker?->id,
                    'broker_name'       => $broker?->name,
                    'payment_status'    => 'partial',
                    'city'              => $firm->city ?: 'Bharuch',
                    'state'             => $firm->state ?: 'Gujarat',
                    'status'            => 'active',
                ]
            );
            $created += (int) $wasCreated;
        }

        $project = null;
        if (Schema::hasTable('projects')) {
            [$project, $wasCreated] = $this->findOrCreateModel(
                Project::class,
                ['firm_id' => $firm->id, 'project_code' => "{$tag}-PRJ"],
                [
                    'property_id'  => $propertyMaster?->id,
                    'project_name' => "[{$tag}] {$firm->firm_name} Test Residency",
                    'project_type' => 'Residential & Commercial',
                    'city'         => $firm->city ?: 'Bharuch',
                    'state'        => $firm->state ?: 'Gujarat',
                    'status'       => 'active',
                ]
            );
            $created += (int) $wasCreated;

            if ($propertyMaster && Schema::hasTable('project_property_master')) {
                $project->propertyMasters()->syncWithoutDetaching([$propertyMaster->id]);
            }
        }

        $propSold = $propBooked = $propRented = null;
        if (Schema::hasTable('properties')) {
            [$propSold, $c1] = $this->findOrCreateModel(
                Property::class,
                ['firm_id' => $firm->id, 'property_code' => "{$tag}-U101"],
                [
                    'property_master_id' => $propertyMaster?->id,
                    'project_id'         => $project?->id,
                    'property_type_id'   => $propertyType?->id,
                    'property_name'      => "[{$tag}] Unit 101 (Sold)",
                    'unit_no'            => "{$tag}-101",
                    'size'               => 1200,
                    'size_unit'          => 'Sq.Ft',
                    'price'              => 1800000,
                    'purchase_rate'      => 1000000,
                    'purchase_date'      => $today->copy()->subDays(35)->toDateString(),
                    'city'               => $firm->city ?: 'Bharuch',
                    'status'             => 'sold',
                ]
            );
            [$propBooked, $c2] = $this->findOrCreateModel(
                Property::class,
                ['firm_id' => $firm->id, 'property_code' => "{$tag}-U102"],
                [
                    'property_master_id' => $propertyMaster?->id,
                    'project_id'         => $project?->id,
                    'property_type_id'   => $propertyType?->id,
                    'property_name'      => "[{$tag}] Unit 102 (Booked)",
                    'unit_no'            => "{$tag}-102",
                    'size'               => 1100,
                    'size_unit'          => 'Sq.Ft',
                    'price'              => 1500000,
                    'purchase_rate'      => 900000,
                    'purchase_date'      => $today->copy()->subDays(35)->toDateString(),
                    'city'               => $firm->city ?: 'Bharuch',
                    'status'             => 'booked',
                ]
            );
            [$propRented, $c3] = $this->findOrCreateModel(
                Property::class,
                ['firm_id' => $firm->id, 'property_code' => "{$tag}-U103"],
                [
                    'property_master_id' => $propertyMaster?->id,
                    'project_id'         => $project?->id,
                    'property_type_id'   => $propertyType?->id,
                    'property_name'      => "[{$tag}] Unit 103 (Rented)",
                    'unit_no'            => "{$tag}-103",
                    'size'               => 1000,
                    'size_unit'          => 'Sq.Ft',
                    'price'              => 1400000,
                    'purchase_rate'      => 850000,
                    'purchase_date'      => $today->copy()->subDays(35)->toDateString(),
                    'city'               => $firm->city ?: 'Bharuch',
                    'status'             => 'rented',
                ]
            );
            $created += $c1 + $c2 + $c3;
        }

        $booking = null;
        if (Schema::hasTable('bookings') && $propBooked && $customer) {
            [$booking, $wasCreated] = $this->findOrCreateModel(
                Booking::class,
                ['firm_id' => $firm->id, 'transaction_ref' => "{$tag}-BK-01"],
                [
                    'property_id'      => $propBooked->id,
                    'booking_type'     => 'customer',
                    'customer_id'      => $customer->id,
                    'broker_id'        => $broker?->id,
                    'broker_name'      => $broker?->name,
                    'booking_date'     => $today->copy()->subDays(10)->toDateString(),
                    'total_amount'     => 1500000,
                    'discount_amount'  => 0,
                    'final_amount'     => 1500000,
                    'booking_amount'   => 300000,
                    'remaining_amount' => 1200000,
                    'payment_mode_id'  => $paymentMode?->id,
                    'payment_mode'     => $paymentMode?->name ?: 'Bank Transfer',
                    'status'           => 'confirmed',
                    'payment_status'   => 'partial',
                    'remarks'          => "[{$tag}] Automated testing booking advance",
                ]
            );
            $created += (int) $wasCreated;
        }

        $sale = null;
        if (Schema::hasTable('property_sales') && $propSold && $customer) {
            [$sale, $wasCreated] = $this->findOrCreateModel(
                PropertySale::class,
                ['firm_id' => $firm->id, 'invoice_no' => "{$tag}-SALE-01"],
                [
                    'property_id'      => $propSold->id,
                    'customer_id'      => $customer->id,
                    'seller_id'        => $seller?->id,
                    'seller_name'      => $seller?->name,
                    'broker_id'        => $broker?->id,
                    'broker_name'      => $broker?->name,
                    'sale_date'        => $today->copy()->subDays(12)->toDateString(),
                    'purchase_cost'    => 1000000,
                    'property_expenses'=> 50000,
                    'sale_amount'      => 1800000,
                    'taxable_amount'   => 1800000,
                    'grand_total'      => 1800000,
                    'booking_amount'   => 800000,
                    'remaining_amount' => 1000000,
                    'payment_status'   => 'partial',
                    'sale_status'      => 'sold',
                    'note'             => "[{$tag}] Automated testing property sale",
                ]
            );
            $created += (int) $wasCreated;

            if (Schema::hasTable('payments')) {
                [, $pmtCreated] = $this->findOrCreateModel(
                    Payment::class,
                    ['firm_id' => $firm->id, 'transaction_ref' => "{$tag}-PMT-01"],
                    [
                        'property_sale_id' => $sale->id,
                        'customer_id'      => $customer->id,
                        'property_id'      => $propSold->id,
                        'total_amount'     => 1800000,
                        'paid_amount'      => 800000,
                        'pending_amount'   => 1000000,
                        'payment_amount'   => 300000,
                        'payment_mode'     => 'bank_transfer',
                        'payment_date'     => $today->copy()->subDays(5)->toDateString(),
                        'status'           => 'received',
                        'remarks'          => "[{$tag}] Test installment receipt",
                    ]
                );
                $created += (int) $pmtCreated;
            }
        }

        $rental = null;
        if (Schema::hasTable('rentals') && $propRented) {
            [$rental, $wasCreated] = $this->findOrCreateModel(
                Rental::class,
                ['firm_id' => $firm->id, 'agreement_no' => "{$tag}-RA-01"],
                [
                    'property_id'        => $propRented->id,
                    'tenant_id'          => $tenant?->id,
                    'tenant_name'        => $tenant?->name ?: "[{$tag}] Test Tenant",
                    'tenant_mobile'      => $tenant?->mobile ?: '9840000000',
                    'rent_amount'        => 25000,
                    'security_deposit'   => 75000,
                    'maintenance_amount' => 2500,
                    'rent_start_date'    => $today->copy()->subMonths(2)->toDateString(),
                    'rent_end_date'      => $today->copy()->addMonths(10)->toDateString(),
                    'rent_due_date'      => 5,
                    'payment_status'     => 'paid',
                    'rental_status'      => 'active',
                    'remarks'            => "[{$tag}] Test lease agreement",
                ]
            );
            $created += (int) $wasCreated;

            if (Schema::hasTable('rental_payments')) {
                [, $rpCreated] = $this->findOrCreateModel(
                    RentalPayment::class,
                    ['firm_id' => $firm->id, 'rental_id' => $rental->id, 'remarks' => "[{$tag}] Test Rent Receipt"],
                    [
                        'property_id'        => $propRented->id,
                        'payment_month'      => $today->format('F'),
                        'payment_year'       => $today->year,
                        'rent_amount'        => 25000,
                        'maintenance_amount' => 2500,
                        'total_amount'       => 27500,
                        'paid_amount'        => 27500,
                        'pending_amount'     => 0,
                        'payment_date'       => $today->copy()->subDays(3)->toDateString(),
                        'payment_mode'       => 'bank_transfer',
                        'payment_status'     => 'paid',
                    ]
                );
                $created += (int) $rpCreated;
            }
        }

        if (Schema::hasTable('expenses')) {
            [, $expCreated] = $this->findOrCreateModel(
                Expense::class,
                ['firm_id' => $firm->id, 'reference_no' => "{$tag}-EXP-01"],
                [
                    'project_id'          => $project?->id,
                    'property_id'         => $propBooked?->id,
                    'vendor_id'           => $vendor?->id,
                    'expense_category_id' => $expenseCategory?->id,
                    'expense_category'    => $expenseCategory?->name ?: 'Site Material',
                    'expense_type'        => 'Project',
                    'expense_title'       => "[{$tag}] Test Site Development Expense",
                    'expense_date'        => $today->copy()->subDays(6)->toDateString(),
                    'amount'              => 75000,
                    'taxable_amount'      => 75000,
                    'grand_total'         => 75000,
                    'payment_mode'        => 'bank_transfer',
                    'paid_to'             => $vendor?->name ?: 'Supplier',
                    'approval_status'     => 'Approved',
                    'remarks'             => "[{$tag}] Automated test expense",
                ]
            );
            $created += (int) $expCreated;
        }

        if (Schema::hasTable('incomes')) {
            [, $incCreated] = $this->findOrCreateModel(
                Income::class,
                ['firm_id' => $firm->id, 'reference_no' => "{$tag}-INC-01"],
                [
                    'property_id'     => $propBooked?->id,
                    'income_date'     => $today->copy()->subDays(4)->toDateString(),
                    'income_type'     => 'Consulting & Allied Income',
                    'amount'          => 45000,
                    'payment_mode_id' => $paymentMode?->id,
                    'received_from'   => $customer?->name ?: "[{$tag}] Client",
                    'description'     => "[{$tag}] Automated testing income entry",
                    'status'          => 'received',
                ]
            );
            $created += (int) $incCreated;
        }

        if (Schema::hasTable('materials')) {
            $matCat = null;
            if (Schema::hasTable('material_categories')) {
                [$matCat, $mcCreated] = $this->findOrCreateModel(
                    MaterialCategory::class,
                    ['firm_id' => $firm->id, 'category_name' => "[{$tag}] Cement & Concrete"],
                    ['project_id' => $project?->id, 'status' => 'active']
                );
                $created += (int) $mcCreated;
            }
            [, $matCreated] = $this->findOrCreateModel(
                Material::class,
                ['firm_id' => $firm->id, 'material_name' => "[{$tag}] OPC 53 Cement Bags"],
                [
                    'project_id'           => $project?->id,
                    'contractor_id'        => $contractor?->id,
                    'material_category_id' => $matCat?->id,
                    'unit'                 => 'Bags',
                    'unit_price'           => 400,
                    'total_price'          => 40000,
                    'opening_stock'        => 100,
                    'current_stock'        => 100,
                    'minimum_stock'        => 20,
                    'status'               => 'active',
                ]
            );
            $created += (int) $matCreated;
        }

        if (Schema::hasTable('purchase_orders') && $vendor) {
            [, $poCreated] = $this->findOrCreateModel(
                PurchaseOrder::class,
                ['firm_id' => $firm->id, 'po_number' => "{$tag}-PO-01"],
                [
                    'project_id'     => $project?->id,
                    'contractor_id'  => $contractor?->id,
                    'vendor_id'      => $vendor->id,
                    'supplier_name'  => $vendor->name,
                    'po_date'        => $today->copy()->subDays(15)->toDateString(),
                    'delivery_date'  => $today->copy()->subDays(8)->toDateString(),
                    'status'         => 'approved',
                    'sub_total'      => 120000,
                    'taxable_amount' => 120000,
                    'grand_total'    => 120000,
                    'remarks'        => "[{$tag}] Automated testing PO",
                ]
            );
            $created += (int) $poCreated;
        }

        if (Schema::hasTable('invoices') && $customer) {
            [, $invCreated] = $this->findOrCreateModel(
                Invoice::class,
                ['firm_id' => $firm->id, 'invoice_no' => "{$tag}-INV-01"],
                [
                    'project_id'       => $project?->id,
                    'invoice_type'     => 'Property Sale',
                    'invoice_date'     => $today->copy()->subDays(9)->toDateString(),
                    'due_date'         => $today->copy()->addDays(21)->toDateString(),
                    'customer_id'      => $customer->id,
                    'property_sale_id' => $sale?->id,
                    'recipient_name'   => $customer->name,
                    'recipient_phone'  => $customer->mobile,
                    'subtotal'         => 500000,
                    'total_amount'     => 500000,
                    'paid_amount'      => 300000,
                    'balance_amount'   => 200000,
                    'payment_status'   => 'partial',
                    'payment_mode'     => 'Bank Transfer',
                    'payment_mode_id'  => $paymentMode?->id,
                    'status'           => 'issued',
                    'notes'            => "[{$tag}] Automated testing invoice",
                ]
            );
            $created += (int) $invCreated;
        }

        if (Schema::hasTable('loans')) {
            [, $loanCreated] = $this->findOrCreateModel(
                Loan::class,
                ['firm_id' => $firm->id, 'bank_name' => "[{$tag}] HDFC Bank Test Loan"],
                [
                    'loan_nature'      => 'taken',
                    'loan_type'        => 'Project Finance',
                    'has_emi'          => true,
                    'property_id'      => $propSold?->id,
                    'payment_mode_id'  => $paymentMode?->id,
                    'loan_amount'      => 1000000,
                    'interest_rate'    => 9.25,
                    'emi_amount'       => 25000,
                    'loan_start_date'  => $today->copy()->subMonths(1)->toDateString(),
                    'loan_end_date'    => $today->copy()->addMonths(47)->toDateString(),
                    'total_emi_months' => 48,
                    'paid_amount'      => 25000,
                    'pending_amount'   => 975000,
                    'loan_status'      => 'active',
                    'remarks'          => "[{$tag}] Automated testing loan",
                ]
            );
            $created += (int) $loanCreated;
        }

        if (Schema::hasTable('agri_farms')) {
            [, $agriCreated] = $this->findOrCreateModel(
                AgriFarm::class,
                ['firm_id' => $firm->id, 'farm_name' => "[{$tag}] Test Agri Farm"],
                [
                    'property_id'       => $propRented?->id,
                    'project_id'        => $project?->id,
                    'owner_seller_name' => $seller?->name,
                    'district'          => $firm->city ?: 'Bharuch',
                    'land_area'         => 5.5,
                    'area_unit'         => 'Acres',
                    'farm_type'         => 'Orchard',
                    'start_date'        => $today->copy()->subDays(30)->toDateString(),
                    'status'            => 'Active',
                    'notes'             => "[{$tag}] Automated testing agri farm",
                ]
            );
            $created += (int) $agriCreated;
        }

        if (Schema::hasTable('partners') && Schema::hasTable('partner_shares')) {
            [$paperPartner, $p1] = $this->findOrCreateModel(
                Partner::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Paper Partner"],
                ['is_silent' => false, 'status' => 'active', 'notes' => "[{$tag}] Test paper partner"]
            );
            [$silentPartner, $p2] = $this->findOrCreateModel(
                Partner::class,
                ['firm_id' => $firm->id, 'name' => "[{$tag}] Silent Partner"],
                ['is_silent' => true, 'status' => 'active', 'notes' => "[{$tag}] Test silent partner"]
            );
            $created += $p1 + $p2;

            // Keep share caps safe per firm so existing allocations are never exceeded
            $allocated = (float) PartnerShare::where('firm_id', $firm->id)
                ->where('scope_type', PartnerShare::SCOPE_FIRM)
                ->where('status', 'active')
                ->whereNotIn('partner_id', [$paperPartner->id, $silentPartner->id])
                ->sum('share_percentage');

            $remainingPct = max(0.0, 100.0 - $allocated);
            $paperPct = min(25.0, $remainingPct);
            $silentPct = min(15.0, max(0.0, $remainingPct - $paperPct));

            if ($paperPct > 0) {
                [$paperShare, $s1] = $this->findOrCreateModel(
                    PartnerShare::class,
                    [
                        'firm_id'    => $firm->id,
                        'partner_id' => $paperPartner->id,
                        'scope_type' => PartnerShare::SCOPE_FIRM,
                    ],
                    [
                        'share_percentage' => $paperPct,
                        'effective_from'   => $today->copy()->subDays(30)->toDateString(),
                        'status'           => 'active',
                        'notes'            => "[{$tag}] Test Firm Share",
                    ]
                );
                $created += (int) $s1;

                if (Schema::hasTable('partner_payouts')) {
                    [, $poCreated] = $this->findOrCreateModel(
                        PartnerPayout::class,
                        ['firm_id' => $firm->id, 'partner_id' => $paperPartner->id, 'reference_no' => "{$tag}-PP-01"],
                        [
                            'partner_share_id' => $paperShare->id,
                            'payout_date'      => $today->copy()->subDays(2)->toDateString(),
                            'amount'           => 50000,
                            'payment_mode_id'  => $paymentMode?->id,
                            'payment_mode'     => $paymentMode?->name ?: 'Bank Transfer',
                            'remarks'          => "[{$tag}] Test Partner Profit Payout",
                        ]
                    );
                    $created += (int) $poCreated;
                }
            }

            if ($silentPct > 0) {
                [, $s2] = $this->findOrCreateModel(
                    PartnerShare::class,
                    [
                        'firm_id'    => $firm->id,
                        'partner_id' => $silentPartner->id,
                        'scope_type' => PartnerShare::SCOPE_FIRM,
                    ],
                    [
                        'share_percentage' => $silentPct,
                        'effective_from'   => $today->copy()->subDays(30)->toDateString(),
                        'status'           => 'active',
                        'notes'            => "[{$tag}] Test Silent Share",
                    ]
                );
                $created += (int) $s2;
            }
        }

        return [
            'firm_id'   => $firm->id,
            'firm_name' => $firm->firm_name,
            'tag'       => $tag,
            'created'   => $created,
        ];
    }

    /**
     * Find an existing isolated record or create it without modifying existing records.
     *
     * @param class-string $modelClass
     * @param array<string, mixed> $match
     * @param array<string, mixed> $attributes
     * @return array{0: mixed, 1: bool}
     */
    private function findOrCreateModel(string $modelClass, array $match, array $attributes): array
    {
        $query = $modelClass::withoutGlobalScope('data_isolation');
        foreach ($match as $col => $val) {
            $query->where($col, $val);
        }

        $existing = $query->first();
        if ($existing) {
            return [$existing, false];
        }

        return [$modelClass::create(array_merge($match, $attributes)), true];
    }
}
