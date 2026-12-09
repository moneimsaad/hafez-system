<x-app-layout>
    <x-slot name="header"><div class="d-flex flex-wrap align-items-center justify-content-between gap-3"><div><p class="small text-success fw-bold mb-1">مركز المعرفة</p><h1 class="h3 mb-0">{{ $article->exists ? 'تحرير المقال' : 'إنشاء مقال' }}</h1></div><a class="btn btn-outline-secondary" href="{{ route('platform-admin.articles.index') }}">العودة إلى المقالات</a></div></x-slot>
    <div class="container py-4">
        @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger" role="alert"><p class="fw-bold mb-1">راجع البيانات التالية:</p><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $article->exists ? route('platform-admin.articles.update', $article) : route('platform-admin.articles.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm">
            @csrf @if($article->exists) @method('PUT') @endif
            <div class="card-body p-4"><div class="row g-4">
                <div class="col-12 col-lg-8">
                    <label class="form-label" for="article-title">عنوان المقال *</label><input id="article-title" class="form-control" name="title" value="{{ old('title', $article->title) }}" maxlength="180" required>
                    <label class="form-label mt-3" for="article-slug">الرابط المختصر *</label><input id="article-slug" class="form-control" name="slug" dir="ltr" value="{{ old('slug', $article->slug) }}" maxlength="200" required><div class="form-text">أحرف أو أرقام مفصولة بشرطات. تغيير رابط منشور ينشئ تحويلًا دائمًا من الرابط السابق.</div>
                    <label class="form-label mt-3" for="article-excerpt">وصف موجز</label><textarea id="article-excerpt" class="form-control" name="excerpt" rows="3" maxlength="1000">{{ old('excerpt', $article->excerpt) }}</textarea>
                    <label class="form-label mt-3" for="article-body">المحتوى *</label><textarea id="article-body" class="form-control font-monospace" name="body" rows="22" maxlength="100000" required dir="auto">{{ old('body', $article->body) }}</textarea>
                    <div class="form-text">يدعم Markdown للعناوين والقوائم والروابط والصور. تُزال وسوم HTML الخام والروابط الخطرة، وتُعرض الصور المحلية المرفوعة فقط.</div>
                </div>
                <aside class="col-12 col-lg-4">
                    <label class="form-label" for="article-category">التصنيف *</label><select id="article-category" class="form-select" name="category" required>@foreach($categories as $key => $label)<option value="{{ $key }}" @selected(old('category', $article->category) === $key)>{{ $label }}</option>@endforeach</select>
                    <label class="form-label mt-3" for="article-author">الكاتب الحقيقي</label><select id="article-author" class="form-select" name="author_id"><option value="">لم يُحدد (المقال مسودة فقط)</option>@foreach($authors as $author)<option value="{{ $author->id }}" @selected((string)old('author_id', $article->author_id) === (string)$author->id)>{{ $author->name }} — {{ $author->email }}</option>@endforeach</select>
                    <label class="form-label mt-3" for="article-status">الحالة *</label><select id="article-status" class="form-select" name="status" required><option value="draft" @selected(old('status', $article->status) === 'draft')>مسودة</option><option value="published" @selected(old('status', $article->status) === 'published')>منشور</option></select>
                    <label class="form-label mt-3" for="article-seo-title">SEO Title</label><input id="article-seo-title" class="form-control" name="seo_title" maxlength="180" value="{{ old('seo_title', $article->seo_title) }}">
                    <label class="form-label mt-3" for="article-meta-description">Meta Description</label><textarea id="article-meta-description" class="form-control" name="meta_description" rows="3" maxlength="320">{{ old('meta_description', $article->meta_description) }}</textarea>
                    <label class="form-label mt-3" for="article-canonical-url">Canonical اختياري</label><input id="article-canonical-url" class="form-control" type="url" name="canonical_url" dir="ltr" value="{{ old('canonical_url', $article->canonical_url) }}"><div class="form-text">يُقبل رابط على النطاق الرسمي فقط.</div>
                    <label class="form-label mt-3" for="article-cover">صورة الغلاف</label><input id="article-cover" class="form-control" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp"><div class="form-text">JPG أو PNG أو WebP، حتى 2MB.</div>
                    <label class="form-label mt-3" for="article-cover-alt">النص البديل</label><input id="article-cover-alt" class="form-control" name="cover_image_alt" maxlength="180" value="{{ old('cover_image_alt', $article->cover_image_alt) }}">
                    @if($article->cover_image_path)<img class="img-fluid rounded mt-3" src="{{ Storage::disk('public')->url($article->cover_image_path) }}" alt="{{ $article->cover_image_alt }}">@endif
                    @if($article->exists)<p class="small text-muted mt-3 mb-0">الكاتب/المنشئ: {{ $article->creator?->name ?? 'غير متاح' }}. @if($article->published_at)تاريخ النشر الأصلي: {{ $article->published_at->locale('ar')->translatedFormat('j F Y') }}.@endif</p>@endif
                </aside>
            </div></div>
            <div class="card-footer bg-white border-0 p-4 d-flex flex-wrap justify-content-between gap-2"><a class="btn btn-outline-secondary" href="{{ route('platform-admin.articles.index') }}">إلغاء</a><div class="d-flex flex-wrap gap-2">@if($article->exists)<a class="btn btn-outline-success" href="{{ route('platform-admin.articles.preview', $article) }}" target="_blank" rel="noopener">معاينة آمنة</a>@endif<button class="btn btn-success" type="submit">حفظ التغييرات</button></div></div>
        </form>
    </div>
</x-app-layout>
