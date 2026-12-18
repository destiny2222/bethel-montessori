<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $idCard->card_number }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 6.5pt; color: #111827; }
        .card { padding: 3mm 4mm; }
        .student-id-card h2 { font-size: 8.5pt; margin: 0 0 2mm; padding-bottom: 1mm; border-bottom: 1px solid #1d4ed8; color: #1d4ed8; text-transform: uppercase; }
        .student-id-card p { margin: 0.6mm 0; }
    </style>
</head>
<body>
    <div class="card">
        {!! $idCard->rendered_html !!}
    </div>
</body>
</html>
