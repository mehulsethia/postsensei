@if ($theme->hasAuthor())
<div class="author">
    @include('carousels._avatar', ['theme' => $theme])
    <div>
        @if (filled($theme->authorName))<div class="name">{{ $theme->authorName }}@include('carousels._verified', ['theme' => $theme])</div>@endif
        @if (filled($theme->authorHandle))<div class="handle">{{ $theme->authorHandle }}</div>@endif
    </div>
</div>
@endif
