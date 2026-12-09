@php
    $formatCertificateText = $certificateTextFormatter ?? static fn (?string $text): string => (string) $text;
    $certificateLogo = $certificateLogoSrc ?? asset('brand/hafez-system-approved-lockup.jpg');
@endphp

<article class="certificate-sheet certificate-sheet--{{ $certificateSurface ?? 'screen' }}{{ $presentation->dense ? ' certificate-sheet--dense' : '' }}{{ $presentation->ultraDense ? ' certificate-sheet--ultra-dense' : '' }}" aria-label="{{ $formatCertificateText('شهادة تقدير') }}">
    <div class="certificate-sheet__pattern" aria-hidden="true"></div>
    <div class="certificate-sheet__corner certificate-sheet__corner--top" aria-hidden="true"></div>
    <div class="certificate-sheet__corner certificate-sheet__corner--bottom" aria-hidden="true"></div>
    <header class="certificate-sheet__brand" style="display:flex; justify-content:space-between; align-items:center; direction:rtl; width:100%;">
        <img class="certificate-sheet__brand-lockup certificate-sheet__brand-logo" src="{{ $certificateLogo }}" alt="سيستم حافظ | Hafez System" style="flex:0 0 auto;">
        <span class="certificate-sheet__brand-ar" style="width:auto; flex:0 0 auto; text-align:left; direction:rtl;">{{ $formatCertificateText('منصة إدارة مسابقات حفظ القرآن الكريم') }}</span>
    </header>

    <section class="certificate-sheet__title-zone">
        <p class="certificate-sheet__eyebrow">{{ $formatCertificateText('شهادة رسمية') }}</p>
        <div class="certificate-sheet__title-rule" aria-hidden="true"><span></span></div>
        <h2>{{ $formatCertificateText($presentation->certificateTitle) }}</h2>
        <div class="certificate-sheet__title-rule" aria-hidden="true"><span></span></div>
    </section>

    <main class="certificate-sheet__body">
        <div class="certificate-sheet__body-content">
            <p class="certificate-sheet__issuer">{{ $formatCertificateText('تتقدم') }} <strong>«{{ $formatCertificateText($presentation->organizationName) }}»</strong> {{ $formatCertificateText('بخالص التقدير والاعتزاز إلى') }}</p>
            <h3 class="certificate-sheet__student">@foreach($presentation->studentLines as $line)@if(!$loop->first)<br>@endif{{ $formatCertificateText($line) }}@endforeach</h3>
            <p class="certificate-sheet__recognition">{{ $formatCertificateText('تقديراً لمشاركةٍ متميزة وجهودٍ مباركة في') }}</p>
            <p class="certificate-sheet__competition">{{ $formatCertificateText($presentation->competitionTitle) }}</p>
            @if($presentation->levelLabel !== '')
                <p class="certificate-sheet__level">{{ $formatCertificateText($presentation->levelLabel) }}</p>
            @endif
            @if($presentation->achievementPercentage !== null)
                <p class="certificate-sheet__achievement">{{ $formatCertificateText('وقد تحققت نسبة') }} <strong dir="ltr">{{ $formatCertificateText($presentation->achievementPercentage.'%') }}</strong>{{ $formatCertificateText('، تقديراً للأداء المتميز في المسابقة.') }}</p>
            @endif
        </div>
    </main>

    <footer class="certificate-sheet__meta">
        <table role="presentation" dir="ltr"><tbody><tr>
            @if($presentation->showQr)
                <td class="certificate-sheet__qr"><img src="{{ $presentation->qrDataUri }}" alt="QR Code"><small>{{ $formatCertificateText('امسح للتحقق من صحة الشهادة') }}</small></td>
            @else
                <td class="certificate-sheet__qr certificate-sheet__qr--empty"></td>
            @endif
            <td class="certificate-sheet__footer-center"><p>{{ $formatCertificateText('مع أطيب الأمنيات بمزيد من التوفيق والتميّز مع كتاب الله.') }}</p><small>{{ $formatCertificateText('تاريخ الإصدار') }}</small><strong>{{ $presentation->issuedAt->format('Y-m-d') }}</strong></td>
            <td class="certificate-sheet__number"><small>{{ $formatCertificateText('رقم الشهادة') }}</small><strong>{{ $formatCertificateText($presentation->certificateNumber) }}</strong></td>
        </tr></tbody></table>
    </footer>
</article>
