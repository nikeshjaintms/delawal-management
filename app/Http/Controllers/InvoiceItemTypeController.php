<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use App\Models\InvoiceItemType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceItemTypeController extends Controller
{
    protected function getAuthContext(): array
    {
        $user = Auth::user();
        $isFirmSession = session('login_type') === 'firm' && session('firm_id');
        $isFullAdmin = $user && $user->isAdmin() && !$isFirmSession;
        $firmId = $isFirmSession
            ? (int) session('firm_id')
            : ($user && $user->firm_id ? (int) $user->firm_id : null);

        return [$isFullAdmin, $firmId, $user];
    }

    public function index(Request $request)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        $query = InvoiceItemType::with('firm')
            ->orderBy('sort_order')
            ->orderBy('id');

        if (!$isFullAdmin && $firmId) {
            $query->where(function ($q) use ($firmId) {
                $q->whereNull('firm_id')->orWhere('firm_id', $firmId);
            });
        } elseif ($request->filled('firm_id')) {
            if ($request->firm_id === 'global') {
                $query->whereNull('firm_id');
            } else {
                $query->where('firm_id', $request->firm_id);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('default_hsn_sac', 'like', "%{$s}%")
                  ->orWhere('default_unit', 'like', "%{$s}%");
            });
        }

        $itemTypes = $query->paginate(20)->withQueryString();
        $firms = $isFullAdmin
            ? Firm::where('status', 'active')->orderBy('firm_name')->get()
            : ($firmId ? Firm::where('id', $firmId)->get() : collect());

        return view('admin.invoice-item-types.index', compact('itemTypes', 'firms', 'isFullAdmin', 'firmId'));
    }

    public function store(Request $request)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        $validated = $request->validate([
            'name'            => 'required|string|max:120',
            'code'            => 'nullable|string|max:60',
            'default_hsn_sac' => 'nullable|string|max:30',
            'default_unit'    => 'nullable|string|max:30',
            'firm_id'         => 'nullable|exists:firms,id',
            'status'          => 'nullable|in:active,inactive',
            'sort_order'      => 'nullable|integer|min:0|max:9999',
        ]);

        $targetFirmId = $isFullAdmin
            ? ($validated['firm_id'] ?? null)
            : $firmId;

        $code = InvoiceItemType::generateUniqueCode($validated['name'], $validated['code'] ?? null);
        $nextOrder = (int) (InvoiceItemType::max('sort_order') ?? 0) + 1;

        $itemType = InvoiceItemType::create([
            'firm_id'         => $targetFirmId,
            'code'            => $code,
            'name'            => trim($validated['name']),
            'default_hsn_sac' => trim((string) ($validated['default_hsn_sac'] ?? '')),
            'default_unit'    => trim((string) ($validated['default_unit'] ?? 'Nos')) ?: 'Nos',
            'status'          => $validated['status'] ?? 'active',
            'sort_order'      => $validated['sort_order'] ?? $nextOrder,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => "Item Type '{$itemType->name}' added to Master.",
                'item_type' => $itemType,
            ], 201);
        }

        return redirect()
            ->route('invoice-item-types.index')
            ->with('success', "Item Type '{$itemType->name}' added successfully.");
    }

    public function update(Request $request, InvoiceItemType $invoiceItemType)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        if (!$isFullAdmin && (int) $invoiceItemType->firm_id !== (int) $firmId) {
            abort(403, 'You can only edit item types belonging to your firm.');
        }

        $validated = $request->validate([
            'name'            => 'required|string|max:120',
            'default_hsn_sac' => 'nullable|string|max:30',
            'default_unit'    => 'nullable|string|max:30',
            'firm_id'         => 'nullable|exists:firms,id',
            'status'          => 'required|in:active,inactive',
            'sort_order'      => 'nullable|integer|min:0|max:9999',
        ]);

        $targetFirmId = $isFullAdmin
            ? ($validated['firm_id'] ?? null)
            : $invoiceItemType->firm_id;

        $invoiceItemType->update([
            'firm_id'         => $targetFirmId,
            'name'            => trim($validated['name']),
            'default_hsn_sac' => trim((string) ($validated['default_hsn_sac'] ?? '')),
            'default_unit'    => trim((string) ($validated['default_unit'] ?? 'Nos')) ?: 'Nos',
            'status'          => $validated['status'],
            'sort_order'      => $validated['sort_order'] ?? $invoiceItemType->sort_order,
        ]);

        return redirect()
            ->route('invoice-item-types.index')
            ->with('success', "Item Type '{$invoiceItemType->name}' updated successfully.");
    }

    public function destroy(InvoiceItemType $invoiceItemType)
    {
        [$isFullAdmin, $firmId] = $this->getAuthContext();

        if (!$isFullAdmin && (int) $invoiceItemType->firm_id !== (int) $firmId) {
            abort(403, 'You can only delete item types belonging to your firm.');
        }

        if ($invoiceItemType->code === 'custom') {
            return back()->with('error', "The default 'Custom Item' type cannot be deleted.");
        }

        $name = $invoiceItemType->name;
        $invoiceItemType->delete();

        return redirect()
            ->route('invoice-item-types.index')
            ->with('success', "Item Type '{$name}' deleted.");
    }
}
