<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Certificate — {{ $student->name_english }}</title>
    <style>
        @page { size: A4 landscape; margin: 0; }
        @font-face {
            font-family: 'CertTitle';
            src: url('{{ str_replace('\\', '/', storage_path('fonts/UnifrakturMaguntia.ttf')) }}') format('truetype');
            font-weight: normal;
        }
        @font-face {
            font-family: 'CertScript';
            src: url('{{ str_replace('\\', '/', storage_path('fonts/GreatVibes.ttf')) }}') format('truetype');
            font-weight: normal;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #0066a6; }
        .page { position: relative; width: 297mm; height: 210mm; overflow: hidden; background: #fbfcff; }
        .artwork { position: absolute; top: 0; left: 0; width: 297mm; height: 210mm; }
        .brand { position: absolute; z-index: 2; top: 17mm; right: 20mm; text-align: right; color: #008bd0; font-size: 26pt; font-weight: bold; }
        .brand .orange { color: #ff9b00; }
        .tagline { display: block; margin-top: 1mm; color: #279dd7; font-size: 6.5pt; font-weight: bold; letter-spacing: 1.2pt; }
        .content { position: absolute; z-index: 2; top: 24mm; left: 45mm; width: 207mm; text-align: center; color: #0066a6; }
        .title { margin: 0; color: #0066a6; font-family: 'CertTitle', 'DejaVu Serif', serif; font-size: 76pt; line-height: 1; font-weight: normal; }
        .subtitle { margin-top: 1mm; font-family: DejaVu Serif, serif; font-size: 30pt; line-height: 1.2; letter-spacing: 1.5pt; }
        .ribbon { display: inline-block; margin-top: 5mm; padding: 4mm 8mm; background: #ff9400; color: #ffffff; font-family: DejaVu Serif, serif; font-size: 15pt; line-height: 1.15; font-weight: bold; }
        .name { margin: 2mm 0 0; color: #0066a6; font-family: 'CertScript', 'DejaVu Serif', serif; font-size: 54pt; line-height: 1.1; }
        /* The reserve is what puts "Issued on" at the reference sheet's height for the usual
           4-5 lines of wording; a long custom certificate_text grows the box and pushes the
           date down instead of overprinting it. */
        .description { margin: 1mm auto 0; max-width: 158mm; min-height: 45mm; color: #0066a6; font-family: DejaVu Serif, serif; font-size: 14pt; font-style: italic; line-height: 1.7; }
        .skills { margin-top: 0; }
        .issued { margin-top: 0; color: #0066a6; font-family: DejaVu Serif, serif; font-size: 14pt; font-style: italic; }
        .issued-line { display: inline-block; width: 53mm; margin-left: 2mm; padding: 0 1mm 1.5mm; border-bottom: 1px solid #0066a6; }
        .signature { position: absolute; z-index: 2; top: 182mm; width: 53mm; text-align: center; color: #0066a6; font-family: DejaVu Serif, serif; font-size: 11pt; font-style: italic; }
        .signature.left { left: 35.6mm; }
        .signature.right { left: 182.5mm; }
        .signature-line { border-top: 1px solid #0066a6; }
        .role { margin-top: 2mm; }
        .person { margin-top: 2.5mm; }
    </style>
</head>
<body>
    <div class="page">
        <img class="artwork" src="{{ str_replace('\\', '/', public_path('assets/certificate-bg.jpg')) }}" alt="">

        <div class="brand"><span class="orange">i-tech</span>media<span class="tagline">We Own The Future Of Digital</span></div>

        <div class="content">
            <h1 class="title">Certificate</h1>
            <div class="subtitle">OF COMPLETION</div>
            <div class="ribbon">THIS IS TO CERTIFY THAT</div>
            <div class="name">{{ $student->name_english }}</div>
            <div class="description">
                @php
                    $courseModel = $course?->course;
                    $centerName = $course?->center_name ?: \App\Models\Setting::get('center_name', 'I-Tech Media Center');
                    $certText = $courseModel?->certificate_text;
                @endphp
                @if($certText)
                    {!! nl2br(e(strtr($certText, ['{course}' => $courseModel->name ?? '', '{center}' => $centerName]))) !!}
                @else
                    has successfully completed the {{ $courseModel?->name ?? 'course of study' }} at<br>
                    {{ $centerName }}.
                    @if($courseModel?->description)
                        <div class="skills">The student has demonstrated practical skills in {{ \Illuminate\Support\Str::limit(strip_tags($courseModel->description), 180) }}.</div>
                    @endif
                @endif
            </div>
            <div class="issued">Issued on:<span class="issued-line">{{ $course?->graduation_date?->format('F j, Y') ?? now()->format('F j, Y') }}</span></div>
        </div>

        <div class="signature left">
            <div class="signature-line"></div>
            <div class="role">Course Instructor</div>
            <div class="person">{{ $course?->instructor_name ?: \App\Models\Setting::get('course_instructor_name', '') }}</div>
        </div>
        <div class="signature right">
            <div class="signature-line"></div>
            <div class="role">{{ \App\Models\Setting::get('center_name', 'I-Tech Media Center') }} Manager</div>
            <div class="person">{{ \App\Models\Setting::get('center_manager_name', '') }}</div>
        </div>
    </div>
</body>
</html>
