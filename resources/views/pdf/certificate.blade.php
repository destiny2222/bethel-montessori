<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $certificate->certificate_number }}</title>
    <style>
        {{-- A4 landscape is 297mm x 210mm; dompdf ignores box-sizing, so the frame height is computed explicitly. --}}
        @page { margin: 14mm; }
        body { margin: 0; font-family: DejaVu Serif, serif; color: #1f2937; }
        .frame { height: 150mm; border: 3px double #8a6d3b; padding: 14mm; text-align: center; }
        .content { padding-top: 16mm; }
        .school { font-size: 14pt; letter-spacing: 2px; text-transform: uppercase; color: #8a6d3b; margin-bottom: 10mm; }
        .certificate h1 { font-size: 30pt; margin: 0 0 8mm; }
        .certificate p { font-size: 14pt; line-height: 1.6; }
        .certificate small { display: block; margin-top: 12mm; color: #6b7280; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="content">
            <div class="school">{{ $certificate->branch?->name }}</div>
            {!! $certificate->rendered_html !!}
        </div>
    </div>
</body>
</html>
