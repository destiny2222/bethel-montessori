@extends('layouts.master')
@section('title', 'Sitewatch')
@section('content')
@php($time = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value, 'UTC')->timezone(config('sitewatch.display_timezone'))->format('d M Y H:i:s T') : '—')
<div class="d-flex justify-content-between align-items-center my-3">
    <div><h2 class="mb-1">Sitewatch</h2><p class="text-muted mb-0">Security incidents and operational activity</p></div>
    <span class="badge bg-{{ $mode === 'observe' ? 'info' : 'warning' }} fs-14">{{ ucfirst($mode) }} mode</span>
</div>
<div id="sitewatch-live" data-url="{{ request()->fullUrl() }}" data-latest-id="{{ $latestId }}" class="text-muted mb-3" role="status">Monitoring totals refresh every 30 seconds while this page is visible.</div>
@if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if(array_filter($degraded))<div class="alert alert-warning">Monitoring has reported reduced coverage or delivery problems. Review the health tab. Counts may be sampled during heavy traffic.</div>@endif
<div class="row g-3 mb-3">
@foreach(['open' => 'Open incidents', 'high' => 'High severity', 'active' => 'Unexpired restrictions', 'backlog' => 'Pending or failed deliveries'] as $key => $label)
<div class="col-md-3"><div class="card h-100"><div class="card-body"><p class="text-muted">{{ $label }}</p><h3 data-sitewatch-count="{{ $key }}">{{ number_format($summary[$key]) }}</h3></div></div></div>
@endforeach
</div>
<nav class="nav nav-pills gap-2 mb-3" aria-label="Sitewatch sections">
@foreach(['overview' => 'Incidents', 'activity' => 'Activity', 'restrictions' => 'Restrictions', 'deliveries' => 'Email reports', 'health' => 'Health & access'] as $key => $label)
<a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('admin.sitewatch.index', ['tab' => $key]) }}">{{ $label }}</a>
@endforeach
</nav>
@if(in_array($tab, ['overview', 'activity']))
<form method="get" class="d-flex gap-2 mb-3 flex-wrap"><input type="hidden" name="tab" value="{{ $tab }}">
<label>Event <select name="kind" class="form-select"><option value="">All events</option>@foreach(array_keys(\App\Services\Sitewatch\Sitewatch::KINDS) as $kind)<option value="{{ $kind }}" @selected(request('kind') === $kind)>{{ $kind }}</option>@endforeach</select></label>
@if($tab === 'overview')
<label>Severity <select name="severity" class="form-select"><option value="">All severities</option>@foreach(['medium', 'high', 'critical'] as $value)<option @selected(request('severity') === $value)>{{ $value }}</option>@endforeach</select></label>
<label>Status <select name="status" class="form-select"><option value="">All statuses</option>@foreach(['open', 'acknowledged', 'resolved'] as $value)<option @selected(request('status') === $value)>{{ $value }}</option>@endforeach</select></label>
@endif
<button class="btn btn-primary align-self-end">Apply filters</button></form>
@endif
@if($tab === 'health')
<div class="card"><div class="card-body"><h4>Monitoring health</h4>
<dl class="row"><dt class="col-sm-4">Scheduler heartbeat</dt><dd class="col-sm-8">{{ $time($settings->heartbeat_at) }} @if(!$settings->heartbeat_at || \Illuminate\Support\Carbon::parse($settings->heartbeat_at)->lt(now()->subMinutes(3))) — needs attention @endif</dd>
<dt class="col-sm-4">Email reporting</dt><dd class="col-sm-8">{{ config('sitewatch.alerts_enabled') ? 'Enabled' : 'Disabled in environment configuration' }}</dd>
<dt class="col-sm-4">Environment observation override</dt><dd class="col-sm-8">{{ config('sitewatch.observe_only') ? 'Active' : 'Cleared' }}</dd>
<dt class="col-sm-4">Client identity verified</dt><dd class="col-sm-8">{{ config('sitewatch.client_identity_verified') ? 'Yes' : 'Pending hosting verification' }}</dd>
<dt class="col-sm-4">Automatic login rule</dt><dd class="col-sm-8">{{ config('sitewatch.automatic_login_rule') ? 'Enabled' : 'Disabled' }}</dd>
@foreach($degraded as $component => $value)<dt class="col-sm-4">{{ ucfirst($component) }} degradation</dt><dd class="col-sm-8">{{ $value ?: 'No recent failure recorded' }}</dd>@endforeach
</dl><p class="text-muted">An external uptime monitor is required to detect application, database or hosting outages. “Accepted” email status means the mail transport accepted the message; it does not confirm inbox delivery.</p>
<p>Monitoring: {{ config('sitewatch.enabled') ? 'enabled' : 'disabled' }}. Mail transport: {{ config('mail.default') }}. Event retention: {{ config('sitewatch.retention_days.events') }} days. Incident and action retention: {{ config('sitewatch.retention_days.incidents') }} / {{ config('sitewatch.retention_days.actions') }} days.</p>
</div></div>
@endif
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr>
@if($tab === 'overview')<th>Incident</th><th>Severity / status</th><th>Client network</th><th>Count</th><th>Last seen</th>
@elseif($tab === 'activity')<th>Event</th><th>Actor</th><th>Client network</th><th>Evidence</th><th>Time</th>
@elseif($tab === 'restrictions')<th>Client network</th><th>Scope / source</th><th>Reason</th><th>Expiry / status</th><th>Action</th>
@elseif($tab === 'deliveries')<th>Report</th><th>Recipient</th><th>Status</th><th>Attempts</th><th>Accepted / next attempt</th>
@else<th>Action</th><th>Administrator</th><th>Target</th><th>Evidence</th><th>Time</th>@endif
</tr></thead><tbody>
@forelse($rows as $row)<tr>
@if($tab === 'overview')
<td><a href="{{ route('admin.sitewatch.show', $row->id) }}">#{{ $row->id }} {{ $row->kind }}</a></td><td>{{ $row->severity }} / {{ $row->status }}</td><td>{{ $row->masked_ip ?? 'system' }}</td><td>{{ number_format($row->count) }}</td><td>{{ $time($row->last_seen_at) }}</td>
@elseif($tab === 'activity')
<td>{{ $row->kind }}</td><td>{{ $row->guard ?? 'guest/system' }} {{ $row->actor_id ? '#'.$row->actor_id : '' }}</td><td>{{ $row->masked_ip ?? 'system' }}</td><td><code>{{ $row->metadata }}</code></td><td>{{ $time($row->created_at) }}</td>
@elseif($tab === 'restrictions')
<td>#{{ $row->id }} {{ $row->masked_ip }}</td><td>{{ $row->scope }} / {{ $row->source }}</td><td>{{ $row->reason }}</td><td>{{ $row->revoked_at ? 'Revoked' : $time($row->expires_at) }}@if($mode === 'observe')<br><small>Observation mode: not applied</small>@endif</td>
<td>@if(Auth::guard('admin')->user()->isSuperAdmin() && !$row->revoked_at)<form method="post" action="{{ route('admin.sitewatch.revoke', $row->id) }}">@csrf<button class="btn btn-sm btn-outline-danger">Revoke</button></form>@endif</td>
@elseif($tab === 'deliveries')
<td>#{{ $row->id }} @if($row->incident_id)<a href="{{ route('admin.sitewatch.show', $row->incident_id) }}">Incident #{{ $row->incident_id }}</a>@endif</td><td>{{ $row->recipient }}</td><td>{{ $row->status }} {{ $row->error_code }}</td><td>{{ $row->attempts }} / 3</td><td>{{ $time($row->accepted_at ?? $row->available_at) }}</td>
@else
<td>{{ $row->action }}</td><td>{{ $row->admin_id ? '#'.$row->admin_id : 'CLI/system' }}</td><td>{{ $row->target_id ? '#'.$row->target_id : '—' }}</td><td><code>{{ $row->metadata }}</code></td><td>{{ $time($row->created_at) }}</td>
@endif
</tr>@empty<tr><td colspan="5" class="text-center p-4 text-muted">No records match this view.</td></tr>@endforelse
</tbody></table></div><div class="card-body">{{ $rows->links() }}</div></div>
@if(Auth::guard('admin')->user()->isSuperAdmin())
@include('admin.sitewatch.confirmation')
@if($tab === 'restrictions')
<div class="card"><div class="card-body"><h4>Create a temporary restriction</h4><p>Enter a verified client address from your hosting logs. Review shared networks before restricting access. Scope restrictions to the affected login when possible.</p>
<form method="post" action="{{ route('admin.sitewatch.restrict') }}" class="row g-3">@csrf
<div class="col-md-4"><label for="ip">Client IP address</label><input class="form-control" id="ip" name="ip" required autocomplete="off"></div>
<div class="col-md-3"><label for="scope">Scope</label><select class="form-select" id="scope" name="scope">@foreach(['customer-login', 'admin-login', 'website'] as $scope)<option>{{ $scope }}</option>@endforeach</select></div>
<div class="col-md-2"><label for="minutes">Minutes</label><input class="form-control" id="minutes" name="minutes" type="number" min="1" max="60" value="15" required></div>
<div class="col-md-3 align-self-end"><button class="btn btn-warning">Record restriction</button></div>
</form></div></div>
@elseif($tab === 'health')
<div class="card"><div class="card-body"><h4>Response mode</h4><form method="post" action="{{ route('admin.sitewatch.settings') }}" class="d-flex gap-2">@csrf<select name="mode" class="form-select"><option value="observe" @selected($mode === 'observe')>Observe</option><option value="protect" @selected($mode === 'protect')>Protect</option></select><button class="btn btn-primary">Save mode</button></form></div></div>
<div class="card"><div class="card-body"><h4>Dashboard access</h4><p>Super administrators manage response controls. Granted staff accounts can view monitoring data.</p>
@foreach($admins as $admin)<form method="post" action="{{ route('admin.sitewatch.access', $admin->id) }}" class="d-flex align-items-center gap-2 mb-2">@csrf<span class="flex-grow-1">{{ $admin->name }} (#{{ $admin->id }}) — {{ $admin->role }}</span>@if($admin->role === 'super_admin')<span>Full access</span>@else<input type="hidden" name="allowed" value="{{ $admin->sitewatch_access ? '0' : '1' }}"><button class="btn btn-sm btn-outline-primary">{{ $admin->sitewatch_access ? 'Revoke viewing' : 'Grant viewing' }}</button>@endif</form>@endforeach
</div></div>
@endif
@endif
<p class="text-muted">Times shown in {{ config('sitewatch.display_timezone') }}. Repeated incident evidence is sampled; incident counts reflect captured occurrences. Collection is bounded during heavy traffic.</p>
@endsection
@push('scripts')<script src="{{ asset('js/sitewatch-dashboard.js') }}" defer></script>@endpush
