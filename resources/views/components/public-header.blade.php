<header {{ $attributes->merge(['class' => 'home-header']) }}>
    <div class="container home-header__inner">
        <div class="home-header__brand-row">
            <x-home-brand />
            <button class="home-header__menu-toggle d-xxl-none" type="button" data-bs-toggle="collapse" data-bs-target="#homeHeaderNav" aria-controls="homeHeaderNav" aria-expanded="false" aria-label="فتح قائمة التنقل">
                <span class="home-header__hamburger" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
                <span class="home-header__menu-label">القائمة</span>
            </button>
        </div>
        <div class="home-header__collapse collapse d-xxl-flex" id="homeHeaderNav">
            <nav class="home-header__nav" aria-label="التنقل الرئيسي">
                <a href="{{ request()->is('/') ? '#competitions' : url('/#competitions') }}">تصفح المسابقات</a>
                <a href="{{ route('features.show', 'competition-management') }}" @if(request()->routeIs('features.*')) class="is-active" @endif>إدارة المسابقات</a>
                <a href="{{ route('knowledge.index') }}" @if(request()->routeIs('knowledge.*')) class="is-active" @endif>مركز المعرفة</a>
                <a href="{{ route('registrations.status') }}" @if(request()->routeIs('registrations.status*')) class="is-active" @endif>متابعة التسجيل</a>
                <a href="{{ route('certificates.verify.form') }}" @if(request()->routeIs('certificates.verify*')) class="is-active" @endif>التحقق من شهادة</a>
            </nav>
            <div class="home-header__actions"><a class="btn btn-outline-success" href="{{ route('login') }}">دخول المنظمين</a><a class="btn btn-success" href="{{ route('organizer.register') }}" data-analytics-cta="{{ request()->is('/') ? 'home_header_signup' : 'marketing_signup' }}">إنشاء حساب جديد</a></div>
        </div>
    </div>
    <div class="home-header__progress" aria-hidden="true"></div>
</header>
