@extends('layouts.master')

@section('title', 'System Maintenance & Terminal')

@section('content')
<div class="container-fluid">
    <!-- Header Card -->
    <div class="card bg-info-subtle shadow-none position-relative overflow-hidden mb-4">
        <div class="card-body px-4 py-3">
            <div class="row align-items-center">
                <div class="col-9">
                    <h4 class="fw-semibold mb-8">System Maintenance &amp; Terminal</h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a class="text-muted text-decoration-none" href="{{ route('admin.home') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Terminal &amp; Maintenance</li>
                        </ol>
                    </nav>
                </div>
                <div class="col-3 text-center mb-n5">
                    <i class="ti ti-terminal-2 text-info opacity-50" style="font-size: 80px;"></i>
                </div>
            </div>
        </div>
    </div>

    @if (! ($systemInfo['dom_extension'] ?? true))
    <div class="alert alert-warning border border-warning-subtle shadow-sm d-flex align-items-start mb-4" role="alert">
        <i class="ti ti-alert-triangle fs-6 me-3 text-warning mt-1"></i>
        <div>
            <h6 class="fw-bold mb-1 text-warning-emphasis">PHP "dom" &amp; "xml" Extensions Missing</h6>
            <p class="mb-1 text-muted fs-3">
                Laravel 11 Artisan console requires the <code>dom</code> and <code>xml</code> PHP extensions to format terminal output.
                Without them, raw Artisan commands report <code>Class "DOMDocument" not found</code>.
            </p>
            <p class="mb-0 fs-3">
                <strong>How to enable:</strong> In your cPanel dashboard, search for <strong>Select PHP Version</strong>, switch to the <strong>Extensions</strong> tab, and check the boxes for <code>dom</code> and <code>xml</code>.
            </p>
        </div>
    </div>
    @endif

    <!-- System Diagnostics Bar -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card border mb-0 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-2 text-uppercase fw-semibold">PHP Environment</span>
                            <h5 class="mb-0 mt-1 fw-bold">v{{ $systemInfo['php_version'] }}</h5>
                            <small class="text-muted">Laravel v{{ $systemInfo['laravel_version'] }}</small>
                        </div>
                        <div class="round-40 rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center">
                            <i class="ti ti-brand-php fs-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card border mb-0 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-2 text-uppercase fw-semibold">Database Connection</span>
                            <h5 class="mb-0 mt-1 fw-bold {{ $systemInfo['db_connected'] ? 'text-success' : 'text-danger' }}">
                                <i class="ti ti-circle-filled fs-2 me-1"></i>{{ $systemInfo['db_connected'] ? 'Connected' : 'Disconnected' }}
                            </h5>
                            <small class="text-muted">{{ $systemInfo['db_name'] }}</small>
                        </div>
                        <div class="round-40 rounded-circle bg-success-subtle text-success d-flex align-items-center justify-content-center">
                            <i class="ti ti-database fs-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card border mb-0 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-2 text-uppercase fw-semibold">File Permissions</span>
                            <h5 class="mb-0 mt-1 fw-bold {{ $systemInfo['storage_writable'] && $systemInfo['cache_writable'] ? 'text-success' : 'text-danger' }}">
                                {{ $systemInfo['storage_writable'] ? 'Storage OK' : 'Storage Locked' }}
                            </h5>
                            <small class="text-muted">{{ $systemInfo['cache_writable'] ? 'Cache OK' : 'Cache Locked' }}</small>
                        </div>
                        <div class="round-40 rounded-circle bg-warning-subtle text-warning d-flex align-items-center justify-content-center">
                            <i class="ti ti-folder-check fs-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card border mb-0 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted fs-2 text-uppercase fw-semibold">Disk Free Space</span>
                            <h5 class="mb-0 mt-1 fw-bold">{{ $systemInfo['disk_free'] }}</h5>
                            <small class="text-muted">Total: {{ $systemInfo['disk_total'] }}</small>
                        </div>
                        <div class="round-40 rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center">
                            <i class="ti ti-device-sd-card fs-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action Cards Grid -->
    <div class="card border mb-4">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
            <div>
                <h5 class="card-title mb-0 fw-semibold">1-Click Maintenance Actions</h5>
                <small class="text-muted">Execute maintenance routines directly on the server without needing SSH access.</small>
            </div>
            <span class="badge bg-primary-subtle text-primary">Artisan Web Engine</span>
        </div>
        <div class="card-body p-4">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
                @foreach($commands as $key => $meta)
                    <div class="col">
                        <div class="card border h-100 mb-0 shadow-none hover-shadow transition-all">
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div class="d-flex align-items-start gap-3 mb-3">
                                    <div class="round-40 rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0">
                                        <i class="{{ $meta['icon'] }} fs-6"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-1 fw-bold text-dark">{{ $meta['label'] }}</h6>
                                        <p class="text-muted fs-2 mb-0 lh-sm">{{ $meta['desc'] }}</p>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                    <code class="fs-2 text-muted">php artisan {{ $meta['cmd'] }}</code>
                                    <button type="button" 
                                            class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 btn-run-cmd" 
                                            data-cmd="{{ $key }}"
                                            data-label="{{ $meta['label'] }}">
                                        <i class="ti ti-player-play fs-3"></i> Run
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Live Terminal Console -->
    <div class="card border bg-dark text-white shadow-lg overflow-hidden mb-4">
        <div class="card-header bg-black bg-opacity-50 border-bottom border-secondary d-flex align-items-center justify-content-between py-2 px-3">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger rounded-circle p-1" style="width:10px; height:10px;"></span>
                <span class="badge bg-warning rounded-circle p-1" style="width:10px; height:10px;"></span>
                <span class="badge bg-success rounded-circle p-1" style="width:10px; height:10px;"></span>
                <span class="ms-2 fs-2 text-light font-monospace">Server Terminal Console</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-light py-1 px-2 fs-2" id="btnClearConsole">
                    <i class="ti ti-eraser me-1"></i> Clear
                </button>
                <button type="button" class="btn btn-sm btn-outline-light py-1 px-2 fs-2" id="btnCopyConsole">
                    <i class="ti ti-copy me-1"></i> Copy
                </button>
            </div>
        </div>
        <div class="card-body p-3 font-monospace" style="background-color: #0b0f19; min-height: 260px; max-height: 480px; overflow-y: auto;" id="terminalConsole">
            <div class="text-muted fs-2 mb-2">// Pennvest Interactive Server Console Ready.</div>
            <div class="text-muted fs-2 mb-3">// Click any maintenance action above to execute commands live.</div>
            
            @if(session('terminal_output'))
                <div class="text-info mb-1">> Executed: {{ session('executed_command') }} [{{ now()->format('H:i:s') }}]</div>
                <pre class="text-success fs-3 mb-3" style="white-space: pre-wrap;">{{ session('terminal_output') }}</pre>
            @endif

            <div id="liveOutput"></div>
            <div class="d-flex align-items-center gap-2 text-success mt-2" id="consoleCursor">
                <span>admin@pennvest:~$</span>
                <span class="terminal-blink">_</span>
            </div>
        </div>
    </div>
