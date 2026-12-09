<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{ $seo ?? '' }}
    @include('components.site-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="hafez-public-shell {{ request()->routeIs('knowledge.*') ? 'knowledge-public' : '' }}">
    <header class="border-bottom bg-white public-site-header {{ request()->routeIs('knowledge.*') ? 'knowledge-public-header' : '' }}">
        <nav class="container py-3 d-flex align-items-center justify-content-between flex-wrap gap-3 public-site-nav {{ request()->routeIs('knowledge.*') ? 'knowledge-public-nav' : '' }}" aria-label="التنقل الرئيسي">
            <a href="{{ url('/') }}" class="text-decoration-none"><x-home-brand /></a>
            <div class="d-flex align-items-center flex-wrap gap-3 public-site-nav__links {{ request()->routeIs('knowledge.*') ? 'knowledge-public-nav__links' : '' }}">
                <a href="{{ route('knowledge.index') }}">مركز المعرفة</a>
                <a href="{{ route('certificates.verify.form') }}">التحقق من شهادة</a>
                <a class="btn btn-outline-success btn-sm" href="{{ route('login') }}">دخول المنظمين</a>
                <a class="btn btn-success btn-sm" href="{{ route('organizer.register') }}" data-analytics-cta="marketing_signup">إنشاء حساب</a>
            </div>
        </nav>
    </header>
    <main class="container py-4 py-lg-5">
        @if(request()->routeIs('knowledge.*') && config('knowledge.preview_mode'))
            <aside class="knowledge-preview-banner" role="note">نسخة معاينة معزولة: حالة النشر والتواريخ محاكاة هنا فقط، والمقالات الأصلية ما زالت مسودات.</aside>
        @endif
        {{ $slot }}
    </main>
    @php($integrations = app(\App\Services\IntegrationSettingsService::class)->allPublic())
    <footer class="border-top bg-white py-4 {{ request()->routeIs('knowledge.*') ? 'knowledge-footer' : '' }}"><div class="container d-flex flex-wrap justify-content-between gap-3"><span>سيستم حافظ | Hafez System</span><nav class="d-flex gap-3 flex-wrap" aria-label="روابط التذييل"><a href="{{ url('/') }}">الرئيسية</a><a href="{{ route('knowledge.index') }}">مركز المعرفة</a><a href="{{ route('certificates.verify.form') }}">التحقق من شهادة</a>@if($integrations['ga_enabled'] && preg_match('/^G-[A-Z0-9]{10}$/', (string) $integrations['ga_id']))<button type="button" id="analytics-consent-manage" class="btn btn-link p-0">تفضيلات الإحصائيات</button>@endif</nav></div></footer>
    @include('components.analytics-consent', ['integrations' => $integrations])
</body>
</html>
