<?php

use App\Helpers\AccountingHelper;

if (!function_exists('formatIndianCurrency')) {
    /**
     * Format a numeric amount in the standard Indian Numbering System (Lakhs & Crores).
     * Example: 125000 -> ₹1,25,000.00
     * Example: 5740190102.78 -> ₹5,74,01,90,102.78
     *
     * @param float|int|string|null $number
     * @param int $decimals
     * @param bool $withSymbol
     * @return string
     */
    function formatIndianCurrency($number, int $decimals = 2, bool $withSymbol = true): string
    {
        return AccountingHelper::formatIndianCurrency($number, $decimals, $withSymbol);
    }
}

if (!function_exists('numberToWordsIndian')) {
    /**
     * Convert number to words in Indian numbering system (Rupees and Paise)
     *
     * @param float|int|string|null $number
     * @return string
     */
    function numberToWordsIndian($number): string
    {
        return AccountingHelper::numberToWordsIndian($number);
    }
}

if (!function_exists('resolveFirmFromModel')) {
    /**
     * Resolve the owning Firm model from a record by traversing common relations.
     *
     * @param mixed $entity
     * @param int $depth
     * @return \App\Models\Firm|null
     */
    function resolveFirmFromModel($entity, int $depth = 0): ?\App\Models\Firm
    {
        if ($entity instanceof \App\Models\Firm) {
            return $entity;
        }
        if ($depth > 3 || (!is_object($entity) && !is_array($entity))) {
            return null;
        }

        if (is_array($entity)) {
            if (!empty($entity['firm']) && $entity['firm'] instanceof \App\Models\Firm) {
                return $entity['firm'];
            }
            if (!empty($entity['firm_id']) && is_numeric($entity['firm_id'])) {
                return \App\Models\Firm::find($entity['firm_id']);
            }
            foreach (['project', 'booking', 'propertySale', 'rental', 'property'] as $arrKey) {
                if (!empty($entity[$arrKey])) {
                    $found = resolveFirmFromModel($entity[$arrKey], $depth + 1);
                    if ($found) {
                        return $found;
                    }
                }
            }
            return null;
        }

        try {
            if (method_exists($entity, 'relationLoaded') && $entity->relationLoaded('firm')) {
                $loaded = $entity->getRelation('firm');
                if ($loaded instanceof \App\Models\Firm) {
                    return $loaded;
                }
            }
            if (!empty($entity->firm_id) && is_numeric($entity->firm_id)) {
                $f = \App\Models\Firm::find($entity->firm_id);
                if ($f) {
                    return $f;
                }
            }
            if (isset($entity->firm) && $entity->firm instanceof \App\Models\Firm) {
                return $entity->firm;
            }
        } catch (\Throwable $e) {
            // Continue traversing fallback relations
        }

        foreach (['share', 'partner', 'rental', 'propertySale', 'booking', 'project', 'property', 'propertyMaster', 'purchaseOrder', 'invoice'] as $rel) {
            try {
                $hasRel = (method_exists($entity, 'relationLoaded') && $entity->relationLoaded($rel))
                    || method_exists($entity, $rel)
                    || isset($entity->{$rel});
                if ($hasRel) {
                    $sub = $entity->{$rel};
                    if ($sub && $sub !== $entity) {
                        $found = resolveFirmFromModel($sub, $depth + 1);
                        if ($found) {
                            return $found;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Ignore missing relation/table on partial entities
            }
        }

        try {
            if ($entity instanceof \App\Models\Partner) {
                $firstShare = $entity->relationLoaded('shares')
                    ? $entity->shares->first()
                    : $entity->shares()->with('firm')->first();
                if ($firstShare) {
                    return resolveFirmFromModel($firstShare, $depth + 1);
                }
            }
        } catch (\Throwable $e) {
            // Ignore
        }

        try {
            if (method_exists($entity, 'firms')) {
                $firms = $entity->relationLoaded('firms') ? $entity->firms : $entity->firms()->get();
                if ($firms && $firms->count() === 1) {
                    return $firms->first();
                }
            }
        } catch (\Throwable $e) {
            // Ignore missing pivot table in isolated environments
        }

        return null;
    }
}

if (!function_exists('resolveFirmFromRequestScope')) {
    /**
     * Resolve a Firm from explicit request or filter parameters (admin/report scope only).
     *
     * @param array $filters
     * @return \App\Models\Firm|null
     */
    function resolveFirmFromRequestScope(array $filters = []): ?\App\Models\Firm
    {
        if (auth()->check() && method_exists(auth()->user(), 'isAdmin') && !auth()->user()->isAdmin()) {
            return null;
        }

        try {
            $firmId = request()->input('firm_id') ?: ($filters['firm_id'] ?? null);
            if (!empty($firmId) && is_numeric($firmId)) {
                $f = \App\Models\Firm::find($firmId);
                if ($f) {
                    return $f;
                }
            }

            $projectId = request()->input('project_id')
                ?: (request()->input('filter_project')
                ?: ($filters['project_id'] ?? ($filters['filter_project'] ?? null)));
            if (!empty($projectId) && is_numeric($projectId)) {
                $f = resolveFirmFromModel(\App\Models\Project::with('firm')->find($projectId));
                if ($f) {
                    return $f;
                }
            }

            $propertyId = request()->input('property_id')
                ?: (request()->input('filter_property')
                ?: ($filters['property_id'] ?? ($filters['filter_property'] ?? null)));
            if (!empty($propertyId) && is_numeric($propertyId)) {
                $f = resolveFirmFromModel(\App\Models\Property::with(['firm', 'project.firm'])->find($propertyId));
                if ($f) {
                    return $f;
                }
            }

            $pmId = request()->input('property_master_id') ?: ($filters['property_master_id'] ?? null);
            if (!empty($pmId) && is_numeric($pmId)) {
                $f = resolveFirmFromModel(\App\Models\PropertyMaster::with('firm')->find($pmId));
                if ($f) {
                    return $f;
                }
            }

            foreach ([
                ['param' => 'rental_id', 'alt' => 'filter_rental', 'class' => \App\Models\Rental::class],
                ['param' => 'booking_id', 'alt' => 'filter_booking', 'class' => \App\Models\Booking::class],
                ['param' => 'property_sale_id', 'alt' => 'filter_sale', 'class' => \App\Models\PropertySale::class],
            ] as $cfg) {
                $idVal = request()->input($cfg['param'])
                    ?: (request()->input($cfg['alt'])
                    ?: ($filters[$cfg['param']] ?? ($filters[$cfg['alt']] ?? null)));
                if (!empty($idVal) && is_numeric($idVal) && class_exists($cfg['class'])) {
                    $f = resolveFirmFromModel($cfg['class']::find($idVal));
                    if ($f) {
                        return $f;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Request may not exist in CLI/console contexts or tables may be absent in isolated tests
        }

        return null;
    }
}

if (!function_exists('resolvePdfFirm')) {
    /**
     * Resolve the correct Firm for a PDF view from explicit arguments, record models,
     * request filters, or single-firm collections before falling back to active/top firm.
     *
     * @param array $viewData
     * @param mixed $explicitFirm
     * @return \App\Models\Firm|null
     */
    function resolvePdfFirm(array $viewData = [], $explicitFirm = null): ?\App\Models\Firm
    {
        if ($explicitFirm instanceof \App\Models\Firm) {
            return $explicitFirm;
        }
        if (!empty($explicitFirm) && is_numeric($explicitFirm)) {
            $f = \App\Models\Firm::find($explicitFirm);
            if ($f) {
                return $f;
            }
        }

        foreach (['firm', 'reportFirm', 'selectedFirm', 'voucherFirm', 'statementFirm', 'bookingFirm', 'saleFirm', 'expenseFirm', 'receiptFirm', 'rntFirm', 'activeFirm'] as $key) {
            if (!array_key_exists($key, $viewData)) {
                continue;
            }
            $val = $viewData[$key];
            if ($val instanceof \App\Models\Firm) {
                return $val;
            }
            if (!empty($val) && is_numeric($val)) {
                $f = \App\Models\Firm::find($val);
                if ($f) {
                    return $f;
                }
            }
        }

        foreach (['payout', 'partner', 'booking', 'sale', 'propertySale', 'expense', 'rentalPayment', 'rental', 'invoice', 'purchaseOrder', 'project', 'activeProp', 'property', 'propertyMaster', 'broker', 'contractor', 'customer', 'material', 'seller', 'tenant', 'vendor', 'loan'] as $entityKey) {
            if (!empty($viewData[$entityKey])) {
                $f = resolveFirmFromModel($viewData[$entityKey]);
                if ($f) {
                    return $f;
                }
            }
        }

        $filters = is_array($viewData['filters'] ?? null) ? $viewData['filters'] : [];
        $reqFirm = resolveFirmFromRequestScope($filters);
        if ($reqFirm) {
            return $reqFirm;
        }

        foreach (['bookings', 'sales', 'expenses', 'incomes', 'rentals', 'rentalPayments', 'commissions', 'brokers', 'contractors', 'customers', 'materials', 'projects', 'propertyMasters', 'sellers', 'tenants', 'vendors', 'invoices', 'purchaseOrders', 'loans', 'notes', 'projectsData', 'records'] as $listKey) {
            $list = $viewData[$listKey] ?? null;
            if (!is_iterable($list)) {
                continue;
            }
            $firmIds = [];
            $firstResolvedFirm = null;
            $count = 0;
            foreach ($list as $item) {
                if (++$count > 200) {
                    break;
                }
                $itemFirm = resolveFirmFromModel($item);
                if ($itemFirm) {
                    $firmIds[$itemFirm->id] = true;
                    $firstResolvedFirm ??= $itemFirm;
                    if (count($firmIds) > 1) {
                        break;
                    }
                }
            }
            if (count($firmIds) === 1 && $firstResolvedFirm) {
                return $firstResolvedFirm;
            }
            if (count($firmIds) > 1) {
                break;
            }
        }

        return getActiveFirm(null);
    }
}

if (!function_exists('getActiveFirm')) {
    /**
     * Resolve the active firm model dynamically from context, request filter, session, or user.
     *
     * @param mixed $explicitFirm
     * @return \App\Models\Firm|null
     */
    function getActiveFirm($explicitFirm = null): ?\App\Models\Firm
    {
        if ($explicitFirm instanceof \App\Models\Firm) {
            return $explicitFirm;
        }
        if (!empty($explicitFirm) && is_numeric($explicitFirm)) {
            $f = \App\Models\Firm::find($explicitFirm);
            if ($f) return $f;
        }
        $reqFirm = resolveFirmFromRequestScope();
        if ($reqFirm) {
            return $reqFirm;
        }
        if (session()->has('firm_id') && session('firm_id')) {
            $f = \App\Models\Firm::find(session('firm_id'));
            if ($f) return $f;
        }
        if (auth()->check() && auth()->user()?->firm_id) {
            $f = \App\Models\Firm::find(auth()->user()->firm_id);
            if ($f) return $f;
        }
        return \App\Models\Firm::first();
    }
}

if (!function_exists('getActiveFirmName')) {
    /**
     * Get the active firm name.
     *
     * @param mixed $explicitFirm
     * @param string $fallback
     * @return string
     */
    function getActiveFirmName($explicitFirm = null, string $fallback = 'ERP Management'): string
    {
        $f = getActiveFirm($explicitFirm);
        return $f?->firm_name ?: (session('firm_name') ?: $fallback);
    }
}

if (!function_exists('resolveFirmLogoUrl')) {
    /**
     * Resolve a Firm's uploaded logo URL strictly from its firm_logo field.
     * Returns null when the firm has no logo image configured or the file does not exist.
     */
    function resolveFirmLogoUrl(?\App\Models\Firm $firm = null): ?string
    {
        $logo = $firm?->firm_logo;
        if (empty($logo)) {
            return null;
        }

        if (file_exists(public_path('storage/' . $logo))) {
            return asset('storage/' . $logo);
        }
        if (file_exists(public_path($logo))) {
            return asset($logo);
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($logo)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($logo);
        }

        return null;
    }
}

