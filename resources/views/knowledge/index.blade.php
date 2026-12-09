<x-layouts.marketing>
    @php
        $hasPublishedArticles = $hasPublishedArticles ?? $articles->total() > 0;
        $hasResults = $articles->count() > 0;
    @endphp

    <x-slot:seo>
        <x-seo-meta
            title="مركز المعرفة | دليل تنظيم مسابقات حفظ القرآن"
            :description="$hasPublishedArticles ? 'أدلة عملية للجهات المنظمة لمسابقات حفظ القرآن: التخطيط والتسجيل والمستويات واللجان والنتائج.' : 'مركز معرفة سيستم حافظ لتنظيم مسابقات حفظ القرآن. نستعد لنشر أدلة عملية بعد مراجعتها.'"
            :canonical="$canonical"
            :robots="$indexable ? 'index,follow' : 'noindex,follow'"
        />
    </x-slot:seo>

    <div class="knowledge-page">
        <section class="knowledge-hero" aria-labelledby="knowledge-title">
            <div class="knowledge-hero__copy">
                <p class="knowledge-eyebrow"><span aria-hidden="true"></span> مركز المعرفة</p>
                <h1 id="knowledge-title">دليلك لتنظيم مسابقات حفظ القرآن الكريم</h1>
                <p class="knowledge-hero__tagline">معرفة عملية، ومسابقات أكثر تنظيمًا.</p>
                <p class="knowledge-hero__lead">إرشادات تساعد فرق التنظيم على اتخاذ قرارات أوضح في كل مرحلة، من وضع الخطة ومراجعة التسجيل إلى التقييم وإعلان النتائج.</p>
                @if($hasPublishedArticles)
                    <a class="knowledge-hero__link" href="#knowledge-discover">استكشف الأدلة <span aria-hidden="true">←</span></a>
                @endif
            </div>
                <div class="knowledge-hero__visual" aria-hidden="true">
                <div class="knowledge-hero__seal"><span class="knowledge-hero__seal-disc"><img src="{{ asset('brand/hafez-community-mark-256.png') }}" alt="" width="124" height="124"></span></div>
                <span class="knowledge-hero__orbit knowledge-hero__orbit--one"></span>
                <span class="knowledge-hero__orbit knowledge-hero__orbit--two"></span>
                <div class="knowledge-hero__note"><span>منهج واضح</span><strong>من الفكرة إلى الإنجاز</strong></div>
                <span class="knowledge-hero__gold-line"></span>
            </div>
        </section>

        @if($hasPublishedArticles)
            <section id="knowledge-discover" class="knowledge-discover" aria-labelledby="knowledge-list-title">
                <div class="knowledge-section-heading">
                    <div>
                        <p class="knowledge-eyebrow">تعلّم وتقدّم</p>
                        <h2 id="knowledge-list-title">أدلة تساعدك في كل مرحلة</h2>
                    </div>
                    <p class="knowledge-count"><strong>{{ $publishedArticleCount ?? $articles->total() }}</strong> {{ ($publishedArticleCount ?? $articles->total()) === 1 ? 'دليل منشور' : 'أدلة منشورة' }}</p>
                </div>

                <form class="knowledge-filters" method="GET" action="{{ route('knowledge.index') }}" role="search" aria-label="البحث والتصفية في الأدلة">
                    <label class="knowledge-search" for="knowledge-query">
                        <span class="knowledge-search__icon" aria-hidden="true"></span>
                        <input id="knowledge-query" type="search" name="q" value="{{ $search }}" placeholder="ما الذي تبحث عنه؟" autocomplete="off">
                    </label>
                    <label class="knowledge-category" for="knowledge-category">
                        <span class="visually-hidden">التصنيف</span>
                        <select id="knowledge-category" name="category">
                            <option value="">كل الموضوعات</option>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected($selectedCategory === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="knowledge-submit" type="submit">بحث في الأدلة</button>
                </form>

                @if($hasResults)
                    @include('knowledge.partials.article-card', ['article' => $articles->first(), 'categories' => $categories, 'featured' => true])
                    @if($articles->count() > 1)
                        <div class="knowledge-grid">
                            @foreach($articles->getCollection()->skip(1) as $article)
                                @include('knowledge.partials.article-card', ['article' => $article, 'categories' => $categories, 'featured' => false])
                            @endforeach
                        </div>
                    @endif
                    @if($articles->hasPages())<nav class="knowledge-pagination" aria-label="صفحات الأدلة">{{ $articles->links() }}</nav>@endif
                @else
                    <div class="knowledge-no-results">
                        <img class="knowledge-no-results__mark" src="{{ asset('brand/hafez-community-mark-256.png') }}" alt="" aria-hidden="true" width="46" height="46">
                        <div><h3>لم نعثر على دليل بهذه الكلمات</h3><p>جرّب عبارة أقصر أو اختر موضوعًا آخر.</p></div>
                        <a href="{{ route('knowledge.index') }}">عرض كل الأدلة</a>
                    </div>
                @endif
            </section>
        @else
            <section class="knowledge-empty" aria-labelledby="knowledge-empty-title">
                <div class="knowledge-empty__symbol" aria-hidden="true"><span></span><span></span><span></span></div>
                <div class="knowledge-empty__copy">
                    <p class="knowledge-eyebrow">نحضّر محتوى يستحق وقتك</p>
                    <h2 id="knowledge-empty-title">الأدلة قيد المراجعة التحريرية</h2>
                    <p>سيظهر هنا محتوى عملي موثوق فور اكتمال مراجعته. وحتى ذلك الحين، يمكنك استكشاف صفحات النظام لمعرفة طريقة إدارة المسابقات.</p>
                    <nav class="knowledge-empty__links" aria-label="صفحات مفيدة">
                        <a href="{{ route('features.show', 'competition-management') }}"><span>إدارة المسابقة</span><span aria-hidden="true">←</span></a>
                        <a href="{{ route('features.show', 'registration') }}"><span>التسجيل والمتسابقون</span><span aria-hidden="true">←</span></a>
                        <a href="{{ route('features.show', 'judging') }}"><span>اللجان والتقييم</span><span aria-hidden="true">←</span></a>
                    </nav>
                </div>
                <div class="knowledge-empty__aside"><span>سيستم حافظ</span><strong>كل مرحلة<br>بخطوة أوضح</strong></div>
            </section>
        @endif
    </div>
</x-layouts.marketing>
