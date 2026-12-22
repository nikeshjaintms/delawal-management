{{-- Quick Add Invoice Item Type Modal & Shared Dynamic Dropdown Logic --}}
<div id="quickItemTypeModal" style="display:none;position:fixed;inset:0;background:rgba(2,6,23,0.75);backdrop-filter:blur(6px);z-index:99999;align-items:center;justify-content:center;padding:16px;">
    <div style="width:100%;max-width:440px;background:#0F172A;border:1px solid rgba(255,255,255,0.16);border-radius:16px;padding:22px;box-shadow:0 24px 60px rgba(0,0,0,0.55);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h4 style="margin:0;color:#FFFFFF;font-size:16px;font-weight:800;"><i class="fa-solid fa-tags" style="color:#60A5FA;margin-right:6px;"></i>Quick Add Item Type</h4>
            <button type="button" onclick="closeQuickItemTypeModal()" style="background:none;border:none;color:#94A3B8;font-size:18px;cursor:pointer;">&times;</button>
        </div>
        <div id="qtErrorBox" style="display:none;background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.38);color:#FCA5A5;padding:8px 12px;border-radius:8px;font-size:12px;margin-bottom:10px;"></div>
        <div style="margin-bottom:12px;">
            <label style="display:block;font-size:12px;font-weight:700;color:#CBD5E1;margin-bottom:5px;">Item Type Name *</label>
            <input type="text" id="qtName" class="f-control" placeholder="e.g. Parking Charge, Legal Fees" autocomplete="new-password">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:700;color:#CBD5E1;margin-bottom:5px;">Default HSN / SAC</label>
                <input type="text" id="qtHsn" class="f-control" placeholder="997212" autocomplete="new-password">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:700;color:#CBD5E1;margin-bottom:5px;">Default Unit</label>
                <input type="text" id="qtUnit" class="f-control" value="Nos" placeholder="Nos, Sq.Ft, Month" autocomplete="new-password">
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <a href="{{ route('invoice-item-types.index') }}" target="_blank" style="font-size:12px;color:#93C5FD;text-decoration:none;">
                <i class="fa-solid fa-up-right-from-square"></i> Open Full Master
            </a>
            <div style="display:flex;gap:8px;">
                <button type="button" onclick="closeQuickItemTypeModal()" class="btn-secondary-custom" style="padding:8px 14px;font-size:12.5px;">Cancel</button>
                <button type="button" onclick="submitQuickItemType()" id="qtSaveBtn" class="btn-gold" style="padding:8px 16px;font-size:12.5px;">
                    <i class="fa-solid fa-plus"></i> Save &amp; Add
                </button>
            </div>
        </div>
    </div>
</div>

@php
    $itemTypePayload = ($itemTypes ?? collect())->map(function ($t) {
        return [
            'code'            => $t->code,
            'name'            => $t->name,
            'default_hsn_sac' => $t->default_hsn_sac ?? '',
            'default_unit'    => $t->default_unit ?? 'Nos',
        ];
    })->values()->all();
@endphp
<script>
window.invoiceItemTypes = @json($itemTypePayload);

function buildItemTypeOptions(selectedCode) {
    const list = window.invoiceItemTypes || [];
    let hasMatch = false;
    let html = list.map(t => {
        const isSel = selectedCode && t.code === selectedCode;
        if (isSel) hasMatch = true;
        return `<option value="${t.code}" data-hsn="${t.default_hsn_sac || ''}" data-unit="${t.default_unit || 'Nos'}" ${isSel ? 'selected' : ''}>${t.name}</option>`;
    }).join('');

    if (selectedCode && !hasMatch) {
        html = `<option value="${selectedCode}" selected>${selectedCode}</option>` + html;
    }
    return html;
}

function onItemTypeChange(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    if (!opt) return;
    const row = selectEl.closest('tr');
    if (!row) return;

    const hsnVal = opt.getAttribute('data-hsn') || '';
    const unitVal = opt.getAttribute('data-unit') || '';
    const hsnEl = row.querySelector('.item-hsn');
    const unitEl = row.querySelector('.item-unit');

    if (hsnEl && !hsnEl.value.trim() && hsnVal) {
        hsnEl.value = hsnVal;
    }
    if (unitEl && (!unitEl.value.trim() || unitEl.value.trim() === 'Nos') && unitVal) {
        unitEl.value = unitVal;
    }
}

function syncAllItemTypeDropdowns(selectNewCode) {
    document.querySelectorAll('select.item-type').forEach((sel, idx, all) => {
        const current = (selectNewCode && idx === all.length - 1) ? selectNewCode : sel.value;
        sel.innerHTML = buildItemTypeOptions(current);
        if (selectNewCode && idx === all.length - 1) {
            onItemTypeChange(sel);
        }
    });
}

function openQuickItemTypeModal() {
    const m = document.getElementById('quickItemTypeModal');
    const err = document.getElementById('qtErrorBox');
    if (err) err.style.display = 'none';
    document.getElementById('qtName').value = '';
    document.getElementById('qtHsn').value = '';
    document.getElementById('qtUnit').value = 'Nos';
    m.style.display = 'flex';
    setTimeout(() => document.getElementById('qtName').focus(), 50);
}

function closeQuickItemTypeModal() {
    document.getElementById('quickItemTypeModal').style.display = 'none';
}

function submitQuickItemType() {
    const name = document.getElementById('qtName').value.trim();
    const hsn = document.getElementById('qtHsn').value.trim();
    const unit = document.getElementById('qtUnit').value.trim() || 'Nos';
    const err = document.getElementById('qtErrorBox');
    const btn = document.getElementById('qtSaveBtn');

    if (!name) {
        err.textContent = 'Please enter an Item Type Name.';
        err.style.display = 'block';
        return;
    }

    const firmSelect = document.getElementById('firmSelect');
    const firmId = firmSelect ? firmSelect.value : null;

    btn.disabled = true;
    fetch(`{{ route('invoice-item-types.store') }}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
        },
        body: JSON.stringify({
            name: name,
            default_hsn_sac: hsn,
            default_unit: unit,
            firm_id: firmId || null
        })
    })
    .then(async res => {
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.message || 'Could not save Item Type');
        }
        window.invoiceItemTypes.push({
            code: data.item_type.code,
            name: data.item_type.name,
            default_hsn_sac: data.item_type.default_hsn_sac || '',
            default_unit: data.item_type.default_unit || 'Nos'
        });
        syncAllItemTypeDropdowns(data.item_type.code);
        closeQuickItemTypeModal();
    })
    .catch(e => {
        err.textContent = e.message || 'Failed to add Item Type.';
        err.style.display = 'block';
    })
    .finally(() => {
        btn.disabled = false;
    });
}
</script>
