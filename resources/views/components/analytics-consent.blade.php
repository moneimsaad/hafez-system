@php
    $analyticsSettings = $integrations ?? app(\App\Services\IntegrationSettingsService::class)->allPublic();
    $analyticsEnabled = ($analyticsSettings['ga_enabled'] ?? false) && preg_match('/^G-[A-Z0-9]{10}$/', (string) ($analyticsSettings['ga_id'] ?? ''));
    $trackPageView = $trackPageView ?? true;
    $loadForEvents = $loadForEvents ?? false;
    $showBanner = $showBanner ?? true;
    $signupCompleted = $signupCompleted ?? false;
    $shouldLoad = $trackPageView || $loadForEvents || $signupCompleted;
@endphp
@if($analyticsEnabled)
    @if($showBanner)
        <aside id="analytics-consent" class="alert alert-light border shadow-sm position-fixed bottom-0 start-0 m-3 p-3" style="z-index:1050;max-width:380px" hidden aria-label="موافقة إحصائيات الزيارة"><p class="mb-2">يمكن استخدام إحصائيات اختيارية للصفحات العامة ومركز المعرفة بعد موافقتك. لا تُرسل بيانات النماذج أو بيانات الأشخاص.</p><button type="button" class="btn btn-sm btn-success" data-consent="accepted">قبول الإحصائيات الاختيارية</button> <button type="button" class="btn btn-sm btn-outline-secondary" data-consent="denied">استخدام الملفات الضرورية فقط</button></aside>
    @endif
    <script>
    (() => {
        const id = @json($analyticsSettings['ga_id']);
        const key = 'hafez.analytics-consent';
        const banner = document.getElementById('analytics-consent');
        let loaded = false;
        const trackPageView = @json($trackPageView);
        const signupCompleted = @json($signupCompleted);
        const shouldLoad = @json($shouldLoad);
        const safeLocation = () => location.origin + location.pathname;
        const deny = () => {
            document.querySelectorAll('script[src*="googletagmanager.com/gtag/js"],script[src*="google-analytics.com"]').forEach((script) => script.remove());
            loaded = false;
            window.dataLayer = [];
            window.gtag = () => {};
            document.cookie.split(';').map((part) => part.trim().split('=')[0]).filter((name) => name === '_ga' || name.startsWith('_ga_')).forEach((name) => { document.cookie = name + '=; Max-Age=0; path=/; SameSite=Lax'; });
        };
        const track = (name, parameters = {}) => { if (localStorage.getItem(key) === 'accepted' && loaded && window.gtag) window.gtag('event', name, parameters); };
        const load = () => {
            if (loaded || localStorage.getItem(key) !== 'accepted') return;
            loaded = true;
            window.dataLayer = window.dataLayer || [];
            function gtag() { window.dataLayer.push(arguments); }
            window.gtag = gtag;
            gtag('consent', 'default', {analytics_storage: 'granted', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'});
            gtag('js', new Date());
            gtag('config', id, {send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false});
            const script = document.createElement('script');
            script.async = true;
            script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
            document.head.appendChild(script);
            if (trackPageView) gtag('event', 'page_view', {page_location: safeLocation(), page_title: document.title});
            const article = document.querySelector('[data-analytics-article-view]');
            if (article) track('article_view', {content_slug: article.dataset.analyticsArticleView});
            if (signupCompleted) track('sign_up', {method: 'email_otp'});
        };
        const savedChoice = localStorage.getItem(key);
        if (banner && !savedChoice) banner.hidden = false;
        if (savedChoice === 'accepted' && shouldLoad) load();
        banner?.querySelectorAll('[data-consent]').forEach((button) => button.addEventListener('click', () => {
            localStorage.setItem(key, button.dataset.consent);
            banner.hidden = true;
            if (button.dataset.consent === 'accepted') load(); else deny();
        }));
        document.addEventListener('click', (event) => {
            if (event.target.closest('#analytics-consent-manage') && banner) { banner.hidden = false; banner.querySelector('[data-consent="accepted"]').focus(); }
            const cta = event.target.closest('[data-analytics-cta]');
            if (cta) track('cta_click', {cta_name: cta.dataset.analyticsCta});
        });
        document.addEventListener('submit', (event) => {
            if (event.target.closest('[data-analytics-signup-form]')) track('signup_start', {form_name: 'organizer_registration'});
            const contact = event.target.closest('[data-analytics-contact-form]');
            if (contact) track('contact_submit', {form_name: contact.dataset.analyticsContactForm || 'contact'});
        });
        window.revokeAnalyticsConsent = () => { localStorage.setItem(key, 'denied'); deny(); if (banner) banner.hidden = true; };
    })();
    </script>
@endif
