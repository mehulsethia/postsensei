<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · PostSensei docs</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@include('docs.styles')
</head>
<body>
<div class="shell">
    <nav data-testid="docs-nav">
        <a class="brand" href="{{ route('docs.show') }}">
            <svg viewBox="0 0 410 410" aria-hidden="true"><circle cx="205" cy="205" r="205" fill="#D4F53C"/><rect x="122" y="92" width="58" height="226" rx="29" fill="#161616"/><circle cx="218" cy="168" r="62" fill="none" stroke="#161616" stroke-width="56"/></svg>
            PostSensei
        </a>
        @foreach ($navigation as $group => $links)
            <h4>{{ $group }}</h4>
            @foreach ($links as $link)
                <a @class(['link', 'active' => $link['active']]) href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endforeach
        @endforeach
        <h4>App</h4>
        <a class="link" href="{{ config('app.url') }}">Open PostSensei →</a>
    </nav>
    <main data-testid="docs-page">
        {!! $html !!}
        <p class="foot">PostSensei documentation. Something unclear or out of date? Note it in the app's Brand Brain or tell the team.</p>
    </main>
</div>
</body>
</html>
