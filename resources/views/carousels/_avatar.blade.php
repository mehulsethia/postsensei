@if (filled($theme->authorAvatar))
<div class="avatar has-photo"><img src="{{ $theme->authorAvatar }}" alt=""></div>
@else
<div class="avatar">{{ $theme->initials() }}</div>
@endif
