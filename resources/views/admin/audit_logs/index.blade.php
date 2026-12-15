@extends('layouts.master')

@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">System Security & Audit Logs</h4>
            <p class="text-muted mb-0">Immutable activity trail of administrative, financial, and security actions across campuses</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between py-3">
            <h5 class="mb-0 fw-semibold">Immutable Activity Trail</h5>
            <span class="badge bg-primary-subtle text-primary">{{ $logs->total() }} events logged</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Timestamp</th>
                            <th>Action</th>
                            <th>Target Entity</th>
                            <th>Actor</th>
                            <th>IP Address</th>
                            <th class="pe-4">Metadata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="ps-4 small text-muted text-nowrap">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                                <td><span class="badge bg-info-subtle text-info font-monospace">{{ $log->action }}</span></td>
                                <td class="small">
                                    <div class="fw-semibold text-dark">{{ class_basename((string) $log->auditable_type) }}</div>
                                    <small class="text-muted">{{ $log->auditable_id }}</small>
                                </td>
                                <td class="small">
                                    {{ class_basename((string) $log->actor_type) ?: 'System' }}
                                </td>
                                <td><code>{{ $log->ip_address ?? '127.0.0.1' }}</code></td>
                                <td class="small pe-4">
                                    @if(!empty($log->new_values))
                                        <code class="text-wrap">{{ \Illuminate\Support\Str::limit(json_encode($log->new_values), 120) }}</code>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No audit logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-transparent">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
