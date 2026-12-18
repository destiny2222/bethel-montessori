<x-mail::message>
@if ($isAccepted)
# Congratulations!

Dear {{ $enrollment->parent_name }},

We are pleased to inform you that the enrollment application for **{{ $enrollment->first_name }} {{ $enrollment->surname }}** (application {{ $enrollment->application_number }}) has been **accepted**.

@if ($admissionNumber)
<x-mail::panel>
Admission number: **{{ $admissionNumber }}**
</x-mail::panel>
@endif

The school will contact you shortly with next steps.
@else
# Application Update

Dear {{ $enrollment->parent_name }},

After careful review, we are unable to offer admission to **{{ $enrollment->first_name }} {{ $enrollment->surname }}** (application {{ $enrollment->application_number }}) at this time.

@if ($enrollment->rejection_reason)
<x-mail::panel>
{{ $enrollment->rejection_reason }}
</x-mail::panel>
@endif

Please contact the school office if you have any questions.
@endif

Thanks,<br>
{{ $enrollment->branch?->name ?? config('app.name') }}
</x-mail::message>
