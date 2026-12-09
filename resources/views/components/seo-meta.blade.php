@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'robots' => 'index,follow',
    'image' => null,
    'type' => 'website',
    'schema' => [],
])
@php
    $siteName = config('seo.site_name');
    $pageTitle = filled($title) ? $title : config('seo.default_title');
    $pageDescription = filled($description) ? $description : config('seo.default_description');
    $canonicalUrl = filled($canonical) ? app(\App\Services\SeoMetadata::class)->canonical($canonical) : app(\App\Services\SeoMetadata::class)->canonical();
    $imageUrl = filled($image) ? app(\App\Services\SeoMetadata::class)->canonical($image) : app(\App\Services\SeoMetadata::class)->canonical(config('seo.default_image'));
    $indexingAllowed = app(\App\Services\SeoMetadata::class)->allowsIndexing();
    if (! $indexingAllowed) {
        $robots = str_contains(strtolower($robots), 'nofollow') ? 'noindex,nofollow' : 'noindex,follow';
        $schema = [];
    }
@endphp
<title>{{ $pageTitle }}</title>
<meta name="description" content="{{ $pageDescription }}">
<meta name="robots" content="{{ $robots }}">
<link rel="canonical" href="{{ $canonicalUrl }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $pageTitle }}">
<meta property="og:description" content="{{ $pageDescription }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:image" content="{{ $imageUrl }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageTitle }}">
<meta name="twitter:description" content="{{ $pageDescription }}">
<meta name="twitter:image" content="{{ $imageUrl }}">
@foreach($schema as $item)
    <script type="application/ld+json">{!! json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endforeach
