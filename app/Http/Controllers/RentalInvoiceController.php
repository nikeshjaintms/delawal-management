<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use App\Models\Invoice;
use App\Models\PaymentMode;
use App\Models\Rental;
use App\Models\RentalPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RentalInvoiceController extends Controller
{
    public const MONTHS = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
        9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];

    protected function getAuthContext(): array
    {
        $user = Auth::user();
        $isFirm = session('login_type') === 'firm' && session('firm_id');
        $isAdmin = ($user && $user->isAdmin()) || $isFirm;
        $firmId = $isFirm ? (int) session('firm_id') : ($user && $user->firm_id ? (int) $user->firm_id : (int) session('firm_id'));

        // Keep strict firm isolation when logged in as a Firm account
        $isFullAdmin = $user && $user->isAdmin() && session('login_type') !== 'firm';

        return [$isFullAdmin, $firmId ?: null, $user];
    }

    /**
     * Resolve month number (1..12) from name.
     */
    public static function monthNumber(string $monthName): int
    {
        $idx = array_search(strtolower(trim($monthName)), array_map('strtolower', self::MONTHS), true);
        return $idx !== false ? (int) $idx : (int) now()->format('n');
    }

    /**
     * Compute due date for a rental within a billing month/year.
     */
    public static function computeDueDate(Rental $rental, string $monthName, int $year): Carbon
    {
        $monthNum = self::monthNumber($monthName);
        $base = Carbon::create($year, $monthNum, 1);
        $dueDay = (int) ($rental->rent_due_date ?: 1);
        $dueDay = max(1, min($dueDay, $base->daysInMonth));

        return $base->copy()->day($dueDay);
    }

    /**
     * Find existing rental invoice matching a rental + billing period.
     */
    public static function findPeriodInvoice(int $rentalId, string $monthName, int $year): ?Invoice
    {
        $periodLabel = "{$monthName} {$year}";
        $monthNum = self::monthNumber($monthName);

        return Invoice::where('invoice_type', 'rental')
            ->where('rental_id', $rentalId)
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($periodLabel, $monthNum, $year) {
                $q->where('notes', 'like', "%[Rent Period: {$periodLabel}]%")
                  ->orWhereHas('items', fn($iq) => $iq->where('item_description', 'like', "%{$periodLabel}%"))
                  ->orWhere(function ($dq) use ($monthNum, $year) {
                      $dq->whereYear('invoice_date', $year)
                         ->whereMonth('invoice_date', $monthNum)
                         ->where(function ($nq) {
                             $nq->whereNull('notes')
                                ->orWhere('notes', 'not like', '%[Rent Period:%');
                         });
                  });
            })
            ->latest('id')
            ->first();
    }

    /**
     * Rental Invoices Dashboard: Upcoming Rents Ready to Invoice + Generated Rental Invoices.
     */
    public function index(Request $request)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        $selectedMonth = $request->input('month', now()->format('F'));
        if (!in_array($selectedMonth, self::MONTHS, true)) {
            $selectedMonth = now()->format('F');
        }
        $selectedYear = (int) $request->input('year', now()->format('Y'));
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = (int) now()->format('Y');
        }

        $periodLabel = "{$selectedMonth} {$selectedYear}";
        $periodNum = self::monthNumber($selectedMonth);
        $periodStart = Carbon::create($selectedYear, $periodNum, 1)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        // 1. Active Rentals (Upcoming / Coming Rents)
        $rentalsQuery = Rental::with(['firm', 'tenant', 'property.project', 'properties.project'])
            ->where('rental_status', 'active')
            ->where(function ($q) use ($periodEnd) {
                $q->whereNull('rent_start_date')
                  ->orWhereDate('rent_start_date', '<=', $periodEnd->toDateString());
            })
            ->where(function ($q) use ($periodStart) {
                $q->whereNull('rent_end_date')
                  ->orWhereDate('rent_end_date', '>=', $periodStart->toDateString());
            });

        if (!$isFullAdmin && $firmId) {
            $rentalsQuery->where('firm_id', $firmId);
        } elseif ($request->filled('firm_id')) {
            $rentalsQuery->where('firm_id', $request->firm_id);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $rentalsQuery->where(function ($q) use ($s) {
                $q->where('tenant_name', 'like', "%{$s}%")
                  ->orWhere('tenant_mobile', 'like', "%{$s}%")
                  ->orWhere('agreement_no', 'like', "%{$s}%")
                  ->orWhereHas('property', fn($pq) => $pq->where('property_name', 'like', "%{$s}%")->orWhere('unit_no', 'like', "%{$s}%"))
                  ->orWhereHas('properties', fn($pq) => $pq->where('property_name', 'like', "%{$s}%")->orWhere('unit_no', 'like', "%{$s}%"));
            });
        }

        $activeRentals = $rentalsQuery->orderByRaw('COALESCE(rent_due_date, 1) ASC')->orderBy('id')->get();
        $rentalIds = $activeRentals->pluck('id')->all();

        // Bulk load period payments & period invoices to avoid N+1
        $periodPayments = !empty($rentalIds)
            ? RentalPayment::whereIn('rental_id', $rentalIds)
                ->where('payment_month', $selectedMonth)
                ->where('payment_year', $selectedYear)
                ->get()
                ->keyBy('rental_id')
            : collect();

        $allRentalInvoicesForPeriod = !empty($rentalIds)
            ? Invoice::where('invoice_type', 'rental')
                ->whereIn('rental_id', $rentalIds)
                ->where('status', '!=', 'cancelled')
                ->with('items')
                ->latest('id')
                ->get()
            : collect();

        $today = now()->startOfDay();

        $upcomingRentals = $activeRentals->map(function (Rental $rental) use ($selectedMonth, $selectedYear, $periodLabel, $periodNum, $periodPayments, $allRentalInvoicesForPeriod, $today) {
            $dueDate = self::computeDueDate($rental, $selectedMonth, $selectedYear);
            $rentAmt = (float) ($rental->rent_amount ?? 0);
            $maintAmt = (float) ($rental->maintenance_amount ?? 0);
            $totalMonthly = $rentAmt + $maintAmt;

            $periodInvoice = $allRentalInvoicesForPeriod->first(function (Invoice $inv) use ($rental, $periodLabel, $periodNum, $selectedYear) {
                if ((int) $inv->rental_id !== (int) $rental->id) {
                    return false;
                }
                if (str_contains((string) $inv->notes, "[Rent Period: {$periodLabel}]")) {
                    return true;
                }
                if ($inv->items->contains(fn($it) => str_contains((string) $it->item_description, $periodLabel))) {
                    return true;
                }
                return !str_contains((string) $inv->notes, '[Rent Period:')
                    && $inv->invoice_date
                    && (int) $inv->invoice_date->format('n') === $periodNum
                    && (int) $inv->invoice_date->format('Y') === $selectedYear;
            });

            $periodPayment = $periodPayments->get($rental->id);

            $dueState = 'upcoming';
            if ($dueDate->lt($today)) {
                $dueState = 'overdue';
            } elseif ($dueDate->isSameDay($today)) {
                $dueState = 'due_today';
            }

            return (object) [
                'rental'          => $rental,
                'due_date'        => $dueDate,
                'due_state'       => $dueState,
                'rent_amount'     => $rentAmt,
                'maint_amount'    => $maintAmt,
                'total_monthly'   => $totalMonthly,
                'invoice'         => $periodInvoice,
                'payment'         => $periodPayment,
            ];
        })->sortBy(function ($row) {
            // Uninvoiced first, then by due date
            return ($row->invoice ? '1_' : '0_') . $row->due_date->format('Ymd') . '_' . str_pad((string) $row->rental->id, 6, '0', STR_PAD_LEFT);
        })->values();

        // 2. Generated Rental Invoices History
        $invoicesQuery = Invoice::with(['firm', 'project', 'tenant', 'rental.property', 'rental.properties', 'payments'])
            ->where('invoice_type', 'rental');

        if (!$isFullAdmin && $firmId) {
            $invoicesQuery->where('firm_id', $firmId);
        } elseif ($request->filled('firm_id')) {
            $invoicesQuery->where('firm_id', $request->firm_id);
        }

        if ($request->filled('payment_status')) {
            $invoicesQuery->where('payment_status', $request->payment_status);
        }

        if ($request->boolean('only_selected_period')) {
            $invoicesQuery->where(function ($q) use ($periodLabel, $periodNum, $selectedYear) {
                $q->where('notes', 'like', "%[Rent Period: {$periodLabel}]%")
                  ->orWhere(function ($dq) use ($periodNum, $selectedYear) {
                      $dq->whereYear('invoice_date', $selectedYear)->whereMonth('invoice_date', $periodNum);
                  });
            });
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $invoicesQuery->where(function ($q) use ($s) {
                $q->where('invoice_no', 'like', "%{$s}%")
                  ->orWhere('recipient_name', 'like', "%{$s}%")
                  ->orWhere('recipient_phone', 'like', "%{$s}%")
                  ->orWhere('notes', 'like', "%{$s}%");
            });
        }

        $statsQuery = clone $invoicesQuery;
        $totalInvoicedCount = $statsQuery->count();
        $totalInvoicedAmount = (float) $statsQuery->sum('total_amount');
        $totalCollectedAmount = (float) $statsQuery->sum('paid_amount');
        $totalBalanceAmount = (float) $statsQuery->sum('balance_amount');

        $invoices = $invoicesQuery->latest('invoice_date')->latest('id')->paginate(12)->withQueryString();

        // Summary metrics for selected period
        $activeCount = $upcomingRentals->count();
        $invoicedThisPeriodCount = $upcomingRentals->filter(fn($r) => $r->invoice !== null)->count();
        $pendingInvoiceCount = $activeCount - $invoicedThisPeriodCount;
        $pendingInvoiceAmount = (float) $upcomingRentals->filter(fn($r) => $r->invoice === null)->sum('total_monthly');
        $expectedMonthlyTotal = (float) $upcomingRentals->sum('total_monthly');

        $firms = Firm::where('status', 'active')->orderBy('firm_name')->get();
        $months = self::MONTHS;

        return view('admin.rental-invoices.index', compact(
            'upcomingRentals',
            'invoices',
            'firms',
            'months',
            'selectedMonth',
            'selectedYear',
            'periodLabel',
            'activeCount',
            'invoicedThisPeriodCount',
            'pendingInvoiceCount',
            'pendingInvoiceAmount',
            'expectedMonthlyTotal',
            'totalInvoicedCount',
            'totalInvoicedAmount',
            'totalCollectedAmount',
            'totalBalanceAmount'
        ));
    }

    /**
     * Show Create Rental Invoice Form (pre-populated from a Rental Agreement / upcoming rent).
     */
    public function create(Request $request)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        $rentalsQuery = Rental::with(['firm', 'tenant', 'property.project', 'properties.project'])
            ->where('rental_status', 'active')
            ->orderByRaw('COALESCE(rent_due_date, 1) ASC')
            ->orderBy('id');

        if (!$isFullAdmin && $firmId) {
            $rentalsQuery->where('firm_id', $firmId);
        }

        $rentals = $rentalsQuery->get();

        $selectedMonth = $request->input('month', now()->format('F'));
        if (!in_array($selectedMonth, self::MONTHS, true)) {
            $selectedMonth = now()->format('F');
        }
        $selectedYear = (int) $request->input('year', now()->format('Y'));

        $selectedRental = null;
        if ($request->filled('rental_id')) {
            $selectedRental = $rentals->firstWhere('id', (int) $request->rental_id)
                ?: Rental::with(['firm', 'tenant', 'property.project', 'properties.project'])->findOrFail($request->rental_id);

            if (!$isFullAdmin && $firmId && (int) $selectedRental->firm_id !== (int) $firmId) {
                abort(403);
            }
        }
        if (!$selectedRental && $rentals->isNotEmpty()) {
            $selectedRental = $rentals->first();
        }

        $linkedRentalPayment = null;
        if ($request->filled('rental_payment_id')) {
            $linkedRentalPayment = RentalPayment::findOrFail($request->rental_payment_id);
            if (!$isFullAdmin && $firmId && (int) ($linkedRentalPayment->firm_id ?: $linkedRentalPayment->rental?->firm_id) !== (int) $firmId) {
                abort(403);
            }
            $selectedMonth = $linkedRentalPayment->payment_month ?: $selectedMonth;
            $selectedYear = (int) ($linkedRentalPayment->payment_year ?: $selectedYear);
            if (!$selectedRental) {
                $selectedRental = $linkedRentalPayment->rental;
            }
        } elseif ($selectedRental) {
            $linkedRentalPayment = RentalPayment::where('rental_id', $selectedRental->id)
                ->where('payment_month', $selectedMonth)
                ->where('payment_year', $selectedYear)
                ->first();
        }

        $firms = (!$isFullAdmin && $firmId)
            ? Firm::where('id', $firmId)->where('status', 'active')->orderBy('firm_name')->get()
            : Firm::where('status', 'active')->orderBy('firm_name')->get();
        $defaultFirm = $selectedRental?->firm ?: ($firmId ? Firm::find($firmId) : $firms->first());
        $suggestedNo = Invoice::generateNextInvoiceNumber('rental', $defaultFirm?->id);
        $paymentModes = PaymentMode::where('status', 'active')->orderBy('name')->get();
        $months = self::MONTHS;

        // Precompute JS map for dynamic rental dropdown switching
        $rentalsJson = $rentals->mapWithKeys(function (Rental $rt) use ($selectedMonth, $selectedYear) {
            $allProps = $rt->all_properties;
            $propNames = $allProps->isNotEmpty()
                ? $allProps->pluck('property_name')->filter()->join(', ')
                : ($rt->property->property_name ?? 'Rental Unit');
            $firm = $rt->firm ?: ($rt->property?->project?->firm);
            $dueDate = self::computeDueDate($rt, $selectedMonth, $selectedYear);

            return [
                $rt->id => [
                    'id'                 => $rt->id,
                    'firm_id'            => $firm?->id ?? $rt->firm_id,
                    'firm_name'          => $firm?->firm_name ?? '',
                    'project_id'         => $rt->property?->project_id ?? ($allProps->first()?->project_id ?? ''),
                    'tenant_id'          => $rt->tenant_id,
                    'tenant_name'        => $rt->tenant_name ?? ($rt->tenant?->name ?? ''),
                    'tenant_phone'       => $rt->tenant_mobile ?? ($rt->tenant?->mobile ?? ''),
                    'tenant_email'       => $rt->tenant_email ?? ($rt->tenant?->email ?? ''),
                    'tenant_address'     => $rt->tenant?->address ?? 'Dahegam, Bharuch',
                    'tenant_gstin'       => $rt->tenant?->gst_no ?? '',
                    'agreement_no'       => $rt->agreement_no ?: ('RA-' . $rt->id),
                    'property_names'     => $propNames,
                    'rent_amount'        => (float) ($rt->rent_amount ?? 0),
                    'maintenance_amount' => (float) ($rt->maintenance_amount ?? 0),
                    'rent_due_day'       => (int) ($rt->rent_due_date ?: 1),
                    'due_date'           => $dueDate->format('Y-m-d'),
                    'bank_name'          => $firm?->bank_name ?? '',
                    'bank_account_no'    => $firm?->bank_account_no ?? '',
                    'bank_ifsc'          => $firm?->bank_ifsc ?? '',
                    'bank_branch'        => $firm?->bank_branch ?? '',
                ],
            ];
        });

        return view('admin.rental-invoices.create', compact(
            'rentals',
            'rentalsJson',
            'selectedRental',
            'linkedRentalPayment',
            'firms',
            'defaultFirm',
            'suggestedNo',
            'paymentModes',
            'months',
            'selectedMonth',
            'selectedYear'
        ));
    }

    /**
     * Store a newly created Rental Invoice and optionally print/download PDF immediately.
     */
    public function store(Request $request)
    {
        [$isFullAdmin, $firmId, $user] = $this->getAuthContext();

        $request->validate([
            'rental_id'                  => 'required|exists:rentals,id',
            'firm_id'                    => 'required|exists:firms,id',
            'invoice_no'                 => 'required|string|max:100|unique:invoices,invoice_no',
            'billing_month'              => 'required|string|max:30',
            'billing_year'               => 'required|integer|min:2000|max:2100',
            'invoice_date'               => 'required|date',
            'due_date'                   => 'nullable|date',
            'recipient_name'             => 'required|string|max:255',
            'recipient_phone'            => 'nullable|string|max:50',
            'recipient_email'            => 'nullable|email|max:150',
            'recipient_address'          => 'nullable|string',
            'recipient_gstin'            => 'nullable|string|max:50',
            'items'                      => 'required|array|min:1',
            'items.*.item_description'   => 'required|string|max:500',
            'items.*.quantity'           => 'required|numeric|min:0.01',
            'items.*.unit_price'         => 'required|numeric|min:0',
        ]);

        $rental = Rental::with(['property.project', 'properties.project', 'firm'])->findOrFail($request->rental_id);
        if (!$isFullAdmin && $firmId && ((int) $rental->firm_id !== (int) $firmId || (int) $request->firm_id !== (int) $firmId)) {
            abort(403);
        }

        $periodLabel = trim($request->billing_month) . ' ' . (int) $request->billing_year;

        DB::beginTransaction();
        try {
            $subtotal = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                $qty = (float) ($item['quantity'] ?? 1);
                $unitPrice = (float) ($item['unit_price'] ?? 0);
                $lineDiscount = (float) ($item['discount_amount'] ?? 0);
                $taxPercent = (float) ($item['tax_percent'] ?? 0);

                $basePrice = max(0, ($qty * $unitPrice) - $lineDiscount);
                $lineTax = ($basePrice * $taxPercent) / 100;
                $lineTotal = $basePrice + $lineTax;
                $subtotal += $basePrice;

                $itemsData[] = [
                    'item_type'        => $item['item_type'] ?? 'rental',
                    'item_description' => $item['item_description'],
                    'hsn_sac_code'     => $item['hsn_sac_code'] ?? '',
                    'quantity'         => $qty,
                    'unit'             => $item['unit'] ?? 'Month',
                    'unit_price'       => $unitPrice,
                    'discount_amount'  => $lineDiscount,
                    'tax_percent'      => $taxPercent,
                    'tax_amount'       => $lineTax,
                    'total_price'      => $lineTotal,
                ];
            }

            $discountType = $request->discount_type ?? 'fixed';
            $discountValue = (float) ($request->discount_value ?? 0);
            $globalDiscount = $discountType === 'percentage'
                ? ($subtotal * $discountValue) / 100
                : $discountValue;

            $taxableAmount = max(0, $subtotal - $globalDiscount);
            $taxType = $request->tax_type ?? 'none';
            $taxPercent = $taxType === 'none' ? 0.0 : (float) ($request->tax_percent ?? 0);
            $totalTax = ($taxableAmount * $taxPercent) / 100;

            $cgst = $taxType === 'gst_intra' ? ($totalTax / 2) : 0.0;
            $sgst = $taxType === 'gst_intra' ? ($totalTax / 2) : 0.0;
            $igst = $taxType === 'gst_inter' ? $totalTax : 0.0;

            $roundOff = (float) ($request->round_off ?? 0);
            $grandTotal = max(0, $taxableAmount + $totalTax + $roundOff);

            $initialPayment = (float) ($request->initial_payment_amount ?? 0);
            $paidAmount = min($grandTotal, max(0, $initialPayment));
            $balanceAmount = max(0, $grandTotal - $paidAmount);

            $paymentStatus = 'unpaid';
            if ($balanceAmount <= 0 && $grandTotal > 0) {
                $paymentStatus = 'paid';
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partially_paid';
            }

            $modeId = $request->input('initial_payment_mode_id');
            $modeName = $request->input('initial_payment_mode');
            if ($modeId && empty($modeName)) {
                $modeName = PaymentMode::find($modeId)?->name ?? 'Cash';
            }
            $modeName = $modeName ?: 'Cash';

            $rawNotes = trim((string) $request->notes);
            $periodTag = "[Rent Period: {$periodLabel}]";
            $notes = str_contains($rawNotes, $periodTag)
                ? $rawNotes
                : trim(($rawNotes ? $rawNotes . ' | ' : '') . $periodTag);

            $firm = Firm::find($request->firm_id);
            $defaultTerms = $taxPercent > 0
                ? "1. Official Rent Tax Invoice issued by " . ($firm?->firm_name ?? 'Delawala Group') . ".\n2. Kindly pay rent on or before the due date."
                : "1. Official Rent Invoice / Bill issued by " . ($firm?->firm_name ?? 'Delawala Group') . ".\n2. Kindly pay rent on or before the due date.";

            $invoice = Invoice::create([
                'firm_id'          => $request->firm_id,
                'project_id'       => $request->project_id ?: ($rental->property?->project_id),
                'invoice_no'       => $request->invoice_no,
                'invoice_type'     => 'rental',
                'invoice_date'     => $request->invoice_date,
                'due_date'         => $request->due_date ?: null,
                'tenant_id'        => $rental->tenant_id,
                'rental_id'        => $rental->id,
                'recipient_name'   => $request->recipient_name,
                'recipient_phone'  => $request->recipient_phone,
                'recipient_email'  => $request->recipient_email,
                'recipient_address'=> $request->recipient_address,
                'recipient_gstin'  => $request->recipient_gstin,
                'subtotal'         => $subtotal,
                'discount_type'    => $discountType,
                'discount_value'   => $discountValue,
                'discount_amount'  => $globalDiscount,
                'tax_type'         => $taxType,
                'tax_percent'      => $taxPercent,
                'cgst_amount'      => $cgst,
                'sgst_amount'      => $sgst,
                'igst_amount'      => $igst,
                'tax_amount'       => $totalTax,
                'round_off'        => $roundOff,
                'total_amount'     => $grandTotal,
                'paid_amount'      => $paidAmount,
                'balance_amount'   => $balanceAmount,
                'payment_status'   => $paymentStatus,
                'payment_mode'     => $modeName,
                'payment_mode_id'  => $modeId,
                'status'           => 'issued',
                'bank_name'        => $request->bank_name ?: ($firm?->bank_name ?? ''),
                'bank_account_no'  => $request->bank_account_no ?: ($firm?->bank_account_no ?? ''),
                'bank_ifsc'        => $request->bank_ifsc ?: ($firm?->bank_ifsc ?? ''),
                'bank_branch'      => $request->bank_branch ?: ($firm?->bank_branch ?? ''),
                'terms_conditions' => $request->terms_conditions ?: $defaultTerms,
                'notes'            => $notes,
                'created_by'       => $user ? $user->id : null,
            ]);

            foreach ($itemsData as $itemRow) {
                $invoice->items()->create($itemRow);
            }

            if ($paidAmount > 0) {
                $payNote = $request->boolean('already_collected_in_rent')
                    ? 'Already collected via Rent Collection [SKIP_TALLY:RNT#' . ($request->input('linked_rental_payment_id') ?: 'MANUAL') . ']'
                    : "Rent Payment for {$periodLabel}";

                $invoice->payments()->create([
                    'payment_date'          => $request->invoice_date,
                    'amount'                => $paidAmount,
                    'payment_mode_id'       => $modeId,
                    'payment_mode'          => $modeName,
                    'transaction_reference' => $request->transaction_reference,
                    'notes'                 => $payNote,
                    'received_by'           => $user ? $user->id : null,
                ]);
            }

            DB::commit();

            if ($request->input('submit_action') === 'save_and_print') {
                return redirect()
                    ->route('invoices.print', $invoice->id);
            }

            return redirect()
                ->route('rental-invoices.index', ['month' => $request->billing_month, 'year' => $request->billing_year])
                ->with('success', "Rental Invoice #{$invoice->invoice_no} created for {$periodLabel}!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create rental invoice: ' . $e->getMessage());
        }
    }

    /**
     * 1-Click Generate a Rental Invoice directly from an Upcoming Rent row (with or without GST).
     */
    public function quickGenerate(Request $request)
    {
        [$isFullAdmin, $firmId, $user] = $this->getAuthContext();

        $request->validate([
            'rental_id' => 'required|exists:rentals,id',
            'month'     => 'required|string|max:30',
            'year'      => 'required|integer|min:2000|max:2100',
            'gst_mode'  => 'nullable|in:with_gst,without_gst',
        ]);

        $rental = Rental::with(['tenant', 'property.project.firm', 'properties.project', 'firm'])->findOrFail($request->rental_id);
        if (!$isFullAdmin && $firmId && (int) $rental->firm_id !== (int) $firmId) {
            abort(403);
        }

        $monthName = in_array($request->month, self::MONTHS, true) ? $request->month : now()->format('F');
        $year = (int) $request->year;
        $periodLabel = "{$monthName} {$year}";

        // Prevent duplicate invoice for the same rental & month/year
        $existing = self::findPeriodInvoice($rental->id, $monthName, $year);
        if ($existing) {
            if ($request->boolean('open_print')) {
                return redirect()->route('invoices.print', $existing->id);
            }

            return redirect()
                ->route('rental-invoices.index', ['month' => $monthName, 'year' => $year])
                ->with('info', "Invoice #{$existing->invoice_no} already exists for {$periodLabel}.");
        }

        $isGst = $request->input('gst_mode', 'without_gst') === 'with_gst';
        $activeFirm = $rental->firm ?: ($rental->property?->project?->firm ?: ($firmId ? Firm::find($firmId) : Firm::first()));
        $firmActualId = $activeFirm ? $activeFirm->id : ($firmId ?: 1);

        $allProps = $rental->all_properties;
        $propNames = $allProps->isNotEmpty()
            ? $allProps->pluck('property_name')->filter()->join(', ')
            : ($rental->property->property_name ?? 'Rental Unit');
        $projectId = $rental->property?->project_id ?? $allProps->first()?->project_id;

        $rentAmt = (float) ($rental->rent_amount ?? 0);
        $maintAmt = (float) ($rental->maintenance_amount ?? 0);
        $subtotal = $rentAmt + $maintAmt;

        $taxType = $isGst ? 'gst_intra' : 'none';
        $taxPercent = $isGst ? 18.0 : 0.0;
        $rentTax = ($rentAmt * $taxPercent) / 100;
        $maintTax = ($maintAmt * $taxPercent) / 100;
        $totalTax = $rentTax + $maintTax;
        $cgst = $totalTax / 2;
        $sgst = $totalTax / 2;
        $grandTotal = $subtotal + $totalTax;

        $dueDate = self::computeDueDate($rental, $monthName, $year);

        // If Rent Collection payment already exists for this month, link safely without double-posting Tally
        $periodPayment = RentalPayment::where('rental_id', $rental->id)
            ->where('payment_month', $monthName)
            ->where('payment_year', $year)
            ->first();

        $paidAmount = $periodPayment ? min($grandTotal, max(0, (float) $periodPayment->paid_amount)) : 0.0;
        $balanceAmount = max(0, $grandTotal - $paidAmount);
        $paymentStatus = 'unpaid';
        if ($balanceAmount <= 0 && $grandTotal > 0) {
            $paymentStatus = 'paid';
        } elseif ($paidAmount > 0) {
            $paymentStatus = 'partially_paid';
        }

        DB::beginTransaction();
        try {
            $invoiceNo = Invoice::generateNextInvoiceNumber('rental', $firmActualId);
            $firmTitle = $activeFirm?->firm_name ?: 'Authorized Company';
            $agreementRef = $rental->agreement_no ?: ('RA-' . $rental->id);

            $invoice = Invoice::create([
                'firm_id'           => $firmActualId,
                'project_id'        => $projectId,
                'invoice_no'        => $invoiceNo,
                'invoice_type'      => 'rental',
                'invoice_date'      => now()->toDateString(),
                'due_date'          => $dueDate->toDateString(),
                'recipient_name'    => $rental->tenant_name ?? ($rental->tenant?->name ?? 'Tenant'),
                'recipient_phone'   => $rental->tenant_mobile ?? ($rental->tenant?->mobile ?? null),
                'recipient_email'   => $rental->tenant_email ?? ($rental->tenant?->email ?? null),
                'recipient_address' => $rental->tenant?->address ?? 'Dahegam, Bharuch',
                'recipient_gstin'   => $rental->tenant?->gst_no ?? null,
                'tenant_id'         => $rental->tenant_id,
                'rental_id'         => $rental->id,
                'subtotal'          => $subtotal,
                'tax_type'          => $taxType,
                'tax_percent'       => $taxPercent,
                'cgst_amount'       => $cgst,
                'sgst_amount'       => $sgst,
                'igst_amount'       => 0,
                'tax_amount'        => $totalTax,
                'round_off'         => 0,
                'total_amount'      => $grandTotal,
                'paid_amount'       => $paidAmount,
                'balance_amount'    => $balanceAmount,
                'payment_status'    => $paymentStatus,
                'payment_mode'      => $periodPayment?->payment_mode ?: 'Cash',
                'status'            => 'issued',
                'created_by'        => $user ? $user->id : null,
                'bank_name'         => $activeFirm?->bank_name ?? 'Bank of Baroda',
                'bank_account_no'   => $activeFirm?->bank_account_no ?? '',
                'bank_ifsc'         => $activeFirm?->bank_ifsc ?? '',
                'bank_branch'       => $activeFirm?->bank_branch ?? 'Dahegam Branch',
                'terms_conditions'  => $isGst
                    ? "1. Official Rent Tax Invoice issued by {$firmTitle}.\n2. Kindly pay rent on or before the due date."
                    : "1. Official Rent Invoice / Bill issued by {$firmTitle}.\n2. Kindly pay rent on or before the due date.",
                'notes'             => ($isGst ? 'GST Rent Invoice' : 'Rent Bill / Invoice') . " ({$agreementRef}) | [Rent Period: {$periodLabel}]",
            ]);

            $invoice->items()->create([
                'item_type'        => 'rental',
                'item_description' => "Monthly Rent for {$propNames} — {$periodLabel} (Agreement: {$agreementRef})",
                'hsn_sac_code'     => $isGst ? '9972' : '',
                'quantity'         => 1,
                'unit'             => 'Month',
                'unit_price'       => $rentAmt,
                'discount_amount'  => 0,
                'tax_percent'      => $taxPercent,
                'tax_amount'       => $rentTax,
                'total_price'      => $rentAmt + $rentTax,
            ]);

            if ($maintAmt > 0) {
                $invoice->items()->create([
                    'item_type'        => 'rental',
                    'item_description' => "Monthly Maintenance Charges — {$periodLabel}",
                    'hsn_sac_code'     => $isGst ? '9972' : '',
                    'quantity'         => 1,
                    'unit'             => 'Month',
                    'unit_price'       => $maintAmt,
                    'discount_amount'  => 0,
                    'tax_percent'      => $taxPercent,
                    'tax_amount'       => $maintTax,
                    'total_price'      => $maintAmt + $maintTax,
                ]);
            }

            if ($paidAmount > 0 && $periodPayment) {
                $invoice->payments()->create([
                    'payment_date' => $periodPayment->payment_date ?: now()->toDateString(),
                    'amount'       => $paidAmount,
                    'payment_mode' => $periodPayment->payment_mode ?: 'Cash',
                    'notes'        => "Linked from Rent Collection [SKIP_TALLY:RNT#{$periodPayment->id}]",
                    'received_by'  => $user ? $user->id : null,
                ]);
            }

            DB::commit();

            if ($request->boolean('open_print')) {
                return redirect()->route('invoices.print', $invoice->id);
            }

            return redirect()
                ->route('rental-invoices.index', ['month' => $monthName, 'year' => $year])
                ->with('success', "Rental Invoice #{$invoice->invoice_no} generated for {$rental->tenant_name} ({$periodLabel})!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to generate rental invoice: ' . $e->getMessage());
        }
    }
}
