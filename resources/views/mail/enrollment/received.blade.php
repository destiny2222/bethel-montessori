<x-mail::message>
# Application Received

Dear {{ $enrollment->parent_name }},

Thank you for applying to **{{ $enrollment->branch?->name ?? config('app.name') }}**. We have received the {{ $enrollment->program?->value ?? $enrollment->program }} enrollment application for **{{ $enrollment->first_name }} {{ $enrollment->surname }}**.

<x-mail::panel>
Application number: **{{ $enrollment->application_number }}**<br>
Enrollment fee: **₦{{ number_format((float) $enrollment->enrollment_fee_amount, 2) }}**
@if ($enrollment->expires_at)
<br>Please complete payment before **{{ $enrollment->expires_at->format('j M Y, g:i a') }}**.
@endif
</x-mail::panel>

Keep your application number. You will need it to check your application status and complete payment.

Thanks,<br>
{{ $enrollment->branch?->name ?? config('app.name') }}
</x-mail::message>
