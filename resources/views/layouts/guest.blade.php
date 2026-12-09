<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $pageMetadata = match (request()->route()?->getName()) {
            'login' => ['title' => 'تسجيل الدخول إلى حساب المنظم | سيستم حافظ', 'description' => 'سجّل الدخول إلى حساب الجهة المنظمة لمتابعة مسابقات حفظ القرآن وإدارتها.'],
            'organizer.register' => ['title' => 'إنشاء حساب منظم | سيستم حافظ', 'description' => 'أنشئ حساب الجهة المنظمة لإعداد المسابقات ومتابعة التسجيل واللجان والنتائج.'],
            'password.request' => ['title' => 'استعادة كلمة المرور | سيستم حافظ', 'description' => 'ابدأ استعادة الوصول إلى حسابك باستخدام البريد الإلكتروني المرتبط به.'],
            'password.reset' => ['title' => 'تعيين كلمة مرور جديدة | سيستم حافظ', 'description' => 'أكمل خطوات تعيين كلمة مرور جديدة لحسابك.'],
            'password.confirm' => ['title' => 'تأكيد كلمة المرور | سيستم حافظ', 'description' => 'أكّد كلمة المرور للمتابعة إلى الإجراء المحمي في حسابك.'],
            'verification.notice', 'otp.verify.form' => ['title' => 'التحقق من البريد الإلكتروني | سيستم حافظ', 'description' => 'أكمل التحقق من بريدك الإلكتروني لمتابعة استخدام الحساب.'],
            default => ['title' => config('seo.default_title'), 'description' => config('seo.default_description')],
        };
    @endphp
    <x-seo-meta :title="$pageMetadata['title']" :description="$pageMetadata['description']" robots="noindex,follow" />
    @include('components.site-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php($wideAuthLayout = request()->routeIs('login', 'organizer.register'))
<body class="hafez-auth-shell{{ $wideAuthLayout ? ' hafez-auth-shell--wide' : '' }}">
    @if ($wideAuthLayout)
        <main class="hafez-auth-wide-main">
            <div class="row g-0 hafez-auth-wide-grid">
                <aside class="col-12 col-lg-5 hafez-auth-brand-column" dir="rtl" aria-label="عن منصة حافظ">
                    <div class="hafez-auth-brand-content">
                        <div class="hafez-auth-brand-lockup">
                            <img class="hafez-auth-brand-mark" src="{{ asset('brand/hafez-community-mark-256.png') }}" alt="" width="88" height="88">
                            <h1>سيستم حافظ</h1>
                            <p>منصة إدارة مسابقات حفظ القرآن الكريم</p>
                        </div>
                        <div class="hafez-auth-brand-message">
                            <span>مساحة واحدة، ورحلة أوضح</span>
                            <h2>نظّم الرحلة،<br><span>واحتفِ بالإنجاز.</span></h2>
                            <p>إدارة عربية متكاملة لمسابقات الحفظ، من تسجيل المشاركين حتى إعلان النتائج.</p>
                        </div>
                        <div class="hafez-auth-brand-art" aria-hidden="true"></div>
                    </div>
                </aside>
                <section class="col-12 col-lg-7 hafez-auth-form-column" dir="rtl" aria-label="الدخول إلى المنصة">
                    <div class="hafez-auth-panel">{{ $slot }}</div>
                </section>
            </div>
        </main>
    @else
        <main class="container py-5">
            <div class="row justify-content-center w-100">
                <div class="col-12 col-md-7 col-lg-5">
                    <div class="hafez-auth-brand text-center mb-4">
                        <img class="hafez-auth-brand-mark" src="{{ asset('brand/hafez-community-mark-256.png') }}" alt="" width="64" height="64">
                        <h1>سيستم حافظ</h1>
                        <p>منصة إدارة مسابقات حفظ القرآن الكريم</p>
                    </div>
                    <div class="hafez-auth-panel p-4 p-lg-5">{{ $slot }}</div>
                </div>
            </div>
        </main>
    @endif
    @if (request()->routeIs('organizer.register'))
        @php($integrations = app(\App\Services\IntegrationSettingsService::class)->allPublic())
        @include('components.analytics-consent', ['integrations' => $integrations, 'trackPageView' => false, 'loadForEvents' => true])
    @endif
</body>

</html>
