<!DOCTYPE html>
<html lang="en" @class(['preview' => $preview])>
<head>
<meta charset="utf-8">
{{-- Rendered offline by headless Chrome and shown in a sandboxed iframe: nothing may load. --}}
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'; img-src data:">
<style>
@page { size: {{ $width }}px {{ $height }}px; margin: 0; }
* { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: {{ $theme->background }};
    --fg: {{ $theme->text }};
    --accent: {{ $theme->accent }};
    --on-accent: {{ $theme->onAccent() }};
    --font: {!! $theme->font->stack() !!};
    --w: {{ $width }}px;
    --h: {{ $height }}px;
    --photo-h: {{ $photoHeight }}px;
}
html, body { background: var(--bg); }
html.preview, html.preview body { background: #E8E6DF; }
html.preview body { display: flex; flex-direction: column; align-items: center; gap: 48px; padding: 48px; }
html.preview .slide { box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12); }
.slide {
    width: var(--w);
    height: var(--h);
    position: relative;
    overflow: hidden;
    break-after: page;
    background: var(--bg);
    color: var(--fg);
    font-family: var(--font);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
    -webkit-font-smoothing: antialiased;
}
.slide:last-child { break-after: auto; }
.heading { font-weight: 800; letter-spacing: -0.03em; line-height: 1.04; text-wrap: balance; }
.body { line-height: 1.38; text-wrap: pretty; }
.body > * + * { margin-top: 0.7em; }
.body ul, .body ol { padding-left: 1.1em; }
.body li + li { margin-top: 0.35em; }
.body li::marker { color: var(--fg); font-weight: 700; }
strong { font-weight: 800; }
.avatar {
    width: 64px; height: 64px; border-radius: 50%;
    background: var(--accent); color: var(--on-accent);
    display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 24px; letter-spacing: 0;
    flex-shrink: 0;
}
.avatar.has-photo { background: color-mix(in srgb, var(--fg) 10%, transparent); overflow: hidden; }
.avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
.verified { flex-shrink: 0; display: inline-block; vertical-align: -0.12em; margin-left: 0.25em; width: 0.9em; height: 0.9em; }
.author { display: flex; align-items: center; gap: 18px; font-size: 26px; line-height: 1.2; }
.author .name { font-weight: 700; }
.author .handle { opacity: 0.65; }
.photo { height: var(--photo-h); margin-top: 40px; border-radius: 28px; overflow: hidden; background: color-mix(in srgb, var(--fg) 6%, transparent); flex-shrink: 0; position: relative; }
.photo img { display: block; width: 100%; height: 100%; object-fit: contain; }
@include("carousels.layouts.{$design->layout->value}-style")
</style>
</head>
<body>
@foreach ($slides as $slide)
@include("carousels.layouts.{$design->layout->value}", ['slide' => $slide, 'theme' => $theme])
@endforeach
</body>
</html>
