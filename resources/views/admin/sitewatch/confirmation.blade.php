@php($confirmed = session('sitewatch_confirmed'))
<div class="card"><div class="card-body"><h4>Confirm response access</h4>
@if($confirmed && $confirmed['admin_id'] === Auth::guard('admin')->id() && $confirmed['at'] > now()->subMinutes(10)->timestamp)
<p class="mb-0">Your response session is confirmed. It expires ten minutes after confirmation.</p>
@else
<p>Confirm your password and the code sent to your administrator email before changing permissions, restrictions or mode.</p>
<form method="post" action="{{ route('admin.sitewatch.challenge') }}" class="d-flex gap-2 mb-3">@csrf<label class="flex-grow-1">Current password<input class="form-control" type="password" name="current_password" required autocomplete="current-password"></label><button class="btn btn-primary align-self-end">Send code</button></form>
<form method="post" action="{{ route('admin.sitewatch.confirm') }}" class="d-flex gap-2">@csrf<label class="flex-grow-1">Email confirmation code<input class="form-control" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"></label><button class="btn btn-primary align-self-end">Confirm</button></form>
@endif
</div></div>
