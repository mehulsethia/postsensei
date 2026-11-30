@foreach ($sections as $anchor => $section)
<h2 id="{{ $anchor }}">{{ $section['label'] }}</h2>
<div class="table">
<table>
    <thead><tr><th>Post type</th><th>Media</th><th>Image size</th><th>Video size</th><th>PDF size</th><th>Video length</th><th>Aspect ratio</th></tr></thead>
    <tbody>
    @foreach ($section['rows'] as $row)
        <tr><td>{{ $row['type'] }}</td><td>{{ $row['media'] }}</td><td>{{ $row['image'] }}</td><td>{{ $row['video'] }}</td><td>{{ $row['document'] }}</td><td>{{ $row['duration'] }}</td><td>{{ $row['ratio'] }}</td></tr>
    @endforeach
    </tbody>
</table>
</div>
@endforeach
