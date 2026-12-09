<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleSlugRedirect;
use App\Services\ArticleAuthorPresenter;
use App\Services\ArticleMarkdownRenderer;
use App\Services\SeoMetadata;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KnowledgeController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::query()->published()->with('author')->latest('published_at');
        $category = $request->query('category');
        $search = trim((string) $request->query('q', ''));

        if (isset(config('knowledge.categories')[$category])) {
            $query->where('category', $category);
        } else {
            $category = null;
        }

        if ($search !== '') {
            $query->where(function ($scope) use ($search) {
                $scope->where('title', 'like', '%'.$search.'%')
                    ->orWhere('excerpt', 'like', '%'.$search.'%');
            });
        }

        $articles = $query->paginate(12)->withQueryString();
        $isFiltered = $search !== '' || $category !== null || $request->query('category') !== null;
        $hasPublishedContent = Article::query()->published()->get(['body'])->contains(
            fn (Article $article): bool => $article->isSubstantiveForIndexing(),
        );
        $publishedArticleCount = Article::query()->published()->count();

        $canonical = '/knowledge'.($request->query('page') && ctype_digit((string) $request->query('page')) && (int) $request->query('page') > 1 ? '?page='.(int) $request->query('page') : '');

        return response()->view('knowledge.index', [
            'articles' => $articles,
            'categories' => config('knowledge.categories'),
            'selectedCategory' => $category,
            'search' => $search,
            'indexable' => app(SeoMetadata::class)->allowsIndexing() && ! $isFiltered && $hasPublishedContent,
            'hasPublishedArticles' => $publishedArticleCount > 0,
            'publishedArticleCount' => $publishedArticleCount,
            'canonical' => $canonical,
        ])->header('X-Robots-Tag', app(SeoMetadata::class)->allowsIndexing() && ! $isFiltered && $hasPublishedContent ? 'index, follow' : 'noindex, follow');
    }

    public function show(string $slug, ArticleMarkdownRenderer $renderer, ArticleAuthorPresenter $authorPresenter)
    {
        $article = Article::query()->with('author')->where('slug', $slug)->first();

        if (! $article) {
            $redirect = ArticleSlugRedirect::query()->with('article')->where('old_slug', $slug)->first();
            if ($redirect?->article?->status === 'published' && $redirect->article->published_at?->isPast()) {
                return redirect()->route('knowledge.show', $redirect->article->slug, Response::HTTP_MOVED_PERMANENTLY);
            }
            if ($redirect?->article?->published_at?->isPast()) {
                abort(Response::HTTP_GONE);
            }

            abort(404);
        }

        if ($article->status !== 'published' || ! $article->published_at || $article->published_at->isFuture()) {
            if ($article->published_at?->isPast()) {
                abort(Response::HTTP_GONE);
            }
            abort(404);
        }

        $indexable = app(SeoMetadata::class)->allowsIndexing() && $article->isSubstantiveForIndexing();
        $renderedBody = $renderer->render($article->body);
        [$renderedBody, $tableOfContents] = $this->addHeadingAnchors($renderedBody);
        preg_match_all('/[\p{L}\p{N}]+/u', strip_tags($renderedBody), $words);
        $articleWordCount = count($words[0]);
        $majorHeadingCount = collect($tableOfContents)->where('level', 2)->count();
        $relatedArticles = Article::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return response()->view('knowledge.show', [
            'article' => $article,
            'publicAuthor' => $authorPresenter->forArticle($article),
            'renderedBody' => $renderedBody,
            'tableOfContents' => $tableOfContents,
            'showTableOfContents' => $majorHeadingCount >= 6 || ($articleWordCount >= 700 && $majorHeadingCount >= 4),
            'relatedArticles' => $relatedArticles,
            'categoryLabel' => config('knowledge.categories.'.$article->category, ''),
            'indexable' => $indexable,
        ])->header('X-Robots-Tag', $indexable ? 'index, follow' : 'noindex, follow');
    }

    private function addHeadingAnchors(string $html): array
    {
        $tableOfContents = [];
        $section = 0;
        $renderedBody = preg_replace_callback('/<h([23])>(.*?)<\/h\1>/us', function (array $matches) use (&$tableOfContents, &$section): string {
            $section++;
            $id = 'knowledge-section-'.$section;
            $title = html_entity_decode(strip_tags($matches[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $title = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);
            $tableOfContents[] = ['id' => $id, 'level' => (int) $matches[1], 'title' => $title];

            return '<h'.$matches[1].' id="'.$id.'">'.$matches[2].'</h'.$matches[1].'>';
        }, $html) ?? $html;

        return [$renderedBody, $tableOfContents];
    }
}
