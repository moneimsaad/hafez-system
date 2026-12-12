@props([
    'platformName' => null,
    'integrations' => null,
])
@php
    $platformName = $platformName ?? app(\App\Services\PlatformSettingsService::class)->get('platform.name', 'Hafez System');
    $integrations = $integrations ?? app(\App\Services\IntegrationSettingsService::class)->allPublic();
@endphp
<footer {{ $attributes->merge(['class' => 'home-footer']) }}>
    <div class="home-footer__backdrop" aria-hidden="true"></div>
    <div class="container home-footer__container">
        <div class="home-footer__top">
            <div class="home-footer__brand">
                <x-home-brand />
                <p class="home-footer__tagline">نظّم مسابقات حفظ القرآن من التسجيل إلى الشهادات في منصة واحدة.</p>
            </div>
            <div class="home-footer__links-group">
                <h4>روابط مهمة</h4>
                <nav class="home-footer__links" aria-label="روابط مهمة"><a href="{{ url('/') }}">الرئيسية</a><a href="{{ request()->is('/') ? '#competitions' : url('/#competitions') }}">المسابقات</a><a href="{{ route('knowledge.index') }}">مركز المعرفة</a><a href="{{ route('registrations.status') }}">متابعة التسجيل</a><a href="{{ route('certificates.verify.form') }}">التحقق من الشهادة</a></nav>
            </div>
            <div class="home-footer__links-group">
                <h4>للجهات المنظمة</h4>
                <nav class="home-footer__links" aria-label="روابط الجهات المنظمة"><a href="{{ route('organizer.register') }}">إنشاء حساب</a><a href="{{ route('login') }}">تسجيل الدخول</a></nav>
            </div>
            <div class="home-footer__social-group">
                <nav class="home-footer__social-links" aria-label="روابط التواصل الاجتماعي"><a href="https://wa.me/201064569256" target="_blank" rel="noopener noreferrer" aria-label="واتساب" class="home-footer__social-btn home-footer__social-btn--whatsapp"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M20.5 3.5A11.8 11.8 0 0 0 12.1 0C5.6 0 .4 5.2.4 11.7c0 2.1.6 4.1 1.6 5.9L.3 24l6.6-1.7a11.7 11.7 0 0 0 5.2 1.2h.1c6.4 0 11.6-5.2 11.6-11.7 0-3.1-1.2-6.1-3.3-8.3ZM12.1 21.5h-.1c-1.7 0-3.4-.5-4.8-1.4l-.3-.2-3.9 1 1-3.8-.2-.3a9.7 9.7 0 0 1-1.5-5.2C2.3 6.3 6.7 2 12.1 2c2.6 0 5 1 6.8 2.8a9.6 9.6 0 0 1 2.8 6.9c0 5.4-4.3 9.8-9.6 9.8Zm5.4-7.3c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-1.6-.8-2.7-1.4-3.8-3.2-.3-.5.3-.5.8-1.7.1-.2 0-.4-.1-.6-.1-.2-.7-1.7-1-2.3-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.2-.9.4-.3.3-1.1 1.1-1.1 2.6s1.1 3 1.2 3.2c.2.2 2.1 3.2 5.1 4.5 1.9.8 2.6.9 3.6.8.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.1-1.4-.1-.2-.3-.3-.6-.4Z" />
                        </svg><span>واتساب</span></a><a href="https://www.linkedin.com/in/moneimbadr/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="home-footer__social-btn home-footer__social-btn--linkedin"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <path d="M5.2 3.5a2.2 2.2 0 1 1-4.4 0 2.2 2.2 0 0 1 4.4 0ZM1.1 8h3.9v12.5H1.1V8Zm6.3 0h3.7v1.7h.1c.5-1 1.8-2 3.7-2 3.9 0 4.6 2.5 4.6 5.8v7h-3.9v-6.2c0-1.5 0-3.4-2.1-3.4s-2.4 1.6-2.4 3.3v6.3H7.4V8Z" />
                        </svg><span>LinkedIn</span></a></nav>
            </div>
        </div>
        <div class="home-footer__bottom">
            <span>© {{ $platformName }} {{ now()->year }}</span>
            <a class="home-footer__back-top" href="#" aria-label="العودة إلى الأعلى">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
            </a>
        </div>
    </div>
</footer>
@if(($integrations['ga_enabled'] ?? false) && preg_match('/^G-[A-Z0-9]{10}$/', (string) ($integrations['ga_id'] ?? '')))
    <div class="home-footer-consent no-print">
        <div class="container py-2 small d-flex flex-wrap align-items-center justify-content-between gap-2">
            <p class="mb-0">الخصوصية: لا تُحمّل الإحصائيات الاختيارية إلا بعد موافقتك. لا نرسل بيانات النماذج أو الأشخاص، ويمكنك سحب الموافقة.</p>
            <button type="button" id="analytics-consent-manage" class="btn btn-sm btn-outline-light">تغيير تفضيلات الإحصائيات</button>
        </div>
    </div>
@endif
@include('components.analytics-consent', ['integrations' => $integrations])
