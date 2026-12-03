@props(['name', 'size' => 17, 'stroke' => 1.7])
{{-- One of the design's line icons (resources/themes/aurelle/icons.php), drawn the way its script drew them. --}}
@php static $icons = null; $icons ??= require resource_path('themes/aurelle/icons.php'); @endphp
<svg viewBox="0 0 24 24" style="width:{{ $size }}px;height:{{ $size }}px;fill:none;stroke:currentColor;stroke-width:{{ $stroke }};stroke-linecap:round;stroke-linejoin:round" aria-hidden="true" {{ $attributes }}>{!! $icons[$name] ?? '' !!}</svg>
