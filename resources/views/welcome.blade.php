@php
$platformName = app(\App\Services\PlatformSettingsService::class)->get('platform.name', 'Hafez System');
$googleSearchConsoleCode = app(\App\Services\PlatformSettingsService::class)->get('google.search_console_verification', '');
$integrations = app(\App\Services\IntegrationSettingsService::class)->allPublic();
@endphp
<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo-meta
        title="سيستم حافظ | إدارة مسابقات حفظ القرآن الكريم"
        description="سيستم حافظ منصة عربية تساعد الجمعيات ومراكز التحفيظ ومنظمي المسابقات على إدارة التسجيل واللجان والتقييم والنتائج والشهادات."
        canonical="/"
        :schema="[[ '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'سيستم حافظ | Hafez System', 'url' => config('seo.base_url'), 'logo' => app(\App\Services\SeoMetadata::class)->canonical(config('seo.default_image')) ], [ '@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'سيستم حافظ | Hafez System', 'alternateName' => 'Hafez System', 'url' => config('seo.base_url') ]]"
    />
    @include('components.seo-verification-tags', ['googleSearchConsoleCode' => $googleSearchConsoleCode, 'bingVerificationToken' => $integrations['bing_token']])
    @include('components.site-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="home-page">
    <x-public-header />

    <main>
        <section class="home-hero">
            <div class="home-hero__backdrop" aria-hidden="true">
                <div class="home-hero__glow home-hero__glow--emerald"></div>
                <div class="home-hero__glow home-hero__glow--gold"></div>
                <svg class="home-hero__geometry" viewBox="0 0 800 800" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <g stroke="currentColor" stroke-width="0.9">
                        <circle cx="400" cy="400" r="360" stroke-dasharray="4 8" opacity="0.45" />
                        <circle cx="400" cy="400" r="290" opacity="0.3" />
                        <circle cx="400" cy="400" r="215" stroke-dasharray="2 6" opacity="0.4" />
                        <rect x="195" y="195" width="410" height="410" rx="8" opacity="0.32" />
                        <rect x="195" y="195" width="410" height="410" rx="8" transform="rotate(45 400 400)" opacity="0.32" />
                        <rect x="245" y="245" width="310" height="310" rx="6" transform="rotate(22.5 400 400)" opacity="0.24" />
                        <rect x="245" y="245" width="310" height="310" rx="6" transform="rotate(67.5 400 400)" opacity="0.24" />
                        <polygon points="400,72 472,228 628,172 572,328 728,400 572,472 628,628 472,572 400,728 328,572 172,628 228,472 72,400 228,328 172,172 328,228" opacity="0.28" />
                    </g>
                </svg>
            </div>
            <div class="container home-hero__grid">
                <div class="home-hero__content">
                    <span class="home-eyebrow home-eyebrow--hero"><span class="home-eyebrow__dot" aria-hidden="true"></span>منصة متكاملة لإدارة مسابقات القرآن الكريم</span>
                    <h1>نظّم مسابقتك القرآنية من التسجيل <br class="home-heading-break">حتى الشهادات في مسار واضح</h1>
                    <p class="home-hero__description">أنشئ المسابقة وشارك رابط التسجيل، ثم أسند المقبولين إلى اللجان، وسجّل الدرجات وفق المعايير، وراجع النتائج قبل إصدار شهادات المستحقين برمز QR.</p>
                    <div class="home-actions">
                        <a class="btn btn-success btn-lg home-btn-primary" href="{{ route('organizer.register') }}" data-analytics-cta="home_hero_signup">أنشئ حساب منظم</a>
                        <a class="btn btn-outline-secondary btn-lg home-btn-secondary" href="#competitions">تصفح المسابقات المتاحة</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="home-section home-section--sand">
            <div class="container">
                <div class="home-section-heading home-reveal"><span class="home-eyebrow">الفئات المستفيدة</span>
                    <h2>من يحتاج هذه المنصة؟</h2>
                    <p>لمن يريد ترتيب التسجيل واللجان والتقييم والنتائج ضمن مسار عمل واحد.</p>
                </div>
                <div class="home-audience-grid">
                    @foreach([
                    ['المساجد', 'أدر مسابقات الحفظ والتكريم، واستقبل طلبات المشاركين وتابع النتائج من لوحة المنظم.', '
                    <path d="M3 21h18M5 21V9l7-6 7 6v12M9 21v-6a3 3 0 0 1 6 0v6" />'],
                    ['جمعيات ومراكز تحفيظ القرآن', 'حدّد مستويات الحفظ وشروط المشاركة، واستقبل الطلبات عبر رابط التسجيل الخاص بالمسابقة.', '
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5z" />'],
                    ['المدارس والمؤسسات التعليمية', 'نظّم الأنشطة القرآنية، وتابع تقييم الطلاب واعتماد النتائج وشهادات المستحقين.', '
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
                    <path d="M6 12v5c3 3 9 3 12 0v-5" />'],
                    ['منظمو المسابقات المستقلون', 'أنشئ مسابقتك وشارك رابط التسجيل عبر قنواتك، وتابع اللجان والنتائج من لوحة المنظم.', '
                    <circle cx="12" cy="12" r="10" />
                    <polygon points="12 6 12 12 16 14" />'],
                    ] as $index => [$title, $description, $icon])
                    <article class="home-audience-card home-reveal" style="--reveal-delay: {{ $index * 70 }}ms">
                        <div class="home-audience-card__icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg></div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="home-section home-section--white home-comparison-section">
            <div class="container">
                <div class="home-section-heading home-reveal">
                    <span class="home-eyebrow">من قوائم متفرقة إلى متابعة أوضح للمسابقة</span>
                    <h2>من قوائم متفرقة إلى متابعة أوضح للمسابقة</h2>
                    <p>جمع الطلبات والتقييمات والنتائج في سجل المسابقة يساعد فريق التنظيم على مراجعة مراحلها في مكان واحد.</p>
                </div>

                <div class="home-comparison-transform home-reveal" aria-hidden="true">
                    <span>قبل</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="m13 6 6 6-6 6"></path>
                    </svg>
                    <strong>{{ $platformName }}</strong>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14"></path>
                        <path d="m13 6 6 6-6 6"></path>
                    </svg>
                    <span>بعد</span>
                </div>

                <div class="home-comparison-grid">
                    <!-- Right Card: Before -->
                    <div class="home-comparison-card home-comparison-card--before home-reveal" style="--reveal-delay: 80ms">
                        <div class="home-comparison-card__header">
                            <span class="home-comparison-badge home-comparison-badge--before"><span aria-hidden="true">×</span> قبل {{ $platformName }}</span>
                            <h3>تعدد القوائم يزيد عبء المتابعة</h3>
                        </div>
                        <ul class="home-comparison-list">
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--cross" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </span>
                            <span><strong>بيانات موزعة</strong><small>قد تتوزع الطلبات بين استمارات وملفات مختلفة</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--cross" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </span>
                            <span><strong>تحديث القوائم يدويًا</strong><small>قد يتطلب تعديل المستوى أو اللجنة مراجعة أكثر من قائمة</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--cross" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </span>
                            <span><strong>جمع الدرجات ومراجعتها</strong><small>تحتاج المجاميع المنقولة بين الملفات إلى تدقيق</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--cross" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="18" y1="6" x2="6" y2="18"></line>
                                        <line x1="6" y1="6" x2="18" y2="18"></line>
                                    </svg>
                                </span>
                            <span><strong>خطوات منفصلة للنتائج</strong><small>تتطلب مراجعة الترتيب وإعداد الشهادات إجراءات متتابعة</small></span>
                            </li>
                        </ul>
                        <div class="home-comparison-card__footer home-comparison-card__footer--before">
                            <span><b>تعدد القوائم</b><span class="home-comparison-example-context">يزيد المراحل التي تحتاج إلى متابعة</span><strong class="home-comparison-example-total">تنظيم</strong><small>ومراجعة مستمرة</small></span>
                        </div>
                    </div>

                    <!-- Left Card: After -->
                    <div class="home-comparison-card home-comparison-card--after home-reveal" style="--reveal-delay: 140ms">
                        <div class="home-comparison-card__header">
                            <span class="home-comparison-badge home-comparison-badge--after"><span aria-hidden="true">✓</span> بعد {{ $platformName }}</span>
                            <h3>سجل منظم لمراحل المسابقة</h3>
                        </div>
                        <ul class="home-comparison-list">
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--check" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span><strong>رابط للتسجيل</strong><small>استقبل الطلبات وتابع حالتها في سجلات المسابقة</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--check" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span><strong>مستويات ولجان منظمة</strong><small>راجع المقبولين وأسندهم إلى لجان الاختبار</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--check" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span><strong>درجات ونتائج قابلة للمراجعة</strong><small>سجّل التقييمات وراجع المجاميع والترتيب</small></span>
                            </li>
                            <li>
                                <span class="home-comparison-icon home-comparison-icon--check" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                </span>
                                <span><strong>شهادات مرتبطة بالنتائج</strong><small>أصدر شهادات المستحقين بعد اعتماد النتائج، وتحقق منها عبر QR</small></span>
                            </li>
                        </ul>
                        <div class="home-comparison-card__footer home-comparison-card__footer--after">
                            <span>تابع الطلبات والتقييم والنتائج من سجل المسابقة</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="home-section home-section--white home-workflow-section">
            <div class="container">
                <div class="home-section-heading home-reveal"><span class="home-eyebrow">رحلة تنظيم المسابقة</span>
                    <h2>خطوات واضحة من الإعداد إلى إعلان النتائج</h2>
                    <p>أنشئ المسابقة، ثم تابع التسجيل وإسناد المقبولين والتقييم ومراجعة النتائج حتى إصدار الشهادات المستحقة.</p>
                </div>
                <div class="home-workflow-stepper home-reveal">
                    <div class="home-stepper-line" aria-hidden="true"></div>
                    <div class="home-stepper-track">
                        @foreach([
                        ['إنشاء المسابقة', 'أدخل بياناتها ومواعيد التسجيل ونطاق الإتاحة'], ['المستويات', 'حدّد نطاق الحفظ والفئات ومعايير التقييم المناسبة'], ['استقبال الطلبات', 'شارك الرابط وراجع طلبات المتسابقين'], ['اللجان', 'أسند المقبولين إلى لجان الاختبار'], ['التقييم', 'أدخل الدرجات وفق المعايير المحددة للمسابقة'], ['النتائج', 'راجع الترتيب واعتمد النتائج وفق إجراءات الجهة'], ['الشهادات', 'أصدر شهادات المستحقين وتحقق منها عبر QR'],
                        ] as $index => [$title, $description])
                        <div class="home-stepper-item" style="--step-delay: {{ $index * 55 }}ms"><span class="home-stepper-badge">{{ $index + 1 }}</span>
                            <div class="home-stepper-content">
                                <h3>{{ $title }}</h3>
                                <p>{{ $description }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section class="home-section home-section--tinted">
            <div class="container">
                <div class="home-section-heading home-reveal"><span class="home-eyebrow">ماذا يمكنك فعله</span>
                    <h2>أدوات عملية للمنظم والمتسابق</h2>
                    <p>تابع الطلبات والإعدادات والنتائج من خلال وظائف النظام المتاحة لكل مسابقة.</p>
                </div>
                <div class="home-features-grid">
                    @foreach([
                    ['أعدّ المسابقة', 'أدخل البيانات والمستويات والشروط، ثم أتح التسجيل وشارك رابطه.', '
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                    <polyline points="14 2 14 8 20 8" />
                    <line x1="16" y1="13" x2="8" y2="13" />'],
                    ['تابع طلبات التسجيل', 'راجع الطلبات وحالاتها من سجلات المسابقة في لوحة المنظم.', '
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <line x1="19" y1="8" x2="19" y2="14" />
                    <line x1="22" y1="11" x2="16" y2="11" />'],
                    ['أسند المقبولين إلى اللجان', 'أنشئ لجان المسابقة وأسند المقبولين إليها بحسب تنظيمك.', '
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                    <circle cx="9" cy="7" r="4" />
                    <rect x="15" y="4" width="7" height="6" rx="1" />'],
                    ['سجّل الدرجات وفق المعايير', 'أدخل تقييمات المحكّمين وراجع درجات المشاركين داخل النظام.', '
                    <path d="M4 19h16" />
                    <path d="M4 15h16" />
                    <path d="M4 11h16" />
                    <path d="M4 7h16" />
                    <path d="M8 3v18" />'],
                    ['راجع النتائج واعتمدها', 'استعرض الدرجات والترتيب، ثم اعتمد النتائج وفق إجراءات المسابقة.', '
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                    <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                    <path d="M4 22h16" />
                    <path d="M18 2H6v7a6 6 0 0 0 12 0V2z" />'],
                    ['تحقق من الشهادات عبر QR', 'أصدر شهادات المستحقين بعد اعتماد النتائج، واستخدم الرمز للوصول إلى سجل التحقق.', '
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    <polyline points="9 12 11 14 15 10" />'],
                    ] as $index => [$title, $description, $icon])
                    <article class="home-feature-card home-reveal" style="--reveal-delay: {{ $index * 60 }}ms">
                        <div class="home-feature-card__icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg></div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $description }}</p>
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="competitions" class="home-competitions home-section--white">
            <div class="container">
                <div class="home-section-heading home-reveal"><span class="home-eyebrow">متاحة للتسجيل الآن</span>
                    <h2>مسابقات القرآن الكريم المتاحة</h2>
                    <p>إذا كنت متسابقًا أو ولي أمر، استعرض المسابقات المفتوحة للتسجيل واختر ما يناسبك.</p>
                </div>
                <div class="home-competition-types home-reveal" aria-label="أنواع المسابقات"><strong>أنواع المسابقات:</strong><span>حفظ القرآن</span><span>التلاوة</span><span>التجويد</span><span>المدارس</span><span>مراكز التحفيظ</span></div>
                @if(($competitions ?? collect())->isNotEmpty())
                <div class="home-competition-grid">
                    @foreach($competitions as $competition)
                    <article class="home-competition-card home-reveal">
                        <div class="home-competition-card__details">
                            <div class="home-card-heading">
                                <h3>{{ $competition->title }}</h3>
                            </div>
                            <p class="home-card-organizer">الجهة المنظمة: {{ $competition->creator?->organization_name ?: $competition->creator?->name }}</p>
                            <p class="home-card-period">فترة التسجيل: <x-ui.localized-time :value="$competition->registration_start_date" :date-only="true" /> — <x-ui.localized-time :value="$competition->registration_end_date" :date-only="true" /></p>
                            <span class="visually-hidden">{{ $competition->publication_scope === 'nationwide' ? 'متاحة لجميع محافظات مصر' : 'متاحة لسكان محافظة '.$competition->target_governorate }}</span>
                        </div>
                        <a class="btn btn-success btn-sm" href="{{ $competition->creator?->username && $competition->competition_number ? route('competitions.public-register-canonical', [$competition->creator->username, $competition->competition_number]) : route('competitions.public-register', $competition) }}">عرض التفاصيل والتسجيل</a>
                    </article>
                    @endforeach
                </div>
                @else
                <div class="home-empty">
                    <div class="home-empty-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="12" y1="8" x2="12" y2="12" />
                            <line x1="12" y1="16" x2="12.01" y2="16" />
                        </svg></div>
                    <h3>لا توجد مسابقات متاحة للتسجيل حالياً</h3>
                    <p>يمكنك العودة لاحقاً عند فتح التسجيل في مسابقات جديدة.</p>
                </div>
                @endif
            </div>
        </section>


        <section class="home-final-cta home-reveal">
            <div class="home-final-cta__pattern" aria-hidden="true"></div>
            <div class="container">
                <div class="home-final-cta__content">
                    <h2>هل تستعد لتنظيم مسابقة قرآنية؟</h2>
                    <p>أنشئ حسابًا للمنظم، وأعدّ مسابقتك وتابع التسجيل واللجان والنتائج في نظام واحد.</p>
                    <div class="home-actions"><a class="btn btn-success btn-lg home-btn-primary" href="{{ route('organizer.register') }}" data-analytics-cta="home_footer_signup">أنشئ حساب منظم</a><a class="btn btn-outline-light btn-lg" href="#competitions">تصفح المسابقات المتاحة</a></div>
                </div>
            </div>
        </section>
    </main>

    <x-public-footer :platform-name="$platformName" :integrations="$integrations" />
</body>

</html>
