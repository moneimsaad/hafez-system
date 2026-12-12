<x-layouts.marketing>
    <x-slot:seo>
        <x-seo-meta :title="$seo_title" :description="$description" :canonical="'/features/'.$slug" :schema="[[ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($item, $index) => [ '@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url'] ], $breadcrumbs, array_keys($breadcrumbs)) ]]" />
    </x-slot:seo>
    <div class="hafez-feature-page mx-auto">
        <nav aria-label="مسار التنقل" class="hafez-feature-breadcrumb"><a href="{{ url('/') }}">الرئيسية</a> <span aria-hidden="true">/</span> <span>{{ $title }}</span></nav>
        <article class="hafez-feature-article">
            <header class="hafez-feature-hero">
                <span class="home-eyebrow home-eyebrow--hero"><span class="home-eyebrow__dot" aria-hidden="true"></span>إدارة المسابقات القرآنية</span>
                <h1>{{ $title }}</h1>
                <p class="hafez-feature-hero__lead">{{ $intro }}</p>
            </header>

            <section class="hafez-feature-card">
                <h2>ما الذي يمكنك إنجازه؟</h2>
                <ul class="hafez-feature-list">
                    @foreach($capabilities as $capability)
                        <li>
                            <span class="hafez-feature-list__check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12" /></svg>
                            </span>
                            <span>{{ $capability }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="hafez-feature-workflow">
                <h2>طريقة العمل</h2>
                <p>ابدأ بإعداد المسابقة، ثم انتقل إلى الخطوات المتاحة بحسب حالة المسابقة وصلاحيات حسابك. تعرض صفحات التشغيل تفاصيل السجلات للمستخدم المخوّل فقط.</p>
                <a class="btn btn-success btn-lg home-btn-primary" href="{{ route('organizer.register') }}">إنشاء حساب منظم</a>
            </section>

            <section class="hafez-feature-related" aria-labelledby="related-title">
                <div class="hafez-feature-related__head">
                    <h2 id="related-title">قد يهمك أيضًا</h2>
                    <a class="hafez-feature-related__knowledge" href="{{ route('knowledge.index') }}">اقرأ الأدلة في مركز المعرفة <span aria-hidden="true">←</span></a>
                </div>
                <div class="hafez-feature-related__grid">
                    @foreach($relatedPages as $related)
                        <a class="hafez-feature-related__link" href="{{ route('features.show', $related['slug']) }}">
                            <span>{{ $related['title'] }}</span>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        </a>
                    @endforeach
                </div>
            </section>
        </article>
    </div>
</x-layouts.marketing>
