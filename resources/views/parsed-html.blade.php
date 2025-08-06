<!DOCTYPE html>
<html>
<head>
    <title>Parsed Article</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; padding: 40px; }
        h1 { font-size: 28px; }
        h3 { font-size: 20px; margin-top: 30px; }
        .meta { font-size: 14px; color: gray; margin-bottom: 20px; }
        .byline { font-style: italic; margin-top: 40px; }
    </style>
</head>
<body>

<h1>{{ $data['main_heading'] }}</h1>
<div class="meta">
    <strong>Meta Title:</strong> {{ $data['meta_title'] }}<br>
    <strong>Meta Slug:</strong> {{ $data['meta_slug'] }}<br>
    <strong>Meta Description:</strong> {{ $data['meta_description'] }}
</div>

{!! nl2br(e($data['main_content'])) !!}

@foreach($data['sub_sections'] as $section)
    <h3>{{ $section['sub_heading'] }}</h3>
    <p>{!! nl2br(e($section['sub_content'])) !!}</p>
@endforeach

@if (!empty($data['by_line']))
    <div class="byline">{{ $data['by_line'] }}</div>
@endif

@if (!empty($data['call_to_action']))
    <div class="byline"><strong>Call to Action:</strong> {{ $data['call_to_action'] }}</div>
@endif

</body>
</html>
