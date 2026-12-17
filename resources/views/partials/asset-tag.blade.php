{{--
    An asset tag set as ledger type: muted branch prefix, bold number.
    data-tag keeps the whole tag in one string for copy, search and tests.
    Usage: @include('partials.asset-tag', ['tag' => $asset->asset_tag, 'href' => route('assets.show', $asset), 'size' => 'lg'])
--}}
@php
    $hasPrefix = str_contains((string) $tag, '-');
    $tagPrefix = $hasPrefix ? Str::beforeLast($tag, '-').'-' : '';
    $tagNumber = $hasPrefix ? Str::afterLast($tag, '-') : $tag;
    $tagClass = trim('asset-tag '.($size ?? ''));
@endphp
@if (isset($href))<a href="{{ $href }}" class="{{ $tagClass }}" data-tag="{{ $tag }}"><span class="tag-prefix">{{ $tagPrefix }}</span><span class="tag-number">{{ $tagNumber }}</span></a>@else<span class="{{ $tagClass }}" data-tag="{{ $tag }}"><span class="tag-prefix">{{ $tagPrefix }}</span><span class="tag-number">{{ $tagNumber }}</span></span>@endif
