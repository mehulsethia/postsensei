@foreach ($blocks as $block)
@if ($block['type'] === 'ul')
<ul>@foreach ($block['items'] as $item)<li>{!! $item !!}</li>@endforeach</ul>
@elseif ($block['type'] === 'ol')
<ol>@foreach ($block['items'] as $item)<li>{!! $item !!}</li>@endforeach</ol>
@else
<p>{!! $block['html'] !!}</p>
@endif
@endforeach
