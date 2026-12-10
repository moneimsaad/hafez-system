<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Models\User;
use App\Services\ArticleAuthorPresenter;
use App\Services\ArticleMarkdownRenderer;
use App\Services\IndexNowSubmissionService;
use App\Services\SeoMetadata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PlatformArticleController extends Controller
{
    public function index(Request $request, ArticleAuthorPresenter $authorPresenter): View
    {
        $query = Article::query()->with(['author', 'creator'])->latest('updated_at');
        $query->when($request->filled('q'), fn ($builder) => $builder->where(function ($scope) use ($request) {
            $search = trim((string) $request->query('q'));
            $scope->where('title', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%');
        }));
        $query->when($request->filled('status') && in_array($request->query('status'), ['draft', 'published'], true), fn ($builder) => $builder->where('status', $request->query('status')));
        $query->when($request->filled('category') && isset(config('knowledge.categories')[$request->query('category')]), fn ($builder) => $builder->where('category', $request->query('category')));

        $articles = $query->paginate(15)->withQueryString();
        $publicAuthors = $articles->getCollection()
            ->mapWithKeys(fn (Article $article): array => [$article->id => $authorPresenter->forArticle($article)])
            ->all();

        return view('platform-admin.articles.index', [
            'articles' => $articles,
            'categories' => config('knowledge.categories'),
            'publicAuthors' => $publicAuthors,
        ]);
    }

    public function create(): View
    {
        return view('platform-admin.articles.form', $this->formData(new Article(['status' => 'draft', 'category' => 'competition-organization'])));
    }

    public function store(Request $request, IndexNowSubmissionService $indexNow): RedirectResponse
    {
        $data = $this->validated($request);
        $this->ensurePublishable($data, $request->hasFile('cover_image'));
        $data['created_by'] = $request->user()->id;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $data['cover_image_path'] = $request->file('cover_image')?->storePublicly('knowledge-covers', 'public');

        $article = Article::query()->create($data);

        if ($indexNow->isPublic($article)) {
            $indexNow->submitArticleUrls([$indexNow->articleUrl($article)]);
        }

        return redirect()->route('platform-admin.articles.edit', $article)->with('status', 'تم حفظ المقال كمسودة/منشور بنجاح.');
    }

    public function edit(Article $article): View
    {
        return view('platform-admin.articles.form', $this->formData($article));
    }

    public function update(Request $request, Article $article, IndexNowSubmissionService $indexNow): RedirectResponse
    {
        $data = $this->validated($request, $article);
        $hasNewCoverImage = $request->hasFile('cover_image');
        if (! $hasNewCoverImage && blank($data['cover_image_alt'] ?? null) && filled($article->cover_image_alt)) {
            $data['cover_image_alt'] = $article->cover_image_alt;
        }
        $this->ensurePublishable($data, $hasNewCoverImage, $article->cover_image_path);
        $wasPublic = $indexNow->isPublic($article);
        $oldUrl = $wasPublic ? $indexNow->articleUrl($article) : null;
        $publicFields = ['title', 'excerpt', 'body', 'cover_image_path', 'cover_image_alt', 'category', 'author_id', 'seo_title', 'meta_description', 'canonical_url'];
        $oldPublicContent = $article->only($publicFields);
        $oldSlug = $article->slug;
        $oldImage = $article->cover_image_path;
        $data['cover_image_path'] = $request->file('cover_image')?->storePublicly('knowledge-covers', 'public') ?? $oldImage;
        $data['published_at'] = $data['status'] === 'published' ? ($article->published_at ?? now()) : $article->published_at;

        DB::transaction(function () use ($article, $data, $oldSlug): void {
            $article->update($data);
            if ($oldSlug !== $article->slug) {
                ArticleSlugRedirect::query()->firstOrCreate(
                    ['old_slug' => $oldSlug],
                    ['article_id' => $article->id, 'created_at' => now()],
                );
            }
        });

        if ($request->hasFile('cover_image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        $isPublic = $indexNow->isPublic($article);
        $newUrl = $isPublic ? $indexNow->articleUrl($article) : null;
        $publicContentChanged = $oldPublicContent !== $article->only($publicFields);
        $urlsToSubmit = array_values(array_filter([
            $oldUrl !== $newUrl ? $oldUrl : null,
            $newUrl && (! $wasPublic || $oldUrl !== $newUrl || $publicContentChanged) ? $newUrl : null,
        ]));
        $indexNow->submitArticleUrls($urlsToSubmit);

        return redirect()->route('platform-admin.articles.edit', $article)->with('status', 'تم تحديث المقال.');
    }

    public function preview(Article $article, ArticleMarkdownRenderer $renderer, ArticleAuthorPresenter $authorPresenter): Response|View
    {
        $article->load('author');

        $response = response()->view('knowledge.show', [
            'article' => $article,
            'publicAuthor' => $authorPresenter->forArticle($article),
            'renderedBody' => $renderer->render($article->body),
            'categoryLabel' => config('knowledge.categories.'.$article->category, ''),
            'preview' => true,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public function destroy(Article $article): RedirectResponse
    {
        if ($article->status === 'published' || $article->published_at !== null) {
            throw ValidationException::withMessages(['article' => 'لا يمكن حذف مقال سبق نشره؛ ألغِ نشره ليبقى رابطه القديم محفوظًا كصفحة غير متاحة.']);
        }

        $path = $article->cover_image_path;
        $article->delete();
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('platform-admin.articles.index')->with('status', 'تم حذف المسودة.');
    }

    private function validated(Request $request, ?Article $article = null): array
    {
        $slugRules = ['required', 'string', 'max:200', 'regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/u', Rule::unique('articles', 'slug')->ignore($article?->id), Rule::unique('article_slug_redirects', 'old_slug')];

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => $slugRules,
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:100000'],
            'category' => ['required', Rule::in(array_keys(config('knowledge.categories')))],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image_alt' => ['nullable', 'string', 'max:180'],
        ], [
            'slug.regex' => 'استخدم أحرفًا أو أرقامًا مع شرطة واحدة بين الكلمات في الرابط المختصر.',
            'cover_image.image' => 'يجب اختيار ملف صورة صالح.',
        ]);

        if (filled($data['canonical_url'] ?? null) && ! app(SeoMetadata::class)->isCanonicalHost($data['canonical_url'])) {
            throw ValidationException::withMessages(['canonical_url' => 'يجب أن يبقى الرابط الأساسي ضمن النطاق الرسمي للمنصة.']);
        }

        return $data;
    }

    private function ensurePublishable(array $data, bool $hasNewImage = false, ?string $existingImage = null): void
    {
        if (($data['status'] ?? '') === 'published'
            && blank($data['author_id'] ?? null)
            && ! $this->hasConfiguredPublicAuthor((string) ($data['slug'] ?? ''))) {
            throw ValidationException::withMessages(['author_id' => 'أضف اسم كاتب معتمد لهذا المقال قبل النشر.']);
        }
        if (($data['status'] ?? '') === 'published' && blank($data['meta_description'] ?? null) && blank($data['excerpt'] ?? null)) {
            throw ValidationException::withMessages(['meta_description' => 'أضف وصفًا مختصرًا قبل نشر المقال.']);
        }
        if (($hasNewImage || filled($data['cover_image_path'] ?? $existingImage)) && blank($data['cover_image_alt'] ?? null)) {
            throw ValidationException::withMessages(['cover_image_alt' => 'أضف نصًا بديلًا للصورة قبل الحفظ.']);
        }
    }

    private function formData(Article $article): array
    {
        return [
            'article' => $article,
            'categories' => config('knowledge.categories'),
            'authors' => User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email']),
        ];
    }

    private function hasConfiguredPublicAuthor(string $slug): bool
    {
        return trim((string) config('knowledge.public_author.name')) !== ''
            && in_array($slug, config('knowledge.public_author.article_slugs', []), true);
    }
}
