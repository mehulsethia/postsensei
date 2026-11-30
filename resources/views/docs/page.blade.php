<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · PostSensei docs</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<style>
:root { --bg: #FAF9F6; --ink: #161616; --muted: #5A5850; --line: #E4E2D9; --lime: #D4F53C; --olive: #5B6E00; --card: #FFFFFF; }
* { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--ink); font: 16px/1.65 "Helvetica Neue", Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; }
a { color: var(--olive); text-underline-offset: 3px; }
.shell { display: grid; grid-template-columns: 270px minmax(0, 1fr); min-height: 100vh; }
nav { border-right: 1px solid var(--line); padding: 28px 22px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
.brand { display: flex; align-items: center; gap: 10px; font-weight: 700; letter-spacing: -0.03em; font-size: 18px; color: var(--ink); text-decoration: none; margin-bottom: 28px; }
.brand svg { width: 26px; height: 26px; }
nav h4 { margin: 22px 0 6px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
nav a.link { display: block; padding: 5px 10px; border-radius: 999px; color: var(--ink); text-decoration: none; font-size: 15px; }
nav a.link:hover { background: #EFEDE6; }
nav a.link.active { background: var(--lime); font-weight: 600; }
main { padding: 48px 56px 96px; max-width: 900px; }
main h1 { font-size: 40px; letter-spacing: -0.03em; line-height: 1.1; margin: 0 0 18px; }
main h2 { font-size: 24px; letter-spacing: -0.02em; margin: 40px 0 10px; padding-top: 8px; border-top: 1px solid var(--line); }
main h3 { font-size: 18px; margin: 28px 0 8px; }
code { background: #EFEDE6; padding: 2px 6px; border-radius: 6px; font: 14px Menlo, monospace; }
pre { background: var(--ink); color: #F5F5F0; padding: 16px 18px; border-radius: 12px; overflow-x: auto; }
pre code { background: none; color: inherit; padding: 0; }
blockquote { margin: 18px 0; padding: 12px 18px; background: #EFF8CB; border-radius: 12px; }
blockquote p { margin: 0; }
.table { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 14px; margin: 12px 0 24px; background: var(--card); border-radius: 12px; overflow: hidden; }
th, td { text-align: left; padding: 9px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
th { background: #F3F2EF; font-weight: 600; }
.foot { margin-top: 64px; color: var(--muted); font-size: 14px; }
@media (max-width: 800px) { .shell { grid-template-columns: 1fr; } nav { position: static; height: auto; border-right: 0; border-bottom: 1px solid var(--line); } main { padding: 28px 20px 64px; } }
</style>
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
