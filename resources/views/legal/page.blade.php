<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · PostSensei</title>
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
@include('docs.styles')
</head>
<body>
<div class="shell">
    <nav data-testid="legal-nav">
        <a class="brand" href="{{ route('app.home') }}">
            <img src="{{ asset('images/logo-mark.png') }}" alt="" aria-hidden="true">
            PostSensei
        </a>
        <h4>Legal</h4>
        @foreach ($navigation as $link)
            <a @class(['link', 'active' => $link['active']]) href="{{ $link['url'] }}">{{ $link['label'] }}</a>
        @endforeach
        <h4>PostSensei</h4>
        <a class="link" href="{{ route('app.home') }}">Home →</a>
    </nav>
    <main data-testid="legal-page">
        @if ($html === null)
            <h1>Legal</h1>
            <p>The terms and policies that apply to PostSensei.</p>
            <ul>
                @foreach ($navigation as $link)
                    <li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        @else
            {!! $html !!}
        @endif
        <p class="foot">Questions about these documents? Write to the address at the end of each page.</p>
    </main>
</div>
</body>
</html>
