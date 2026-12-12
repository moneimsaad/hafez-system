<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo-meta title="معاينة شهادة موثقة | سيستم حافظ" description="معاينة شهادة متحقق منها عبر سيستم حافظ." :canonical="'/certificates/verify/'.$certificate->certificate_number.'/view'" robots="noindex,nofollow" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hafez-public-shell certificate-public-preview">
    <x-public-header class="no-print" />
    <main class="certificate-public-preview__main">
        @include('certificate.partials.certificate-sheet')
        @if (blank($certificate->presentation_snapshot))
            <p class="certificate-export-note no-print" role="note">نسخة عرض من البيانات المتاحة حاليًا، وقد تختلف عن الأصل التاريخي.</p>
        @endif
        <div class="certificate-actions certificate-actions--public no-print">
            <button class="btn btn-outline-success px-4" type="button" data-certificate-export data-certificate-number="{{ $certificate->certificate_number }}" @if (blank($certificate->presentation_snapshot)) data-certificate-display-copy="true" @endif>تحميل PDF</button>
            <span class="small text-muted" data-certificate-export-status aria-live="polite"></span>
            <button class="btn btn-success px-4" type="button" onclick="window.print()">طباعة</button>
        </div>
    </main>
    <x-public-footer class="no-print" />
</body>
</html>
