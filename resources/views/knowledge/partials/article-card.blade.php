@php($featured = $featured ?? false)
<article class="{{ $featured ? 'knowledge-featured' : 'knowledge-card' }}">
    <div class="{{ $featured ? 'knowledge-featured__cover' : 'knowledge-card__cover' }}" @if(! $article->cover_image_path) aria-hidden="true" @endif>
        @if($article->cover_image_path)
            <img src="{{ Storage::disk('public')->url($article->cover_image_path) }}" alt="{{ $article->cover_image_alt }}" loading="{{ $featured ? 'eager' : 'lazy' }}" @if($featured) fetchpriority="high" @endif decoding="async" width="1200" height="675">
        @else
            <span class="knowledge-cover-art" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="knowledge-card__cover-label">دليل معرفي</span>
        @endif
    </div>
    <div class="{{ $featured ? 'knowledge-featured__body' : 'knowledge-card__body' }}">
        @if($featured)<p class="knowledge-featured__eyebrow">أحدث دليل</p>@endif
        <div class="knowledge-card__meta">
            <span>{{ $categories[$article->category] ?? '' }}</span>
            @if($article->published_at)
                <time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->locale('ar')->translatedFormat('j F Y') }}</time>
            @endif
        </div>
        <h{{ $featured ? '2' : '3' }}><a href="{{ route('knowledge.show', $article->slug) }}">{{ $article->title }}</a></h{{ $featured ? '2' : '3' }}>
        @if($article->excerpt)<p>{{ $article->excerpt }}</p>@endif
        <a class="knowledge-card__read" href="{{ route('knowledge.show', $article->slug) }}">اقرأ الدليل <span aria-hidden="true">←</span></a>
    </div>
</article>
