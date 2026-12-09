<x-app-layout>
    <x-slot name="header"><div class="d-flex flex-wrap align-items-center justify-content-between gap-3"><div><p class="small text-success fw-bold mb-1">إدارة المحتوى</p><h1 class="h3 mb-0">المقالات</h1></div><a class="btn btn-success" href="{{ route('platform-admin.articles.create') }}">إنشاء مقال</a></div></x-slot>
    <div class="container py-4">
        @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        <form class="row g-2 mb-4" method="GET" action="{{ route('platform-admin.articles.index') }}">
            <div class="col-12 col-md-5"><label class="visually-hidden" for="article-search">بحث</label><input id="article-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="ابحث بالعنوان أو الرابط"></div>
            <div class="col-6 col-md-3"><label class="visually-hidden" for="article-status">الحالة</label><select id="article-status" class="form-select" name="status"><option value="">كل الحالات</option><option value="draft" @selected(request('status') === 'draft')>مسودة</option><option value="published" @selected(request('status') === 'published')>منشور</option></select></div>
            <div class="col-6 col-md-3"><label class="visually-hidden" for="article-category">التصنيف</label><select id="article-category" class="form-select" name="category"><option value="">كل التصنيفات</option>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(request('category') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-12 col-md-1"><button class="btn btn-outline-success w-100" type="submit">بحث</button></div>
        </form>
        @if($articles->count())
            <div class="table-responsive platform-articles-table-wrap"><table class="table align-middle platform-articles-table"><thead><tr><th scope="col">العنوان</th><th scope="col">التصنيف</th><th scope="col">الحالة</th><th scope="col">الكاتب</th><th scope="col">آخر تحديث</th><th scope="col">الإجراءات</th></tr></thead><tbody>
                @foreach($articles as $article)
                    <tr>
                        <td data-label="العنوان" class="platform-articles-title"><strong>{{ $article->title }}</strong><div class="small text-muted" dir="ltr">/knowledge/{{ $article->slug }}</div></td>
                        <td data-label="التصنيف" class="platform-articles-category">{{ $categories[$article->category] ?? '' }}</td>
                        <td data-label="الحالة"><span class="badge {{ $article->status === 'published' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $article->status === 'published' ? 'منشور' : 'مسودة' }}</span></td>
                        <td data-label="الكاتب" class="platform-articles-author">
                            @if($article->author)
                                <strong>{{ $article->author->name }}</strong><span class="small text-muted">حساب مستخدم مرتبط</span>
                            @elseif(($publicAuthors[$article->id]['name'] ?? null))
                                <strong>{{ $publicAuthors[$article->id]['name'] }}</strong><span class="small text-muted">اسم عام، دون حساب مستخدم مرتبط</span>
                            @else
                                <span class="text-muted">لم يُحدد</span>
                            @endif
                        </td>
                        <td data-label="آخر تحديث">{{ $article->updated_at?->locale('ar')->translatedFormat('j F Y') }}</td>
                        <td data-label="الإجراءات"><div class="d-flex flex-wrap gap-2 platform-articles-actions"><a class="btn btn-sm btn-outline-success" href="{{ route('platform-admin.articles.edit', $article) }}">تحرير</a><a class="btn btn-sm btn-outline-secondary" href="{{ route('platform-admin.articles.preview', $article) }}" target="_blank" rel="noopener">معاينة</a><form method="POST" action="{{ route('platform-admin.articles.destroy', $article) }}" onsubmit="return confirm('هل تريد حذف هذه المسودة؟')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" @disabled($article->status === 'published' || $article->published_at !== null) title="{{ $article->status === 'published' || $article->published_at !== null ? 'لا يمكن حذف مقال منشور؛ ألغِ نشره أولًا.' : '' }}">{{ $article->status === 'published' || $article->published_at !== null ? 'الحذف غير متاح' : 'حذف المسودة' }}</button></form></div></td>
                    </tr>
                @endforeach
            </tbody></table></div>
            {{ $articles->links() }}
        @else
            <x-ui.empty-state message="لا توجد مقالات مطابقة. يمكنك إنشاء مسودة جديدة." />
        @endif
    </div>
</x-app-layout>
