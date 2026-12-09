<x-layouts.marketing>
    <x-slot:seo>
        <x-seo-meta :title="$seo_title" :description="$description" :canonical="'/features/'.$slug" :schema="[[ '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($item, $index) => [ '@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'item' => $item['url'] ], $breadcrumbs, array_keys($breadcrumbs)) ]]" />
    </x-slot:seo>
    <nav aria-label="مسار التنقل" class="small text-muted mb-4"><a href="{{ url('/') }}">الرئيسية</a> <span aria-hidden="true">/</span> <span>{{ $title }}</span></nav>
    <article class="mx-auto" style="max-width: 920px">
        <header class="mb-4"><p class="small fw-bold text-success">إدارة المسابقات القرآنية</p><h1 class="display-6 fw-bold">{{ $title }}</h1><p class="lead text-muted">{{ $intro }}</p></header>
        <section class="card border-0 shadow-sm mb-4"><div class="card-body p-4 p-lg-5"><h2 class="h4">ما الذي يمكنك إنجازه؟</h2><ul class="mt-3 mb-0">@foreach($capabilities as $capability)<li class="mb-2">{{ $capability }}</li>@endforeach</ul></div></section>
        <section class="mb-5"><h2 class="h4">طريقة العمل</h2><p>ابدأ بإعداد المسابقة، ثم انتقل إلى الخطوات المتاحة بحسب حالة المسابقة وصلاحيات حسابك. تعرض صفحات التشغيل تفاصيل السجلات للمستخدم المخوّل فقط.</p><a class="btn btn-success" href="{{ route('organizer.register') }}">إنشاء حساب منظم</a></section>
        <section aria-labelledby="related-title"><h2 id="related-title" class="h5">قد يهمك أيضًا</h2><ul>@foreach($relatedPages as $related)<li><a href="{{ route('features.show', $related['slug']) }}">{{ $related['title'] }}</a></li>@endforeach</ul><a href="{{ route('knowledge.index') }}">اقرأ الأدلة في مركز المعرفة</a></section>
    </article>
</x-layouts.marketing>
