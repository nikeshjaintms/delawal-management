@extends('admin.layouts.app')
@section('title', 'System Commands Runner')
@section('page-title', 'System Commands Runner')

@section('content')
<style>
.sys-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; flex-wrap: wrap; gap: 14px; }
.sys-header h2 { font-size: 23px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 6px; }
.sys-header p { font-size: 13.5px; color: #CBD5E1 !important; margin: 0; font-weight: 500; }
.sys-status-pill {
    display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 999px;
    font-size: 12.5px; font-weight: 700;
}
.sys-status-ok { background: rgba(16, 185, 129, 0.16); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.35); }
.sys-status-warn { background: rgba(239, 68, 68, 0.16); color: #FCA5A5; border: 1px solid rgba(239, 68, 68, 0.35); }

.sys-alert {
    border-radius: 14px; padding: 14px 18px; margin-bottom: 18px; font-size: 13.5px; font-weight: 600;
    display: flex; align-items: flex-start; gap: 12px;
}
.sys-alert-warn { background: rgba(245, 158, 11, 0.14); border: 1px solid rgba(245, 158, 11, 0.35); color: #FDE68A; }
.sys-alert-err { background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.4); color: #FECACA; }
.sys-alert-ok { background: rgba(16, 185, 129, 0.16); border: 1px solid rgba(16, 185, 129, 0.4); color: #A7F3D0; }

.sys-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; margin-bottom: 22px; }
@media(max-width: 960px) { .sys-grid { grid-template-columns: 1fr; } }

.sys-card {
    background: rgba(20, 27, 41, 0.72); backdrop-filter: blur(18px);
    border: 1px solid rgba(255, 255, 255, 0.12); border-radius: 18px; padding: 20px;
    display: flex; flex-direction: column; justify-content: space-between; gap: 16px;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.28);
}
.sys-card-top { display: flex; gap: 14px; align-items: flex-start; }
.sys-icon {
    width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
.tone-primary { background: rgba(37, 99, 235, 0.2); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.35); }
.tone-emerald { background: rgba(16, 185, 129, 0.2); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.35); }
.tone-amber { background: rgba(245, 158, 11, 0.2); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.35); }
.tone-indigo { background: rgba(99, 102, 241, 0.2); color: #A5B4FC; border: 1px solid rgba(99, 102, 241, 0.35); }
.tone-sky { background: rgba(14, 165, 233, 0.2); color: #38BDF8; border: 1px solid rgba(56, 189, 248, 0.35); }
.tone-slate { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; border: 1px solid rgba(148, 163, 184, 0.3); }

.sys-card h3 { font-size: 16px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 6px; }
.sys-card p { font-size: 12.8px; color: #CBD5E1 !important; margin: 0 0 10px; line-height: 1.5; }
.sys-cmd-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.sys-cmd-tag {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 11px; padding: 3px 8px; border-radius: 6px;
    background: rgba(15, 23, 42, 0.85); color: #7DD3FC; border: 1px solid rgba(56, 189, 248, 0.25);
}

.sys-card-foot { display: flex; justify-content: flex-end; }
.btn-run-sys {
    display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px;
    background: #2563EB; color: #FFFFFF; border: 1px solid #3B82F6; font-size: 13px; font-weight: 700;
    cursor: pointer; transition: all .2s ease;
}
.btn-run-sys:hover:not(:disabled) { background: #1D4ED8; transform: translateY(-1px); }
.btn-run-sys:disabled { opacity: 0.45; cursor: not-allowed; }

.sys-console {
    background: #090D16; border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 16px; overflow: hidden;
    margin-bottom: 24px;
}
.sys-console-bar {
    display: flex; justify-content: space-between; align-items: center; padding: 12px 18px;
    background: rgba(30, 41, 59, 0.7); border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    font-size: 12.5px; font-weight: 700; color: #E2E8F0;
}
.sys-console pre {
    margin: 0; padding: 16px 18px; color: #E2E8F0; font-size: 12px; line-height: 1.6;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    white-space: pre-wrap; max-height: 360px; overflow-y: auto;
}

.sys-modal-backdrop {
    position: fixed; inset: 0; background: rgba(2, 6, 23, 0.78); backdrop-filter: blur(6px);
    display: none; align-items: center; justify-content: center; z-index: 9999; padding: 16px;
}
.sys-modal-backdrop.open { display: flex; }
.sys-modal {
    width: 100%; max-width: 440px; background: #0F172A; border: 1px solid rgba(255, 255, 255, 0.15);
    border-radius: 18px; padding: 24px; box-shadow: 0 24px 55px rgba(0, 0, 0, 0.55);
}
.sys-modal h4 { font-size: 17px; font-weight: 800; color: #FFFFFF !important; margin: 0 0 6px; }
.sys-modal p { font-size: 13px; color: #CBD5E1 !important; margin: 0 0 16px; }
.sys-input {
    width: 100%; padding: 11px 14px; border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(15, 23, 42, 0.9); color: #FFFFFF; font-size: 14px; margin-bottom: 14px;
}
.sys-modal-actions { display: flex; justify-content: flex-end; gap: 10px; }
.btn-cancel-sys {
    padding: 9px 16px; border-radius: 10px; background: rgba(255, 255, 255, 0.08);
    color: #E2E8F0; border: 1px solid rgba(255, 255, 255, 0.15); font-weight: 700; cursor: pointer;
}
</style>

<div class="sys-header">
    <div>
        <h2><i class="fa-solid fa-terminal" style="color:#38BDF8;"></i> System Commands Runner</h2>
        <p>Run allow-listed maintenance, cache, migration, Tally sync, and per-firm testing seed commands securely with Admin + <code>.env</code> password verification.</p>
    </div>
    <div>
        @if($passwordConfigured)
            <span class="sys-status-pill sys-status-ok"><i class="fa-solid fa-shield-halved"></i> Password Protection Active</span>
        @else
            <span class="sys-status-pill sys-status-warn"><i class="fa-solid fa-triangle-exclamation"></i> Set SYSTEM_COMMAND_PASSWORD in .env</span>
        @endif
    </div>
</div>

@if(!$passwordConfigured)
    <div class="sys-alert sys-alert-warn">
        <i class="fa-solid fa-key" style="margin-top:2px;"></i>
        <div>
            <strong>Setup Required:</strong> Add <code>SYSTEM_COMMAND_PASSWORD=your_secret_password</code> in your <code>.env</code> file (and run <code>php artisan config:clear</code> if config was cached) before running commands from the UI or CLI.
        </div>
    </div>
@endif

@if(session('success'))
    <div class="sys-alert sys-alert-ok">
        <i class="fa-solid fa-circle-check" style="margin-top:2px;"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if(session('command_error'))
    <div class="sys-alert sys-alert-err">
        <i class="fa-solid fa-circle-xmark" style="margin-top:2px;"></i>
        <div>{{ session('command_error') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="sys-alert sys-alert-err">
        <i class="fa-solid fa-lock" style="margin-top:2px;"></i>
        <div>{{ $errors->first() }}</div>
    </div>
@endif

@if(session('command_result'))
    @php $res = session('command_result'); @endphp
    <div class="sys-console">
        <div class="sys-console-bar">
            <span><i class="fa-solid fa-square-terminal"></i> {{ $res['label'] }} ({{ $res['action'] }})</span>
            <span style="color: {{ $res['success'] ? '#34D399' : '#F87171' }};">
                {{ $res['success'] ? 'SUCCESS' : 'FAILED' }} &bull; {{ $res['duration_ms'] }}ms
            </span>
        </div>
        <pre>{{ $res['output'] }}</pre>
    </div>
@endif

<div class="sys-grid">
    @foreach($commands as $actionKey => $cmd)
        <div class="sys-card">
            <div class="sys-card-top">
                <div class="sys-icon tone-{{ $cmd['tone'] }}">
                    <i class="{{ $cmd['icon'] }}"></i>
                </div>
                <div>
                    <h3>{{ $cmd['label'] }}</h3>
                    <p>{{ $cmd['description'] }}</p>
                    <div class="sys-cmd-tags">
                        @foreach($cmd['artisan'] as $cli)
                            <span class="sys-cmd-tag">php artisan {{ $cli }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="sys-card-foot">
                <button
                    type="button"
                    class="btn-run-sys"
                    {{ !$passwordConfigured ? 'disabled' : '' }}
                    onclick="openSystemCommandModal('{{ $actionKey }}', @js($cmd['label']))">
                    <i class="fa-solid fa-lock"></i> Run with Password
                </button>
            </div>
        </div>
    @endforeach
</div>

<div class="sys-modal-backdrop" id="sysCommandModal" aria-hidden="true">
    <div class="sys-modal">
        <h4><i class="fa-solid fa-shield-halved" style="color:#38BDF8;"></i> Verify Command Password</h4>
        <p id="sysModalDesc">Enter <code>SYSTEM_COMMAND_PASSWORD</code> to run this action.</p>

        <form method="POST" action="{{ route('system-commands.run') }}">
            @csrf
            <input type="hidden" name="action" id="sysModalAction" value="{{ old('action') }}">
            <input
                type="password"
                name="command_password"
                id="sysModalPassword"
                class="sys-input"
                placeholder="Enter secret command password..."
                autocomplete="off"
                required>
            <div class="sys-modal-actions">
                <button type="button" class="btn-cancel-sys" onclick="closeSystemCommandModal()">Cancel</button>
                <button type="submit" class="btn-run-sys">
                    <i class="fa-solid fa-play"></i> Confirm &amp; Run
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSystemCommandModal(action, label) {
    const modal = document.getElementById('sysCommandModal');
    document.getElementById('sysModalAction').value = action;
    document.getElementById('sysModalDesc').innerHTML =
        'Enter <code>SYSTEM_COMMAND_PASSWORD</code> to execute <strong>' + label + '</strong>.';
    document.getElementById('sysModalPassword').value = '';
    modal.classList.add('open');
    setTimeout(() => document.getElementById('sysModalPassword').focus(), 80);
}

function closeSystemCommandModal() {
    document.getElementById('sysCommandModal').classList.remove('open');
}

document.getElementById('sysCommandModal')?.addEventListener('click', function (e) {
    if (e.target === this) {
        closeSystemCommandModal();
    }
});

@if($errors->has('command_password') && old('action'))
document.addEventListener('DOMContentLoaded', function () {
    openSystemCommandModal(@js(old('action')), @js(old('action')));
});
@endif
</script>
@endsection