</div>

<style>
    .transition-all {
        transition: all 0.2s ease;
    }
    .hover-shadow:hover {
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08) !important;
        border-color: rgba(93, 135, 255, 0.4) !important;
    }
    .terminal-blink {
        animation: blink 1s infinite;
    }
    @keyframes blink {
        0%, 49% { opacity: 1; }
        50%, 100% { opacity: 0; }
    }
</style>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const liveOutput = document.getElementById('liveOutput');
        const terminalConsole = document.getElementById('terminalConsole');
        const btnClear = document.getElementById('btnClearConsole');
        const btnCopy = document.getElementById('btnCopyConsole');
        const runButtons = document.querySelectorAll('.btn-run-cmd');

        btnClear.addEventListener('click', function () {
            liveOutput.innerHTML = '';
        });

        btnCopy.addEventListener('click', function () {
            const text = terminalConsole.innerText;
            navigator.clipboard.writeText(text).then(() => {
                const originalText = btnCopy.innerHTML;
                btnCopy.innerHTML = '<i class="ti ti-check me-1"></i> Copied!';
                setTimeout(() => { btnCopy.innerHTML = originalText; }, 2000);
            });
        });

        runButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                const cmdKey = this.getAttribute('data-cmd');
                const cmdLabel = this.getAttribute('data-label');
                
                // Disable button and show spinner
                const originalHtml = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Running...';

                // Append starting message to terminal
                const timeStr = new Date().toLocaleTimeString();
                const logEntry = document.createElement('div');
                logEntry.className = 'mb-2';
                logEntry.innerHTML = `<div class="text-warning">> Running ${cmdLabel}... [${timeStr}]</div><div class="text-muted fs-2">Waiting for server response...</div>`;
                liveOutput.appendChild(logEntry);
                terminalConsole.scrollTop = terminalConsole.scrollHeight;

                fetch('{{ route("admin.system-maintenance.execute") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ command: cmdKey })
                })
                .then(res => res.json())
                .then(data => {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;

                    const resultClass = data.success ? 'text-success' : 'text-danger';
                    logEntry.innerHTML = `
                        <div class="text-info">> Finished: ${cmdLabel} [${new Date().toLocaleTimeString()}]</div>
                        <pre class="${resultClass} fs-3 mb-2" style="white-space: pre-wrap;">${data.output}</pre>
                    `;
                    terminalConsole.scrollTop = terminalConsole.scrollHeight;
                })
                .catch(err => {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;

                    logEntry.innerHTML = `
                        <div class="text-danger">> Error running ${cmdLabel}: ${err.message}</div>
                    `;
                    terminalConsole.scrollTop = terminalConsole.scrollHeight;
                });
            });
        });
    });
</script>
@endpush
@endsection

