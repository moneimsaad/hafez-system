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
    <x-public-header />
    <main class="container py-4 py-lg-5 hafez-public-main-shell">
        <x-public-backdrop />
        @if(request()->routeIs('knowledge.*') && config('knowledge.preview_mode'))
            <aside class="knowledge-preview-banner" role="note">نسخة معاينة معزولة: حالة النشر والتواريخ محاكاة هنا فقط، والمقالات الأصلية ما زالت مسودات.</aside>
        @endif
        {{ $slot }}
    </main>
    <x-public-footer />
</body>
</html>
