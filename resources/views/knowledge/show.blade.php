<x-layouts.marketing>
    <x-slot:seo>
        @php
            $canonicalArticle = $article->canonical_url ?: '/knowledge/'.$article->slug;
            $articleSchema = [[
                '@context' => 'https://schema.org', '@type' => 'Article',
                'headline' => $article->title,
                'description' => $article->meta_description ?: $article->excerpt,
                'datePublished' => $article->published_at?->toAtomString(),
                'dateModified' => $article->updated_at?->toAtomString(),
                'author' => $publicAuthor ? array_filter([
                    '@type' => 'Person',
                    'name' => $publicAuthor['name'],
                    'url' => $publicAuthor['linkedin_url'],
                ], fn ($value) => $value !== null) : null,
                'image' => $article->cover_image_path ? app(\App\Services\SeoMetadata::class)->canonical(Storage::disk('public')->url($article->cover_image_path)) : null,
                'mainEntityOfPage' => app(\App\Services\SeoMetadata::class)->canonical($canonicalArticle),
            ], [
                '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'مركز المعرفة', 'item' => app(\App\Services\SeoMetadata::class)->canonical('/knowledge')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $article->title, 'item' => app(\App\Services\SeoMetadata::class)->canonical($canonicalArticle)],
                ],
            ]];
            $articleSchema = array_map(fn ($schema) => array_filter($schema, fn ($value) => $value !== null), $articleSchema);
        @endphp
        <x-seo-meta :title="$article->seo_title ?: $article->title" :description="$article->meta_description ?: $article->excerpt" :canonical="$canonicalArticle" type="article" :image="$article->cover_image_path ? app(\App\Services\SeoMetadata::class)->canonical(Storage::disk('public')->url($article->cover_image_path)) : null" :robots="($preview ?? false) ? 'noindex,nofollow' : (($indexable ?? false) ? 'index,follow' : 'noindex,follow')" :schema="($preview ?? false) || ! ($indexable ?? false) ? [] : $articleSchema" />
    </x-slot:seo>

    <article class="knowledge-reading" @unless($preview ?? false) data-analytics-article-view="{{ $article->slug }}" @endunless>
        <nav aria-label="مسار التنقل" class="knowledge-breadcrumb"><a href="{{ route('knowledge.index') }}">مركز المعرفة</a><span aria-hidden="true">/</span><span>{{ $categoryLabel }}</span></nav>

        @if($preview ?? false)<div class="knowledge-preview-banner" role="note">معاينة داخلية — المقال غير منشور.</div>@endif

        <header class="knowledge-article-head">
            <p class="knowledge-article-category">{{ $categoryLabel }}</p>
            <h1>{{ $article->title }}</h1>
            @if($article->excerpt)<p class="knowledge-article-excerpt">{{ $article->excerpt }}</p>@endif
            <div class="knowledge-article-meta">
                @if($publicAuthor)<span class="knowledge-article-author">بقلم @if($publicAuthor['linkedin_url'])<a href="{{ $publicAuthor['linkedin_url'] }}" target="_blank" rel="noopener noreferrer">{{ $publicAuthor['name'] }}</a>@else{{ $publicAuthor['name'] }}@endif</span>@endif
                @if($article->published_at)
                    <span><span class="visually-hidden">{{ config('knowledge.preview_mode') ? 'تاريخ معاينة' : 'تاريخ النشر' }}: </span><time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->locale('ar')->translatedFormat('j F Y') }}</time></span>
                @endif
                @if($article->updated_at && $article->published_at && $article->updated_at->gt($article->published_at))
                    <span><span class="visually-hidden">تاريخ التحديث: </span><time datetime="{{ $article->updated_at->toDateString() }}">حُدّث {{ $article->updated_at->locale('ar')->translatedFormat('j F Y') }}</time></span>
                @endif
            </div>
        </header>

        @if($article->cover_image_path)
            <figure class="knowledge-article-cover"><img src="{{ Storage::disk('public')->url($article->cover_image_path) }}" alt="{{ $article->cover_image_alt }}" fetchpriority="high" decoding="async" width="1200" height="675"></figure>
        @endif

        <div class="knowledge-reading-layout {{ ($showTableOfContents ?? false) ? '' : 'knowledge-reading-layout--no-toc' }}">
            @if($showTableOfContents ?? false)
                <aside class="knowledge-toc" aria-label="فهرس المقال">
                    <details>
                        <summary>في هذا الدليل</summary>
                        <nav aria-label="محتويات المقال">
                            @foreach($tableOfContents ?? [] as $item)
                                <a class="knowledge-toc__level-{{ $item['level'] }}" href="#{{ $item['id'] }}">{{ $item['title'] }}</a>
                            @endforeach
                        </nav>
                    </details>
                </aside>
            @endif

            <div class="knowledge-reading-content">
                <div class="knowledge-article-body">{!! $renderedBody !!}</div>

                @if(($relatedArticles ?? collect())->isNotEmpty())
                    <section class="knowledge-related" aria-labelledby="knowledge-related-title">
                        <div class="knowledge-related__heading"><p class="knowledge-eyebrow">واصل القراءة</p><h2 id="knowledge-related-title">أدلة أخرى قد تفيدك</h2></div>
                        <div class="knowledge-related__grid">
                            @foreach($relatedArticles ?? [] as $relatedArticle)
                                <a href="{{ route('knowledge.show', $relatedArticle->slug) }}">
                                    <span>{{ config('knowledge.categories.'.$relatedArticle->category, '') }}</span>
                                    <strong>{{ $relatedArticle->title }}</strong>
                                    <span class="knowledge-related__read">اقرأ الدليل <span aria-hidden="true">←</span></span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @unless($preview ?? false)
                    <aside class="knowledge-article-cta">
                        <p class="knowledge-eyebrow">سيستم حافظ</p>
                        <h2>حوّل خطوات التنظيم إلى عمل أوضح</h2>
                        <p>جرّب إدارة المسابقات والتسجيل واللجان والنتائج من مساحة واحدة.</p>
                        <a href="{{ route('organizer.register') }}">أنشئ حساب منظم <span aria-hidden="true">←</span></a>
                    </aside>
                @endunless
            </div>
        </div>
    </article>
</x-layouts.marketing>
