<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebitNoteController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpenseReportController;
use App\Http\Controllers\FinancialYearController;
use App\Http\Controllers\FirmController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormSubmissionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceSettingController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanReportController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\MaterialCategoryController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentModeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyDocumentController;
use App\Http\Controllers\PropertyMasterController;
use App\Http\Controllers\PropertySaleController;
use App\Http\Controllers\PropertyStatusController;
use App\Http\Controllers\PropertyTypeController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\RentalPaymentController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\StockInwardController;
use App\Http\Controllers\StockOutwardController;
use App\Http\Controllers\StockReportController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\Agriculture\AgriDashboardController;
use App\Http\Controllers\Agriculture\AgriFarmController;
use App\Http\Controllers\Agriculture\AgriLabourController;
use App\Http\Controllers\Agriculture\AgriLabourPaymentController;
use App\Http\Controllers\Agriculture\AgriExpenseController;
use App\Http\Controllers\Agriculture\AgriIncomeController;
use App\Http\Controllers\Agriculture\AgriReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/firm-selection', [AuthController::class, 'showFirmSelection'])->name('firm-selection');
Route::post('/firm-selection', [AuthController::class, 'submitFirmSelection'])->name('firm-selection.submit');

Route::middleware(['erp.auth', \App\Http\Middleware\AuditLogMiddleware::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Masters ──────────────────────────────────────────────────────
    Route::get('customers/export-pdf', [CustomerController::class, 'exportPdf'])->name('customers.pdf')->middleware(['permission:customer_view']);
    Route::get('customers/{customer}/pdf', [CustomerController::class, 'downloadPdf'])->name('customers.detail-pdf')->middleware(['permission:customer_view']);
    Route::resource('customers', CustomerController::class)->middleware(['permission:customer_view']);

    Route::get('brokers/export-pdf', [BrokerController::class, 'exportPdf'])->name('brokers.pdf')->middleware(['permission:broker_view']);
    Route::get('brokers/{broker}/pdf', [BrokerController::class, 'downloadPdf'])->name('brokers.detail-pdf')->middleware(['permission:broker_view']);
    Route::resource('brokers', BrokerController::class)->middleware(['permission:broker_view']);

    Route::get('broker-commissions/export-excel', [\App\Http\Controllers\BrokerCommissionController::class, 'exportExcel'])->name('broker-commissions.excel')->middleware(['permission:broker_commission_export']);
    Route::get('broker-commissions/export-pdf', [\App\Http\Controllers\BrokerCommissionController::class, 'exportPdf'])->name('broker-commissions.pdf')->middleware(['permission:broker_commission_print']);
    Route::resource('broker-commissions', \App\Http\Controllers\BrokerCommissionController::class)->middleware(['permission:broker_commission_view']);
    Route::patch('broker-commissions/{brokerCommission}/toggle-status', [\App\Http\Controllers\BrokerCommissionController::class, 'toggleStatus'])->name('broker-commissions.toggle-status')->middleware(['permission:broker_commission_edit']);

    Route::post('sellers/quick-store', [SellerController::class, 'quickStore'])->name('sellers.quick-store')->middleware(['auth']);
    Route::get('sellers/export-pdf', [SellerController::class, 'exportPdf'])->name('sellers.pdf')->middleware(['permission:property_view']);
    Route::get('sellers/{seller}/pdf', [SellerController::class, 'downloadPdf'])->name('sellers.detail-pdf')->middleware(['permission:property_view']);
    Route::resource('sellers', SellerController::class)->middleware(['permission:property_view']);

    Route::post('vendors/quick-store', [VendorController::class, 'quickStore'])->name('vendors.quick-store')->middleware(['auth']);
    Route::get('vendors/export-pdf', [VendorController::class, 'exportPdf'])->name('vendors.pdf')->middleware(['permission:vendor_view']);
    Route::get('vendors/{vendor}/pdf', [VendorController::class, 'downloadPdf'])->name('vendors.detail-pdf')->middleware(['permission:vendor_view']);
    Route::resource('vendors', VendorController::class)->middleware(['permission:vendor_view']);

    Route::get('tenants/export-pdf', [TenantController::class, 'exportPdf'])->name('tenants.pdf')->middleware(['permission:tenant_view']);
    Route::get('tenants/{tenant}/pdf', [TenantController::class, 'downloadPdf'])->name('tenants.detail-pdf')->middleware(['permission:tenant_view']);
    Route::resource('tenants', TenantController::class)->middleware(['permission:tenant_view']);

    Route::resource('payment-modes', PaymentModeController::class)->middleware(['permission:payment_mode_view']);
    Route::post('expense-categories/quick-store', [ExpenseCategoryController::class, 'quickStore'])->name('expense-categories.quick-store')->middleware(['auth']);
    Route::post('expense-categories/quick-destroy', [ExpenseCategoryController::class, 'quickDestroy'])->name('expense-categories.quick-destroy')->middleware(['auth']);
    Route::get('expense-categories/quick-list', [ExpenseCategoryController::class, 'quickList'])->name('expense-categories.quick-list')->middleware(['auth']);
    Route::resource('expense-categories', ExpenseCategoryController::class)->middleware(['permission:expense_category_view']);

    // ── Property Management ──────────────────────────────────────────
    Route::get('property-masters/plots/template', [PropertyMasterController::class, 'downloadPlotTemplate'])->name('property-masters.plots.template')->middleware(['permission:property_view']);
    Route::get('property-masters/export-pdf', [PropertyMasterController::class, 'exportPdf'])->name('property-masters.pdf')->middleware(['permission:property_view']);
    Route::get('property-masters/{propertyMaster}/pdf', [PropertyMasterController::class, 'downloadPdf'])->name('property-masters.detail-pdf')->middleware(['permission:property_view']);
    Route::post('property-masters/{propertyMaster}/add-plot', [PropertyMasterController::class, 'addSinglePlot'])->name('property-masters.add-plot')->middleware(['permission:property_edit']);
    Route::post('property-masters/{propertyMaster}/bulk-generate-plots', [PropertyMasterController::class, 'bulkGeneratePlots'])->name('property-masters.bulk-generate-plots')->middleware(['permission:property_edit']);
    Route::post('property-masters/{propertyMaster}/import-plots', [PropertyMasterController::class, 'importPlots'])->name('property-masters.import-plots')->middleware(['permission:property_edit']);
    Route::resource('property-masters', PropertyMasterController::class)->middleware(['permission:property_view']);
    Route::post('property-masters/{propertyMaster}/payments', [PropertyMasterController::class, 'storePayment'])->name('property-masters.payments.store')->middleware(['permission:property_edit']);
    Route::put('property-masters/{propertyMaster}/payments/{payment}', [PropertyMasterController::class, 'updatePayment'])->name('property-masters.payments.update')->middleware(['permission:property_edit']);
    Route::delete('property-masters/{propertyMaster}/payments/{payment}', [PropertyMasterController::class, 'destroyPayment'])->name('property-masters.payments.destroy')->middleware(['permission:property_edit']);

    Route::get('projects/plots/template', [\App\Http\Controllers\ProjectController::class, 'downloadPlotsTemplate'])->name('projects.plots.template')->middleware(['permission:project_view']);
    Route::post('projects/{project}/import-plots', [\App\Http\Controllers\ProjectController::class, 'importPlots'])->name('projects.import-plots')->middleware(['permission:project_edit']);
    Route::post('projects/{project}/add-plot', [\App\Http\Controllers\ProjectController::class, 'addSinglePlot'])->name('projects.add-plot')->middleware(['permission:project_edit']);
    Route::post('projects/{project}/bulk-generate-plots', [\App\Http\Controllers\ProjectController::class, 'bulkGeneratePlots'])->name('projects.bulk-generate-plots')->middleware(['permission:project_edit']);
    Route::put('projects/{project}/plots/{property}', [\App\Http\Controllers\ProjectController::class, 'updatePlot'])->name('projects.plots.update')->middleware(['permission:project_edit']);
    Route::delete('projects/{project}/plots/{property}', [\App\Http\Controllers\ProjectController::class, 'destroyPlot'])->name('projects.plots.destroy')->middleware(['permission:project_edit']);
    Route::get('projects/properties-and-plots', [\App\Http\Controllers\ProjectController::class, 'getPropertiesAndPlots'])->name('projects.properties-and-plots')->middleware(['permission:project_view']);
    Route::get('projects/export-pdf', [\App\Http\Controllers\ProjectController::class, 'exportPdf'])->name('projects.pdf')->middleware(['permission:project_view']);
    Route::get('projects/{project}/pdf', [\App\Http\Controllers\ProjectController::class, 'downloadPdf'])->name('projects.detail-pdf')->middleware(['permission:project_view']);
    Route::resource('projects', ProjectController::class)->middleware(['permission:project_view']);

    Route::get('contractors/export-pdf', [\App\Http\Controllers\ContractorController::class, 'exportPdf'])->name('contractors.pdf')->middleware(['permission:project_view']);
    Route::get('contractors/{contractor}/pdf', [\App\Http\Controllers\ContractorController::class, 'downloadPdf'])->name('contractors.detail-pdf')->middleware(['permission:project_view']);
    Route::get('projects/{project}/contractors', [\App\Http\Controllers\ContractorController::class, 'getByProject'])->name('projects.contractors')->middleware(['auth']);
    Route::post('contractors/{contractor}/payments', [\App\Http\Controllers\ContractorController::class, 'storePayment'])->name('contractors.payments.store')->middleware(['permission:project_edit']);
    Route::put('contractors/{contractor}/payments/{payment}', [\App\Http\Controllers\ContractorController::class, 'updatePayment'])->name('contractors.payments.update')->middleware(['permission:project_edit']);
    Route::delete('contractors/{contractor}/payments/{payment}', [\App\Http\Controllers\ContractorController::class, 'destroyPayment'])->name('contractors.payments.destroy')->middleware(['permission:project_edit']);
    Route::resource('contractors', \App\Http\Controllers\ContractorController::class)->middleware(['permission:project_view']);

    Route::get('properties/import/template', [PropertyController::class, 'downloadTemplate'])->name('properties.import.template')->middleware(['permission:property_view']);
    Route::get('properties/master-info', [PropertyController::class, 'getMasterInfo'])->name('properties.master-info')->middleware(['permission:property_view']);
    Route::post('properties/import/validate', [PropertyController::class, 'validateImport'])->name('properties.import.validate')->middleware(['permission:property_view']);
    Route::post('properties/import/process', [PropertyController::class, 'processImport'])->name('properties.import.process')->middleware(['permission:property_view']);
    Route::post('properties/bulk-delete', [PropertyController::class, 'bulkDelete'])->name('properties.bulk-delete')->middleware(['permission:property_view']);
    Route::post('properties/{property}/quick-update', [PropertyController::class, 'quickUpdate'])->name('properties.quick-update')->middleware(['permission:property_view']);
    Route::resource('properties', PropertyController::class)->middleware(['permission:property_view']);

    Route::get('property-sales/export-pdf', [PropertySaleController::class, 'exportPdf'])->name('property-sales.pdf')->middleware(['permission:property_sales_view']);
    Route::get('property-sales/{propertySale}/pdf', [PropertySaleController::class, 'downloadPdf'])->name('property-sales.receipt-pdf')->middleware(['permission:property_sales_view']);
    Route::post('property-sales/{propertySale}/payments', [PropertySaleController::class, 'storePayment'])->name('property-sales.payments.store')->middleware(['permission:property_sales_view']);
    Route::post('property-sales/{propertySale}/broker-payment', [PropertySaleController::class, 'storeBrokerPayment'])->name('property-sales.broker-payment.store')->middleware(['permission:property_sales_view']);
    Route::put('property-sales/{propertySale}/payments/{payment}', [PropertySaleController::class, 'updatePayment'])->name('property-sales.payments.update')->middleware(['permission:property_sales_view']);
    Route::delete('property-sales/{propertySale}/payments/{payment}', [PropertySaleController::class, 'destroyPayment'])->name('property-sales.payments.destroy')->middleware(['permission:property_sales_view']);
    Route::resource('property-sales', PropertySaleController::class)->middleware(['permission:property_sales_view']);

    Route::resource('property-documents', PropertyDocumentController::class)->middleware(['permission:property_documents_view']);
    Route::resource('property-availability', PropertyStatusController::class)->middleware(['permission:property_view']);
    Route::resource('payments', PaymentController::class)->middleware(['permission:payment_view']);
    Route::get('payments/booking-info/{id}', [PaymentController::class, 'getBookingInfo'])->name('payments.booking-info')->middleware(['permission:payment_view']);

    Route::get('rentals/export-pdf', [RentalController::class, 'exportPdf'])->name('rentals.pdf')->middleware(['permission:rental_view']);
    Route::get('rentals/{rental}/pdf', [RentalController::class, 'downloadPdf'])->name('rentals.detail-pdf')->middleware(['permission:rental_view']);
    Route::resource('rentals', RentalController::class)->middleware(['permission:rental_view']);

    Route::get('rentals/{rental}/payments', [RentalPaymentController::class, 'index'])->name('rental-payments.index')->middleware(['permission:rental_view']);
    Route::get('rentals/{rental}/payments/statement-pdf', [RentalPaymentController::class, 'statementPdf'])->name('rental-payments.statement-pdf')->middleware(['permission:rental_view']);
    Route::get('rentals/{rental}/payments/{rentalPayment}/receipt-pdf', [RentalPaymentController::class, 'receiptPdf'])->name('rental-payments.receipt-pdf')->middleware(['permission:rental_view']);
    Route::get('rentals/{rental}/payments/create', [RentalPaymentController::class, 'create'])->name('rental-payments.create')->middleware(['permission:rental_view']);
    Route::post('rentals/{rental}/payments', [RentalPaymentController::class, 'store'])->name('rental-payments.store')->middleware(['permission:rental_view']);
    Route::get('rentals/{rental}/payments/{rentalPayment}/edit', [RentalPaymentController::class, 'edit'])->name('rental-payments.edit')->middleware(['permission:rental_view']);
    Route::put('rentals/{rental}/payments/{rentalPayment}', [RentalPaymentController::class, 'update'])->name('rental-payments.update')->middleware(['permission:rental_view']);
    Route::delete('rentals/{rental}/payments/{rentalPayment}', [RentalPaymentController::class, 'destroy'])->name('rental-payments.destroy')->middleware(['permission:rental_view']);

    Route::get('rental-invoices', [\App\Http\Controllers\RentalInvoiceController::class, 'index'])->name('rental-invoices.index')->middleware(['permission:rental_view']);
    Route::get('rental-invoices/create', [\App\Http\Controllers\RentalInvoiceController::class, 'create'])->name('rental-invoices.create')->middleware(['permission:rental_view']);
    Route::post('rental-invoices', [\App\Http\Controllers\RentalInvoiceController::class, 'store'])->name('rental-invoices.store')->middleware(['permission:rental_view']);
    Route::post('rental-invoices/quick-generate', [\App\Http\Controllers\RentalInvoiceController::class, 'quickGenerate'])->name('rental-invoices.quick-generate')->middleware(['permission:rental_view']);

    // ── Booking & Purchase ───────────────────────────────────────────
    Route::get('bookings/export-pdf', [\App\Http\Controllers\BookingController::class, 'exportPdf'])->name('bookings.pdf')->middleware(['permission:booking_view']);
    Route::get('bookings/{booking}/pdf', [\App\Http\Controllers\BookingController::class, 'downloadPdf'])->name('bookings.receipt-pdf')->middleware(['permission:booking_view']);
    Route::resource('bookings', \App\Http\Controllers\BookingController::class)->middleware(['permission:booking_view']);

    Route::get('purchase-orders/export-excel', [\App\Http\Controllers\PurchaseOrderController::class, 'exportExcel'])->name('purchase-orders.excel')->middleware(['permission:purchase_order_export']);
    Route::get('purchase-orders/export-pdf', [\App\Http\Controllers\PurchaseOrderController::class, 'exportPdf'])->name('purchase-orders.pdf')->middleware(['permission:purchase_order_print']);
    Route::get('purchase-orders/{purchase_order}/print', [\App\Http\Controllers\PurchaseOrderController::class, 'print'])->name('purchase-orders.print')->middleware(['permission:purchase_order_print']);
    Route::get('purchase-orders/{purchase_order}/pdf', [\App\Http\Controllers\PurchaseOrderController::class, 'downloadPdf'])->name('purchase-orders.pdf-download')->middleware(['permission:purchase_order_print']);
    Route::resource('purchase-orders', \App\Http\Controllers\PurchaseOrderController::class)->middleware(['permission:purchase_order_view']);

    // Purchase Order Pending Items AJAX API for Stock Inward
    Route::get('purchase-orders/{purchase_order}/pending-items', [\App\Http\Controllers\StockInwardController::class, 'getPendingItems'])->name('purchase-orders.pending-items');
    Route::get('stock-inwards/{inward_number}/pending-outward-items', [\App\Http\Controllers\StockOutwardController::class, 'getPendingOutwardItems'])->name('stock-inwards.pending-outward-items');
    Route::get('stock-inwards/{stock_inward}/print', [\App\Http\Controllers\StockInwardController::class, 'print'])->name('stock-inwards.print')->middleware(['permission:inventory_view']);
    Route::get('stock-outwards/{stock_outward}/print', [\App\Http\Controllers\StockOutwardController::class, 'print'])->name('stock-outwards.print')->middleware(['permission:inventory_view']);

    // ── Inventory & Expenses ──────────────────────────────────────────
    Route::get('expenses/property', [ExpenseController::class, 'propertyExpenses'])->name('expenses.property')->middleware(['permission:expense_view']);
    Route::get('expenses/general', [ExpenseController::class, 'generalExpenses'])->name('expenses.general')->middleware(['permission:expense_view']);
    Route::get('expenses/rental', [ExpenseController::class, 'rentalExpenses'])->name('expenses.rental')->middleware(['permission:expense_view']);
    Route::get('expenses/personal', [ExpenseController::class, 'personalExpenses'])->name('expenses.personal')->middleware(['permission:expense_view']);
    Route::get('expenses/project-wise', [ExpenseController::class, 'projectWise'])->name('expenses.project-wise')->middleware(['permission:expense_view']);
    Route::get('expenses/project-wise/export-pdf', [ExpenseController::class, 'exportProjectWisePdf'])->name('expenses.project-wise.pdf')->middleware(['permission:expense_view']);
    Route::get('expenses/export-pdf', [ExpenseController::class, 'exportPdf'])->name('expenses.pdf')->middleware(['permission:expense_view']);
    Route::get('expenses/{expense}/pdf', [ExpenseController::class, 'downloadPdf'])->name('expenses.detail-pdf')->middleware(['permission:expense_view']);
    Route::get('expenses/rental-property-info/{property}', [ExpenseController::class, 'getRentalPropertyInfo'])->name('expenses.rental-property-info')->middleware(['permission:expense_view']);
    Route::resource('expenses', ExpenseController::class)->middleware(['permission:expense_view']);
    Route::any('material-categories/{any?}', function () {
        return redirect()->route('materials.index');
    })->where('any', '.*');
    Route::get('materials/export-pdf', [MaterialController::class, 'exportPdf'])->name('materials.pdf')->middleware(['permission:inventory_view']);
    Route::get('materials/{material}/pdf', [MaterialController::class, 'downloadPdf'])->name('materials.detail-pdf')->middleware(['permission:inventory_view']);
    Route::resource('materials', MaterialController::class)->middleware(['permission:inventory_view']);
    Route::resource('stock-inwards', StockInwardController::class)->middleware(['permission:inventory_view']);
    Route::resource('stock-outwards', StockOutwardController::class)->middleware(['permission:inventory_view']);
    Route::get('stock-report', [StockReportController::class, 'index'])->name('stock-report.index')->middleware(['permission:inventory_view']);
    Route::get('stock-report/export-pdf', [StockReportController::class, 'exportPdf'])->name('stock-report.pdf')->middleware(['permission:inventory_export']);
    Route::get('stock-report/export-excel', [StockReportController::class, 'exportExcel'])->name('stock-report.excel')->middleware(['permission:inventory_export']);

    // ── Finance & Invoices ───────────────────────────────────────────
    Route::post('invoices/direct-firm-generate', [InvoiceController::class, 'directFirmGenerate'])->name('invoices.direct-firm-generate');
    Route::get('invoices/auto-generate', [InvoiceController::class, 'autoGenerate'])->name('invoices.auto-generate');
    Route::get('invoices/ajax-data', [InvoiceController::class, 'ajaxData'])->name('invoices.ajax-data');
    Route::get('invoices/export-pdf', [InvoiceController::class, 'exportPdf'])->name('invoices.pdf');
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'recordPayment'])->name('invoices.payments.store');
    Route::put('invoices/{invoice}/payments/{payment}', [InvoiceController::class, 'updatePayment'])->name('invoices.payments.update');
    Route::delete('invoices/{invoice}/payments/{payment}', [InvoiceController::class, 'destroyPayment'])->name('invoices.payments.destroy');
    Route::post('invoices/{invoice}/update-payment-mode', [InvoiceController::class, 'updatePaymentMode'])->name('invoices.update-payment-mode');
    Route::post('invoices/{invoice}/upload-signature', [InvoiceController::class, 'uploadSignature'])->name('invoices.upload-signature');
    Route::post('invoices/{invoice}/remove-signature', [InvoiceController::class, 'removeSignature'])->name('invoices.remove-signature');
    Route::post('pdf/upload-signature', [\App\Http\Controllers\FirmController::class, 'uploadPdfSignature'])->name('pdf.upload-signature');
    Route::post('pdf/remove-signature', [\App\Http\Controllers\FirmController::class, 'removePdfSignature'])->name('pdf.remove-signature');
    Route::resource('invoice-item-types', \App\Http\Controllers\InvoiceItemTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('invoices', InvoiceController::class);

    Route::resource('incomes', \App\Http\Controllers\IncomeController::class)->middleware(['permission:income_view']);
    Route::resource('receipts', \App\Http\Controllers\ReceiptController::class)->middleware(['permission:receipt_view']);

    // ── Expense Report ───────────────────────────────────────────────
    Route::get('expense-report', [ExpenseReportController::class, 'index'])->name('expense-report.index')->middleware(['permission:expense_report_view']);
    Route::get('expense-report/export-pdf', [ExpenseReportController::class, 'exportPdf'])->name('expense-report.pdf')->middleware(['permission:expense_report_export']);
    Route::get('expense-report/export-excel', [ExpenseReportController::class, 'exportExcel'])->name('expense-report.excel')->middleware(['permission:expense_report_export']);

    // ── Loan Management ──────────────────────────────────────────────
    Route::resource('loans', LoanController::class)->middleware(['permission:loan_view']);
    Route::get('emi-schedules', [LoanController::class, 'emiScheduleIndex'])->name('emi-schedules.index')->middleware(['permission:loan_view']);
    Route::get('loans/{loan}/emi-schedule', [LoanController::class, 'emiSchedule'])->name('loans.emi-schedule')->middleware(['permission:loan_view']);
    Route::post('loans/{loan}/emi-schedule/{emi}/pay', [LoanController::class, 'emiPay'])->name('loans.emi-pay')->middleware(['permission:loan_view']);
    Route::post('loans/{loan}/record-payment', [LoanController::class, 'recordPayment'])->name('loans.record-payment')->middleware(['permission:loan_view']);
    Route::put('loans/{loan}/payments/{payment}', [LoanController::class, 'updatePayment'])->name('loans.payments.update')->middleware(['permission:loan_view']);
    Route::delete('loans/{loan}/payments/{payment}', [LoanController::class, 'destroyPayment'])->name('loans.payments.destroy')->middleware(['permission:loan_view']);

    // ── Loan Report ──────────────────────────────────────────────────
    Route::get('loan-report', [LoanReportController::class, 'index'])->name('loan-report.index')->middleware(['permission:loan_report_view']);
    Route::get('loan-report/export-pdf', [LoanReportController::class, 'exportPdf'])->name('loan-report.pdf')->middleware(['permission:loan_report_export']);
    Route::get('loan-report/export-excel', [LoanReportController::class, 'exportExcel'])->name('loan-report.excel')->middleware(['permission:loan_report_export']);

    // ── Agriculture Module ────────────────────────────────────────────
    Route::prefix('agriculture')->name('agriculture.')->middleware(['permission:agriculture_view'])->group(function () {
        Route::get('/', [AgriDashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard', [AgriDashboardController::class, 'index'])->name('dashboard.index');

        // AJAX helper endpoints
        Route::get('ajax/property-details/{property}', [AgriFarmController::class, 'ajaxPropertyDetails'])->name('ajax.property-details');
        Route::get('ajax/project-details/{project}', [AgriFarmController::class, 'ajaxProjectDetails'])->name('ajax.project-details');
        Route::get('ajax/labour-details/{labour}', [AgriLabourController::class, 'ajaxLabourDetails'])->name('ajax.labour-details');

        // Farms / Land Details
        Route::resource('farms', AgriFarmController::class);

        // Labour Management
        Route::resource('labours', AgriLabourController::class);

        // Labour Payments & Wage Logs
        Route::resource('labour-payments', AgriLabourPaymentController::class);

        // Agriculture Expenses
        Route::resource('expenses', AgriExpenseController::class);

        // Agriculture Incomes
        Route::resource('incomes', AgriIncomeController::class);

        // Agriculture Reports
        Route::get('reports', [AgriReportController::class, 'index'])->name('reports.index');
        Route::get('reports/print', [AgriReportController::class, 'printReport'])->name('reports.print');
    });

    // ── GST / Accounts ───────────────────────────────────────────────
    Route::resource('ledgers', LedgerController::class)->middleware(['permission:ledger_view']);
    Route::resource('credit-notes', CreditNoteController::class)->middleware(['permission:credit_note_view']);
    Route::resource('debit-notes', DebitNoteController::class)->middleware(['permission:debit_note_view']);

    // ── Reports Module ───────────────────────────────────────────────
    Route::prefix('reports')->name('reports.')->middleware(['permission:reports_view'])->group(function () {
        Route::get('/', [ReportsController::class, 'index'])->name('index');
        Route::get('gst-sales', [ReportsController::class, 'gstSales'])->name('gst-sales');
        Route::get('gst-sales/export-pdf', [ReportsController::class, 'gstSalesExportPdf'])->name('gst-sales.pdf');
        Route::get('gst-sales/export-excel', [ReportsController::class, 'gstSalesExportExcel'])->name('gst-sales.excel');
        Route::get('gst-purchase', [ReportsController::class, 'gstPurchase'])->name('gst-purchase');
        Route::get('gst-purchase/export-pdf', [ReportsController::class, 'gstPurchaseExportPdf'])->name('gst-purchase.pdf');
        Route::get('gst-purchase/export-excel', [ReportsController::class, 'gstPurchaseExportExcel'])->name('gst-purchase.excel');
        Route::get('credit-note', [ReportsController::class, 'creditNote'])->name('credit-note');
        Route::get('credit-note/export-pdf', [ReportsController::class, 'creditNoteExportPdf'])->name('credit-note.pdf');
        Route::get('credit-note/export-excel', [ReportsController::class, 'creditNoteExportExcel'])->name('credit-note.excel');
        Route::get('debit-note', [ReportsController::class, 'debitNote'])->name('debit-note');
        Route::get('debit-note/export-pdf', [ReportsController::class, 'debitNoteExportPdf'])->name('debit-note.pdf');
        Route::get('debit-note/export-excel', [ReportsController::class, 'debitNoteExportExcel'])->name('debit-note.excel');
        Route::get('profit-loss', [ReportsController::class, 'profitLoss'])->name('profit-loss');
        Route::get('profit-loss/export-pdf', [ReportsController::class, 'profitLossExportPdf'])->name('profit-loss.pdf');
        Route::get('profit-loss/export-excel', [ReportsController::class, 'profitLossExportExcel'])->name('profit-loss.excel');
        Route::get('balance-sheet', [ReportsController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('balance-sheet/export-pdf', [ReportsController::class, 'balanceSheetExportPdf'])->name('balance-sheet.pdf');
        Route::get('balance-sheet/export-excel', [ReportsController::class, 'balanceSheetExportExcel'])->name('balance-sheet.excel');
        Route::get('cash-flow', [ReportsController::class, 'cashFlow'])->name('cash-flow');
        Route::get('cash-flow/export-pdf', [ReportsController::class, 'cashFlowExportPdf'])->name('cash-flow.pdf');
        Route::get('cash-flow/export-excel', [ReportsController::class, 'cashFlowExportExcel'])->name('cash-flow.excel');
        Route::get('sales', [ReportsController::class, 'sales'])->name('sales');
        Route::get('sales/export-pdf', [ReportsController::class, 'salesExportPdf'])->name('sales.pdf');
        Route::get('sales/export-excel', [ReportsController::class, 'salesExportExcel'])->name('sales.excel');
        Route::get('payments', [ReportsController::class, 'payments'])->name('payments');
        Route::get('payments/export-pdf', [ReportsController::class, 'paymentsExportPdf'])->name('payments.pdf');
        Route::get('payments/export-excel', [ReportsController::class, 'paymentsExportExcel'])->name('payments.excel');
        Route::get('rentals', [ReportsController::class, 'rentals'])->name('rentals');
        Route::get('rentals/export-pdf', [ReportsController::class, 'rentalsExportPdf'])->name('rentals.pdf');
        Route::get('rentals/export-excel', [ReportsController::class, 'rentalsExportExcel'])->name('rentals.excel');
        Route::get('inventory', [ReportsController::class, 'inventory'])->name('inventory');
        Route::get('inventory/export-pdf', [ReportsController::class, 'inventoryExportPdf'])->name('inventory.pdf');
        Route::get('inventory/export-excel', [ReportsController::class, 'inventoryExportExcel'])->name('inventory.excel');
    });

    // ── Admin-Only Restricted Routes ─────────────────────────────────
    Route::middleware(['admin.only'])->group(function () {
        // ── User Management ──────────────────────────────────────────────
        Route::resource('users', UserController::class)->middleware(['permission:user_management_view']);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status')->middleware(['permission:user_management_edit']);

        // ── Role & Permission Management ─────────────────────────────────
        Route::resource('roles', RoleController::class)->middleware(['permission:role_permission_view']);
        Route::patch('roles/{role}/toggle-status', [RoleController::class, 'toggleStatus'])->name('roles.toggle-status')->middleware(['permission:role_permission_edit']);
        Route::get('roles/{role}/permissions', [RoleController::class, 'permissions'])->name('roles.permissions')->middleware(['permission:role_permission_view']);
        Route::post('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update')->middleware(['permission:role_permission_edit']);

        // ── Audit Logs ───────────────────────────────────────────────────
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware(['permission:audit_logs_view']);
        Route::post('audit-logs/track', [AuditLogController::class, 'track'])->name('audit-logs.track');

        // ── Backup System ────────────────────────────────────────────────
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index')->middleware(['permission:backup_view']);
        Route::post('backups/generate', [BackupController::class, 'generate'])->name('backups.generate')->middleware(['permission:backup_add']);
        Route::get('backups/{id}/download', [BackupController::class, 'download'])->name('backups.download')->middleware(['permission:backup_view']);
        Route::delete('backups/{id}', [BackupController::class, 'destroy'])->name('backups.destroy')->middleware(['permission:backup_delete']);

        // ── Firm Management ──────────────────────────────────────────────
        Route::resource('firm-master', FirmController::class);
        Route::resource('financial-years', FinancialYearController::class);
        Route::patch('financial-years/{financialYear}/set-active', [FinancialYearController::class, 'setActive'])->name('financial-years.set-active');

        // ── Partners & Profit Sharing (Admin-Only) ───────────────────────
        Route::get('partner-payouts', [PartnerController::class, 'payoutsIndex'])->name('partner-payouts.index');
        Route::get('partners/{partner}/pdf', [PartnerController::class, 'downloadPdf'])->name('partners.detail-pdf');
        Route::post('partners/{partner}/shares', [PartnerController::class, 'storeShare'])->name('partners.shares.store');
        Route::put('partners/{partner}/shares/{share}', [PartnerController::class, 'updateShare'])->name('partners.shares.update');
        Route::delete('partners/{partner}/shares/{share}', [PartnerController::class, 'destroyShare'])->name('partners.shares.destroy');
        Route::post('partners/{partner}/payouts', [PartnerController::class, 'storePayout'])->name('partners.payouts.store');
        Route::delete('partners/{partner}/payouts/{payout}', [PartnerController::class, 'destroyPayout'])->name('partners.payouts.destroy');
        Route::get('partners/{partner}/payouts/{payout}/pdf', [PartnerController::class, 'payoutReceiptPdf'])->name('partners.payouts.receipt-pdf');
        Route::resource('partners', PartnerController::class);

        // ── System Commands Runner (Admin-Only + Password Protected) ─────
        Route::get('system-commands', [\App\Http\Controllers\SystemCommandController::class, 'index'])->name('system-commands.index');
        Route::post('system-commands/run', [\App\Http\Controllers\SystemCommandController::class, 'run'])->name('system-commands.run');
    });

    // ── Form & Invoice Settings (Accessible to both Admin & Firm) ───────────────────
    Route::resource('forms', FormController::class)->middleware(['permission:form_management_view']);
    Route::patch('forms/{form}/toggle-status', [FormController::class, 'toggleStatus'])->name('forms.toggle-status')->middleware(['permission:form_management_edit']);
    Route::post('forms/{form}/submit', [FormController::class, 'submit'])->name('forms.submit')->middleware(['permission:form_management_view']);
    Route::resource('form-submissions', FormSubmissionController::class)->only(['index', 'show', 'destroy'])->middleware(['permission:form_management_view']);
    Route::resource('invoice-settings', InvoiceSettingController::class);
    Route::get('invoice-settings/{invoiceSetting}/preview', [InvoiceSettingController::class, 'preview'])->name('invoice-settings.preview');

    // ── User Profile & Security ───────────────────────────────────────
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [AuthController::class, 'updatePassword'])->name('change-password.update');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
