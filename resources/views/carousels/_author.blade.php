@if ($theme->hasAuthor())
<div class="author">
    <div class="avatar">{{ $theme->initials() }}</div>
    <div>
        @if (filled($theme->authorName))<div class="name">{{ $theme->authorName }}</div>@endif
        @if (filled($theme->authorHandle))<div class="handle">{{ $theme->authorHandle }}</div>@endif
    </div>
</div>
@endif
