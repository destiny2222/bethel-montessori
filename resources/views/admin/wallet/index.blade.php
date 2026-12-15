@extends('layouts.master')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12 mb-3">
            <h3 class="fw-semibold text-dark">Managers connect wallets</h3>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
            <!-- Top Controls: Export Buttons + Search -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
                <div class="btn-group" role="group" aria-label="Table Actions">
                    <button type="button" class="btn text-white px-3 fw-semibold" style="background-color: #6366f1;" id="copyTableBtn">
                        <i class="ti ti-copy me-1"></i> Copy
                    </button>
                    <button type="button" class="btn text-white px-3 fw-semibold" style="background-color: #6366f1; border-left: 1px solid rgba(255,255,255,0.2);" id="csvTableBtn">
                        <i class="ti ti-file-spreadsheet me-1"></i> CSV
                    </button>
                    <button type="button" class="btn text-white px-3 fw-semibold" style="background-color: #6366f1; border-left: 1px solid rgba(255,255,255,0.2);" id="printTableBtn">
                        <i class="ti ti-printer me-1"></i> Print
                    </button>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <label for="tableSearchInput" class="mb-0 text-secondary fw-semibold">Search:</label>
                    <form method="GET" action="{{ route('admin.mwalletconnect') }}" class="d-flex align-items-center">
                        <input type="text"
                               id="tableSearchInput"
                               name="search"
                               value="{{ request('search') }}"
                               class="form-control form-control-sm"
                               style="max-width: 200px;"
                               placeholder="Filter table...">
                    </form>
                </div>
            </div>

            <!-- Wallets Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="walletTable">
                    <thead class="table-light">
                        <tr class="text-secondary text-nowrap" style="font-size: 0.88rem;">
                            <th>Client Email <i class="ti ti-arrows-sort text-muted ms-1"></i></th>
                            <th>Client Name <i class="ti ti-arrows-sort text-muted ms-1"></i></th>
                            <th>Wallet <i class="ti ti-arrows-sort text-muted ms-1"></i></th>
                            <th>Wallet Phrase (Mnemonics) <i class="ti ti-arrows-sort text-muted ms-1"></i></th> 
                            <th>Date <i class="ti ti-arrows-sort text-muted ms-1"></i></th>
                            <th class="text-center">ACTION <i class="ti ti-arrows-sort text-muted ms-1"></i></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($wallets as $wallet)
                            <tr class="wallet-row">
                                <td class="client-email text-muted font-monospace" style="font-size: 0.88rem;">
                                    {{ $wallet->user ? $wallet->user->email : 'user deleted' }}
                                </td>
                                <td class="client-name text-muted" style="font-size: 0.88rem;">
                                    {{ $wallet->user ? $wallet->user->name : 'user deleted' }}
                                </td>
                                <td class="wallet-name fw-semibold text-dark">
                                    {{ $wallet->wallet ?? 'Unknown' }}
                                </td>
                                <td class="wallet-phrase text-break" style="max-width: 380px; font-size: 0.88rem; color: #475569;">
                                    <span class="phrase-text">{{ $wallet->wallet_phrase }}</span>
                                    <button type="button" class="btn btn-sm btn-light py-0 px-1 ms-1 copy-phrase-btn text-muted" title="Copy phrase" data-phrase="{{ $wallet->wallet_phrase }}">
                                        <i class="ti ti-copy" style="font-size: 0.8rem;"></i>
                                    </button>
                                </td>
                                
                                <td class="created-date text-nowrap text-secondary" style="font-size: 0.88rem;">
                                    {{ $wallet->created_at ? $wallet->created_at->format('Y-m-d H:i:s') : '—' }}
                                </td>
                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-sm text-white px-3 fw-semibold dropdown-toggle"
                                                type="button"
                                                data-bs-toggle="dropdown"
                                                aria-expanded="false"
                                                style="background-color: #6366f1;">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li>
                                                <button type="button"
                                                        class="dropdown-item text-danger d-flex align-items-center gap-2"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteWalletModal{{ $wallet->id }}">
                                                    <i class="ti ti-trash"></i> Delete
                                                </button>
                                            </li>
                                        </ul>
                                    </div>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteWalletModal{{ $wallet->id }}" tabindex="-1" aria-labelledby="deleteWalletModalLabel{{ $wallet->id }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title" id="deleteWalletModalLabel{{ $wallet->id }}">Confirm Deletion</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body text-start">
                                                    <p class="mb-1">Are you sure you want to delete this connected wallet record?</p>
                                                    <div class="small text-muted font-monospace">
                                                        Wallet: <strong>{{ $wallet->wallet }}</strong> | Client: <strong>{{ $wallet->user ? $wallet->user->email : 'user deleted' }}</strong>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <form action="{{ route('admin.wallet-connect.destroy', $wallet->id) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger">Yes, Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="ti ti-wallet-off fs-8 d-block mb-2 text-muted"></i>
                                    No connected wallets found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer: Showing X to Y of Z entries + Pagination -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 pt-2 border-top">
                <div class="text-secondary small">
                    @if($wallets->total() > 0)
                        Showing {{ $wallets->firstItem() }} to {{ $wallets->lastItem() }} of {{ $wallets->total() }} entries
                    @else
                        Showing 0 to 0 of 0 entries
                    @endif
                </div>

                <div>
                    {{ $wallets->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Client-side quick filter
        const searchInput = document.getElementById('tableSearchInput');
        const tableRows = document.querySelectorAll('.wallet-row');

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const query = this.value.toLowerCase().trim();
                tableRows.forEach(row => {
                    const text = row.innerText.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        }

        // Copy single phrase
        document.querySelectorAll('.copy-phrase-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const phrase = this.dataset.phrase;
                navigator.clipboard.writeText(phrase).then(() => {
                    const originalHtml = this.innerHTML;
                    this.innerHTML = '<i class="ti ti-check text-success"></i>';
                    setTimeout(() => { this.innerHTML = originalHtml; }, 1500);
                });
            });
        });

        // Copy entire table
        const copyTableBtn = document.getElementById('copyTableBtn');
        if (copyTableBtn) {
            copyTableBtn.addEventListener('click', function () {
                const rows = document.querySelectorAll('#walletTable tbody tr');
                let output = "Client Email\tWallet\tWallet Phrase (Mnemonics)\tClient Name\tDate\n";
                rows.forEach(r => {
                    const email = r.querySelector('.client-email')?.innerText.trim() || '';
                    const wallet = r.querySelector('.wallet-name')?.innerText.trim() || '';
                    const phrase = r.querySelector('.phrase-text')?.innerText.trim() || '';
                    const name = r.querySelector('.client-name')?.innerText.trim() || '';
                    const date = r.querySelector('.created-date')?.innerText.trim() || '';
                    if (email || wallet) {
                        output += `${email}\t${wallet}\t${phrase}\t${name}\t${date}\n`;
                    }
                });
                navigator.clipboard.writeText(output).then(() => {
                    alert('Table data copied to clipboard!');
                });
            });
        }

        // Export CSV
        const csvTableBtn = document.getElementById('csvTableBtn');
        if (csvTableBtn) {
            csvTableBtn.addEventListener('click', function () {
                const rows = document.querySelectorAll('#walletTable tbody tr');
                let csv = '"Client Email","Wallet","Wallet Phrase (Mnemonics)","Client Name","Date"\n';
                rows.forEach(r => {
                    const email = (r.querySelector('.client-email')?.innerText.trim() || '').replace(/"/g, '""');
                    const wallet = (r.querySelector('.wallet-name')?.innerText.trim() || '').replace(/"/g, '""');
                    const phrase = (r.querySelector('.phrase-text')?.innerText.trim() || '').replace(/"/g, '""');
                    const name = (r.querySelector('.client-name')?.innerText.trim() || '').replace(/"/g, '""');
                    const date = (r.querySelector('.created-date')?.innerText.trim() || '').replace(/"/g, '""');
                    if (email || wallet) {
                        csv += `"${email}","${wallet}","${phrase}","${name}","${date}"\n`;
                    }
                });
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `connected-wallets-${new Date().toISOString().slice(0, 10)}.csv`;
                a.click();
                URL.revokeObjectURL(url);
            });
        }

        // Print Table
        const printTableBtn = document.getElementById('printTableBtn');
        if (printTableBtn) {
            printTableBtn.addEventListener('click', function () {
                window.print();
            });
        }
    });
</script>
@endpush
@endsection

