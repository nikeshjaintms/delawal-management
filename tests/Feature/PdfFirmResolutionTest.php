<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Firm;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertySale;
use App\Models\Rental;
use App\Models\RentalPayment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PdfFirmResolutionTest extends TestCase
{
    protected Firm $topFirm;
    protected Firm $essaFirm;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createMinimalSchema();

        $adminRole = Role::create(['name' => 'Super Admin', 'description' => 'Admin']);

        $this->topFirm = Firm::create([
            'firm_name' => 'DELAWALA PROPERTIES',
            'status'    => 'active',
        ]);

        $this->essaFirm = Firm::create([
            'firm_name' => 'ESSA DEVELOPERS',
            'status'    => 'active',
        ]);

        $this->admin = User::create([
            'name'     => 'Admin User',
            'email'    => 'admin@test.local',
            'password' => bcrypt('secret'),
            'role_id'  => $adminRole->id,
            'firm_id'  => null,
            'status'   => 'active',
        ]);
    }

    private function createMinimalSchema(): void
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
            $t->string('owner_name')->nullable();
            $t->string('email')->nullable();
            $t->string('mobile')->nullable();
            $t->string('address')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('pincode')->nullable();
            $t->string('gst_no')->nullable();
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
            $t->string('role')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('project_name');
            $t->timestamps();
        });

        Schema::create('property_masters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('property_name');
            $t->timestamps();
        });

        Schema::create('properties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->foreignId('property_master_id')->nullable();
            $t->string('property_name');
            $t->string('property_code')->nullable();
            $t->timestamps();
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->string('name');
            $t->string('mobile')->nullable();
            $t->string('status')->default('active');
            $t->timestamps();
        });

        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('customer_id')->nullable();
            $t->string('booking_code')->nullable();
            $t->date('booking_date')->nullable();
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->decimal('final_amount', 15, 2)->default(0);
            $t->decimal('booking_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->string('status')->default('confirmed');
            $t->string('payment_status')->default('pending');
            $t->timestamps();
        });

        Schema::create('property_sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->foreignId('customer_id')->nullable();
            $t->string('agreement_no')->nullable();
            $t->date('sale_date')->nullable();
            $t->decimal('sale_amount', 15, 2)->default(0);
            $t->decimal('booking_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->string('sale_status')->default('sold');
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('project_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->date('expense_date')->nullable();
            $t->string('expense_title')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->string('approval_status')->default('Approved');
            $t->timestamps();
        });

        Schema::create('rentals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->string('agreement_no')->nullable();
            $t->decimal('rent_amount', 15, 2)->default(0);
            $t->decimal('security_deposit', 15, 2)->default(0);
            $t->string('rental_status')->default('active');
            $t->timestamps();
        });

        Schema::create('rental_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('rental_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->decimal('rent_amount', 15, 2)->default(0);
            $t->decimal('maintenance_amount', 15, 2)->default(0);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('pending_amount', 15, 2)->default(0);
            $t->string('payment_mode')->nullable();
            $t->string('payment_status')->default('paid');
            $t->date('payment_date')->nullable();
            $t->timestamps();
        });

        Schema::create('incomes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_id')->nullable();
            $t->decimal('amount', 15, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('booking_property', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('booking_id');
            $t->unsignedBigInteger('property_id');
            $t->timestamps();
        });

        Schema::create('property_sale_property', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('property_sale_id');
            $t->unsignedBigInteger('property_id');
            $t->timestamps();
        });

        Schema::create('expense_property', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('expense_id');
            $t->unsignedBigInteger('property_id');
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('firm_id')->nullable();
            $t->foreignId('property_sale_id')->nullable();
            $t->decimal('payment_amount', 15, 2)->default(0);
            $t->date('payment_date')->nullable();
            $t->string('payment_mode')->nullable();
            $t->string('transaction_ref')->nullable();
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

    private function assertEssaRenderedThroughout(string $html): void
    {
        $this->assertStringContainsString('<span class="pdf-bar-badge">ESSA DEVELOPERS</span>', $html);
        $this->assertStringContainsString('<div class="dph-company-name">ESSA DEVELOPERS</div>', $html);
        $this->assertStringContainsString("formData.append('firm_id', '{$this->essaFirm->id}')", $html);
        $this->assertStringContainsString('Authorized Signatory / ESSA DEVELOPERS', $html);
        $this->assertSame(1, substr_count($html, 'delawala-signature-block'));
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $html);
    }

    public function test_entity_pdfs_use_related_firm_even_when_top_firm_is_active_in_session(): void
    {
        // Create ESSA data without session firm contamination first
        $essaProject = Project::create([
            'firm_id'      => $this->essaFirm->id,
            'project_name' => 'Essa Heights',
        ]);

        $essaProp = Property::create([
            'firm_id'       => null,
            'project_id'    => $essaProject->id,
            'property_name' => 'Plot 101',
        ]);

        $essaCustomer = Customer::create([
            'firm_id' => $this->essaFirm->id,
            'name'    => 'Buyer One',
        ]);

        // 1. Booking with firm_id=null -> falls back through property->project->firm = ESSA DEVELOPERS
        $booking = Booking::create([
            'firm_id'        => null,
            'property_id'    => $essaProp->id,
            'customer_id'    => $essaCustomer->id,
            'booking_code'   => 'BK-101',
            'final_amount'   => 1000000,
            'booking_amount' => 200000,
        ]);
        $booking->setRelation('firm', null);
        $booking->setRelation('customer', $essaCustomer);
        $booking->setRelation('property', $essaProp);
        $essaProp->setRelation('project', $essaProject);
        $essaProject->setRelation('firm', $this->essaFirm);

        // Now activate DELAWALA PROPERTIES (top firm) in session & auth
        $this->actingAs($this->admin)->withSession(['login_type' => 'admin', 'firm_id' => $this->topFirm->id]);

        $bookingHtml = view('admin.bookings.show-pdf', ['booking' => $booking, 'commission' => null])->render();
        $this->assertEssaRenderedThroughout($bookingHtml);

        // 2. Expense with firm_id=null -> resolves via project->firm = ESSA DEVELOPERS
        $expense = new Expense([
            'firm_id'       => null,
            'project_id'    => $essaProject->id,
            'expense_title' => 'Cement Purchase',
            'amount'        => 50000,
        ]);
        $expense->id = 1;
        $expense->setRelation('project', $essaProject);
        $expenseHtml = view('admin.expenses.show-pdf', compact('expense'))->render();
        $this->assertEssaRenderedThroughout($expenseHtml);

        // 3. Property Sale for ESSA DEVELOPERS
        $sale = PropertySale::create([
            'firm_id'     => $this->essaFirm->id,
            'property_id' => $essaProp->id,
            'customer_id' => $essaCustomer->id,
            'sale_amount' => 1500000,
        ]);
        $sale->setRelation('firm', $this->essaFirm);
        $sale->setRelation('customer', $essaCustomer);
        $sale->setRelation('property', $essaProp);
        $saleHtml = view('admin.property-sales.show-pdf', compact('sale'))->render();
        $this->assertEssaRenderedThroughout($saleHtml);

        // 4. Rental Agreement (previously broken undefined $rntFirm!)
        $rental = Rental::create([
            'firm_id'     => $this->essaFirm->id,
            'property_id' => $essaProp->id,
            'rent_amount' => 25000,
        ]);
        $rental->setRelation('firm', $this->essaFirm);
        $rental->setRelation('property', $essaProp);
        $rentalHtml = view('admin.rentals.show-pdf', compact('rental'))->render();
        $this->assertEssaRenderedThroughout($rentalHtml);

        // 5. Rental Payment Receipt (firm_id=null -> resolves via rental->firm, previously missing firm on bar/header/footer)
        $rentalPayment = new RentalPayment([
            'firm_id'     => null,
            'rental_id'   => $rental->id,
            'rent_amount' => 25000,
            'paid_amount' => 25000,
        ]);
        $rentalPayment->id = 1;
        $rentalPayment->setRelation('rental', $rental);
        $receiptHtml = view('admin.rental-payments.receipt-pdf', compact('rentalPayment', 'rental'))->render();
        $this->assertEssaRenderedThroughout($receiptHtml);
    }

    public function test_list_and_report_pdfs_resolve_from_filters_or_single_firm_rows(): void
    {
        $this->actingAs($this->admin)->withSession(['login_type' => 'admin', 'firm_id' => $this->topFirm->id]);

        $essaBooking = Booking::create([
            'firm_id'      => $this->essaFirm->id,
            'booking_code' => 'BK-ESSA',
            'final_amount' => 500000,
        ]);
        $essaBooking->setRelation('firm', $this->essaFirm);

        // List view containing only ESSA DEVELOPERS bookings resolves ESSA DEVELOPERS automatically
        $singleFirmListHtml = view('admin.bookings.pdf', [
            'bookings' => collect([$essaBooking]),
            'totalCount' => 1,
        ])->render();
        $this->assertStringContainsString('<span class="pdf-bar-badge">ESSA DEVELOPERS</span>', $singleFirmListHtml);
        $this->assertStringContainsString('<div class="dph-company-name">ESSA DEVELOPERS</div>', $singleFirmListHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $singleFirmListHtml);

        // Mixed-firm list without firm_id filter falls back to session/active top firm (DELAWALA PROPERTIES)
        $delawalaBooking = Booking::create([
            'firm_id'      => $this->topFirm->id,
            'booking_code' => 'BK-DEL',
            'final_amount' => 400000,
        ]);
        $delawalaBooking->setRelation('firm', $this->topFirm);

        $mixedListHtml = view('admin.bookings.pdf', [
            'bookings' => collect([$essaBooking, $delawalaBooking]),
            'totalCount' => 2,
        ])->render();
        $this->assertStringContainsString('<span class="pdf-bar-badge">DELAWALA PROPERTIES</span>', $mixedListHtml);
        $this->assertStringContainsString('<div class="dph-company-name">DELAWALA PROPERTIES</div>', $mixedListHtml);

        // Request ?firm_id=2 resolves ESSA DEVELOPERS for aggregate reports like profit-loss-pdf
        request()->merge(['firm_id' => $this->essaFirm->id]);
        $plHtml = view('admin.reports.profit-loss-pdf', [
            'totalRevenue' => 0,
            'totalCostOfSales' => 0,
            'grossProfit' => 0,
            'totalOperatingExpenses' => 0,
            'netProfitLoss' => 0,
            'propertySalesRevenue' => 0,
            'rentalRevenue' => 0,
            'otherIncome' => 0,
            'propertyPurchaseCost' => 0,
            'materialPurchaseCost' => 0,
            'grossProfitMargin' => 0,
            'brokerCommissions' => 0,
            'operatingExpenses' => 0,
            'loanEmiPaid' => 0,
            'expenseByCategory' => [],
        ])->render();
        $this->assertStringContainsString('<span class="pdf-bar-badge">ESSA DEVELOPERS</span>', $plHtml);
        $this->assertStringContainsString('<div class="dph-company-name">ESSA DEVELOPERS</div>', $plHtml);
        $this->assertStringContainsString("formData.append('firm_id', '{$this->essaFirm->id}')", $plHtml);
        $this->assertStringContainsString('<span>ESSA DEVELOPERS &bull;', $plHtml);
        $this->assertStringContainsString('TRADING &amp; PROFIT &amp; LOSS ACCOUNT — ESSA DEVELOPERS', $plHtml);
        $this->assertStringContainsString('Total Trading (Dr.)', $plHtml);
        $this->assertStringContainsString('Total P&amp;L (Dr.)', $plHtml);
        $this->assertSame(1, substr_count($plHtml, 'delawala-signature-block'));
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $plHtml);
    }

    public function test_ca_format_balance_sheet_and_profit_loss_pdfs_balance_left_and_right_totals(): void
    {
        $this->actingAs($this->admin)->withSession(['login_type' => 'admin', 'firm_id' => $this->topFirm->id]);
        request()->replace(['firm_id' => $this->essaFirm->id]);

        $bsHtml = view('admin.reports.balance-sheet-pdf', [
            'asOnDate' => '2026-12-05',
            'propertySalesRevenue' => 450000,
            'rentalRevenue' => 50000,
            'otherIncome' => 20000,
            'totalRevenue' => 520000,
            'propertyPurchaseCost' => 250000,
            'materialPurchaseCost' => 50000,
            'totalCostOfSales' => 300000,
            'grossProfit' => 220000,
            'grossProfitMargin' => 42.31,
            'brokerCommissions' => 10000,
            'operatingExpenses' => 30000,
            'loanEmiPaid' => 10000,
            'totalOperatingExpenses' => 50000,
            'netProfitLoss' => 170000,
            'netProfitMargin' => 32.69,
            'expenseByCategory' => [
                (object) ['category' => 'Salary & Staff', 'total' => 20000],
                (object) ['category' => 'Office Electricity', 'total' => 10000],
            ],
            'cashReceived' => 300000,
            'rentalCashReceived' => 50000,
            'otherIncomeReceived' => 25000,
            'totalCashAndBank' => 375000,
            'receivables' => 175000,
            'propertyValue' => 350000,
            'materialStockValue' => 50000,
            'securityDeposits' => 50000,
            'totalAssets' => 1000000,
            'loanOutstanding' => 200000,
            'loanTotal' => 250000,
            'loanPaid' => 50000,
            'unpaidExpenses' => 25000,
            'creditNotePayable' => 0,
            'totalLiabilities' => 275000,
            'netWorth' => 725000,
        ])->render();

        $this->assertStringContainsString('PROFIT &amp; LOSS ACCOUNT', $bsHtml);
        $this->assertStringContainsString('Gross Profit c/d', $bsHtml);
        $this->assertStringContainsString('Gross Profit b/d', $bsHtml);
        $this->assertStringContainsString('Net Profit (Transferred to Capital A/c)', $bsHtml);
        $this->assertSame(2, substr_count($bsHtml, '₹7,20,000.00'));
        $this->assertStringContainsString('BALANCE SHEET (Only Real &amp; Personal Accounts)', $bsHtml);
        $this->assertStringContainsString('Total Liabilities &amp; Capital', $bsHtml);
        $this->assertStringContainsString('Total Assets', $bsHtml);
        // Left & Right balanced totals (2 in table tfoot + 2 in Auditor's Note reconciliation line)
        $this->assertSame(4, substr_count($bsHtml, '₹10,00,000.00'));
        $this->assertStringContainsString('break-inside: auto !important;', $bsHtml);
        $this->assertStringContainsString('size: A4 portrait;', $bsHtml);
        $this->assertStringContainsString('ca-single-page', $bsHtml);
        $this->assertSame(1, substr_count($bsHtml, 'class="delawala-pdf-header"'));
        $this->assertSame(1, substr_count($bsHtml, 'class="delawala-pdf-footer"'));
        $this->assertStringNotContainsString(', table, ', $bsHtml);

        // Tall P&L (>22 combined rows) automatically moves Balance Sheet to Page 2 with its own Header & Page 1/2 Footers
        $manyCats = [];
        for ($idx = 1; $idx <= 16; $idx++) {
            $manyCats[] = (object) ['category' => 'Category ' . $idx, 'total' => 1000];
        }
        $bsTwoPageHtml = view('admin.reports.balance-sheet-pdf', [
            'asOnDate' => '2026-12-05',
            'propertySalesRevenue' => 450000,
            'rentalRevenue' => 50000,
            'otherIncome' => 20000,
            'propertyPurchaseCost' => 250000,
            'materialPurchaseCost' => 50000,
            'brokerCommissions' => 10000,
            'operatingExpenses' => 16000,
            'loanEmiPaid' => 10000,
            'netProfitLoss' => 184000,
            'expenseByCategory' => $manyCats,
            'cashReceived' => 300000,
            'rentalCashReceived' => 50000,
            'totalCashAndBank' => 350000,
            'receivables' => 150000,
            'propertyValue' => 400000,
            'materialStockValue' => 50000,
            'securityDeposits' => 50000,
            'totalAssets' => 1000000,
            'loanOutstanding' => 200000,
            'unpaidExpenses' => 25000,
            'creditNotePayable' => 0,
            'totalLiabilities' => 275000,
            'netWorth' => 725000,
        ])->render();
        $this->assertStringContainsString('ca-two-page', $bsTwoPageHtml);
        $this->assertStringContainsString('Page 1 of 2', $bsTwoPageHtml);
        $this->assertStringContainsString('Page 2 of 2', $bsTwoPageHtml);
        $this->assertSame(1, substr_count($bsTwoPageHtml, 'id="delawala-printable-area"'));
        $this->assertSame(2, substr_count($bsTwoPageHtml, 'class="delawala-pdf-header"'));
        $this->assertSame(2, substr_count($bsTwoPageHtml, 'class="delawala-pdf-footer"'));

        // On-screen Balance Sheet view uses Indian numbering format (e.g. 5,00,000.00 not 500,000.00)
        $screenBsHtml = view('admin.reports.balance-sheet', [
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'cashReceived' => 500000,
            'rentalCashReceived' => 0,
            'totalCashAndBank' => 500000,
            'receivables' => 0,
            'propertyValue' => 0,
            'materialStockValue' => 0,
            'securityDeposits' => 0,
            'totalAssets' => 500000,
            'loanOutstanding' => 0,
            'loanTotal' => 0,
            'loanPaid' => 0,
            'unpaidExpenses' => 0,
            'creditNotePayable' => 0,
            'totalLiabilities' => 0,
            'netWorth' => 500000,
            'firms' => collect([$this->essaFirm]),
            'projects' => collect(),
        ])->render();
        $this->assertStringContainsString('₹5,00,000.00', $screenBsHtml);
        $this->assertStringNotContainsString('500,000.00', $screenBsHtml);

        $plHtml = view('admin.reports.profit-loss-pdf', [
            'propertySalesRevenue' => 450000,
            'rentalRevenue' => 50000,
            'otherIncome' => 20000,
            'totalRevenue' => 520000,
            'propertyPurchaseCost' => 250000,
            'materialPurchaseCost' => 50000,
            'totalCostOfSales' => 300000,
            'grossProfit' => 220000,
            'grossProfitMargin' => 42.31,
            'brokerCommissions' => 10000,
            'operatingExpenses' => 30000,
            'loanEmiPaid' => 10000,
            'totalOperatingExpenses' => 50000,
            'netProfitLoss' => 170000,
            'netProfitMargin' => 32.69,
            'expenseByCategory' => [
                (object) ['category' => 'Salary & Staff', 'total' => 20000],
                (object) ['category' => 'Office Electricity', 'total' => 10000],
            ],
        ])->render();

        $this->assertStringContainsString('TRADING &amp; PROFIT &amp; LOSS ACCOUNT — ESSA DEVELOPERS', $plHtml);
        $this->assertStringContainsString('To Gross Profit c/d', $plHtml);
        $this->assertStringContainsString('By Gross Profit b/d', $plHtml);
        $this->assertStringContainsString('To Salary &amp; Staff', $plHtml);
        $this->assertStringContainsString('To Net Profit (Transferred to Capital A/c)', $plHtml);
        // Trading balanced total (5,00,000) appears on both Dr and Cr footer
        $this->assertGreaterThanOrEqual(2, substr_count($plHtml, '₹5,00,000.00'));
        // P&L balanced total (2,20,000 = 2,00,000 GP + 20,000 Other Income) appears on both Dr and Cr footer
        $this->assertGreaterThanOrEqual(2, substr_count($plHtml, '₹2,20,000.00'));
    }

    public function test_reports_resolve_firm_from_filter_project_and_never_show_hardcoded_delawala_signatures(): void
    {
        $this->actingAs($this->admin)->withSession(['login_type' => 'admin', 'firm_id' => $this->topFirm->id]);

        $essaProject = Project::create([
            'firm_id'      => $this->essaFirm->id,
            'project_name' => 'Essa Residency',
        ]);

        request()->replace(['filter_project' => $essaProject->id]);
        $this->assertSame('ESSA DEVELOPERS', getActiveFirmName());

        $bsHtml = view('admin.reports.balance-sheet-pdf', [
            'asOnDate' => '2026-12-03',
            'totalAssets' => 0,
            'totalLiabilitiesEquity' => 0,
            'cashInHandBank' => 0,
            'accountsReceivable' => 0,
            'rentalReceivable' => 0,
            'unsoldPropertyStock' => 0,
            'materialStockValue' => 0,
            'agricultureAssets' => 0,
            'fixedAssetsPropertyLand' => 0,
            'outstandingLoans' => 0,
            'accountsPayable' => 0,
            'contractorPayables' => 0,
            'landPurchasePayables' => 0,
            'brokerCommissionPayables' => 0,
            'customerAdvances' => 0,
            'securityDeposits' => 0,
            'netCapitalReserves' => 0,
            'netProfitEarned' => 0,
            'isBalanced' => true,
        ])->render();
        $this->assertStringContainsString('ESSA DEVELOPERS', $bsHtml);
        $this->assertStringContainsString('PROFIT &amp; LOSS ACCOUNT', $bsHtml);
        $this->assertStringContainsString('BALANCE SHEET (Only Real &amp; Personal Accounts)', $bsHtml);
        $this->assertStringContainsString('For ESSA DEVELOPERS (Authorized Signatory)', $bsHtml);
        $this->assertStringNotContainsString('Delawala Properties', $bsHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $bsHtml);

        $gstSalesHtml = view('admin.reports.gst-sales-pdf', [
            'sales' => collect(),
            'totalTaxable' => 0,
            'totalCgst' => 0,
            'totalSgst' => 0,
            'totalIgst' => 0,
            'totalGst' => 0,
            'grandTotal' => 0,
        ])->render();
        $this->assertStringContainsString('Authorized Signatory / ESSA DEVELOPERS', $gstSalesHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $gstSalesHtml);

        $gstPurHtml = view('admin.reports.gst-purchase-pdf', [
            'expenses' => collect(),
            'totalTaxable' => 0,
            'totalCgst' => 0,
            'totalSgst' => 0,
            'totalIgst' => 0,
            'totalGst' => 0,
            'grandTotal' => 0,
        ])->render();
        $this->assertStringContainsString('Authorized Signatory / ESSA DEVELOPERS', $gstPurHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $gstPurHtml);

        $payHtml = view('admin.reports.payments-pdf', [
            'records' => collect(),
            'paymentType' => 'all',
            'totalReceived' => 0,
            'totalPaid' => 0,
            'netBalance' => 0,
            'totalPending' => 0,
            'totalTransactions' => 0,
        ])->render();
        $this->assertStringContainsString('Accounts Manager / ESSA DEVELOPERS', $payHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $payHtml);

        $expRptHtml = view('admin.expense-report.pdf', [
            'expenses' => collect(),
            'byCategory' => collect(),
            'totalAmount' => 0,
            'paidAmount' => 0,
            'pendingAmount' => 0,
        ])->render();
        $this->assertStringContainsString('Approving Authority / ESSA DEVELOPERS', $expRptHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $expRptHtml);

        // Single-firm projectsData without query params resolves ESSA DEVELOPERS
        request()->replace([]);
        $essaProject->setRelation('firm', $this->essaFirm);
        $projWiseHtml = view('admin.expenses.project-wise-pdf', [
            'projectsData' => [[
                'project' => $essaProject,
                'expenses' => collect(),
                'contractorPayments' => collect(),
                'brokerCommissions' => collect(),
                'landPayments' => collect(),
                'totalCost' => 0,
                'poCost' => 0,
                'directCost' => 0,
                'contractorCost' => 0,
                'brokerCost' => 0,
                'landCost' => 0,
                'approvedCost' => 0,
                'pendingCost' => 0,
                'expensesCount' => 0,
                'contractorsCount' => 0,
                'brokersCount' => 0,
                'landCount' => 0,
            ]],
            'unallocatedExpenses' => collect(),
            'unallocatedContractorPayments' => collect(),
            'unallocatedBrokerCommissions' => collect(),
            'unallocatedLandPayments' => collect(),
            'unallocatedTotal' => 0,
            'grandTotal' => 0,
            'grandPoTotal' => 0,
            'grandDirectTotal' => 0,
            'grandContractorTotal' => 0,
            'grandBrokerTotal' => 0,
            'grandLandTotal' => 0,
            'grandApprovedTotal' => 0,
            'grandPendingTotal' => 0,
        ])->render();
        $this->assertStringContainsString('<span class="pdf-bar-badge">ESSA DEVELOPERS</span>', $projWiseHtml);
        $this->assertStringContainsString('<div class="dph-company-name">ESSA DEVELOPERS</div>', $projWiseHtml);
        $this->assertStringNotContainsString('DELAWALA PROPERTIES', $projWiseHtml);
    }
}
