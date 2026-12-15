@extends('layouts.master')
@section('title', 'Sitewatch incident #'.$incident->id)
@section('content')
@php($time = fn ($value) => \Illuminate\Support\Carbon::parse($value, 'UTC')->timezone(config('sitewatch.display_timezone'))->format('d M Y H:i:s T'))
<a class="btn btn-outline-primary my-3" href="{{ route('admin.sitewatch.index') }}">Back to incidents</a>
<div class="card"><div class="card-body"><h2>Incident #{{ $incident->id }}</h2><p>{{ $incident->kind }} — {{ $incident->severity }} / {{ $incident->status }}</p>
<dl class="row"><dt class="col-md-4">Captured occurrences</dt><dd class="col-md-8">{{ $incident->count }}</dd><dt class="col-md-4">Client network</dt><dd class="col-md-8">{{ $incident->masked_ip ?? 'system' }}</dd><dt class="col-md-4">First / last seen</dt><dd class="col-md-8">{{ $time($incident->first_seen_at) }} / {{ $time($incident->last_seen_at) }}</dd><dt class="col-md-4">Rule version</dt><dd class="col-md-8">{{ $incident->rule_version }}</dd><dt class="col-md-4">Evidence</dt><dd class="col-md-8"><code>{{ $incident->metadata }}</code></dd></dl>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if(Auth::guard('admin')->user()->isSuperAdmin())<form method="post" action="{{ route('admin.sitewatch.status', $incident->id) }}" class="d-flex gap-2">@csrf<select class="form-select" name="status">@foreach(['open', 'acknowledged', 'resolved'] as $status)<option @selected($incident->status === $status)>{{ $status }}</option>@endforeach</select><button class="btn btn-primary">Update status</button></form>@endif
</div></div>
<div class="card"><div class="card-body"><h4>Retained evidence samples</h4>@forelse($events as $event)<p>{{ $time($event->created_at) }} — {{ $event->request_id }} <code>{{ $event->metadata }}</code></p>@empty<p>No retained samples.</p>@endforelse{{ $events->links() }}</div></div>
<div class="card"><div class="card-body"><h4>Related restrictions</h4>@forelse($restrictions as $restriction)<p>#{{ $restriction->id }} — {{ $restriction->scope }} — {{ $restriction->revoked_at ? 'revoked' : 'expires '.$time($restriction->expires_at) }}</p>@empty<p>No restriction has been recorded for this incident.</p>@endforelse</div></div>
@if(Auth::guard('admin')->user()->isSuperAdmin())@include('admin.sitewatch.confirmation')@endif
@endsection
