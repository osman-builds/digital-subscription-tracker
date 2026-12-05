@props([
    'subscription',
    'size'   => 40,
    'rounded' => 'rounded-xl',
])

@php
    $name    = $subscription->name ?? '?';
    $logoUrl = $subscription->logo_url ?? null;
    $domain  = null;

    if (!empty($subscription->website_url)) {
        $host   = parse_url($subscription->website_url, PHP_URL_HOST) ?? '';
        $domain = preg_replace('/^www\./', '', $host);
    }

    $faviconUrl = $domain
        ? "https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://{$domain}&size=64"
        : null;
    $duckDuckGoUrl = $domain
        ? "https://icons.duckduckgo.com/ip3/{$domain}.ico"
        : null;
    $fallbackSrc = ($duckDuckGoUrl && $logoUrl !== $duckDuckGoUrl) ? $duckDuckGoUrl : '';

    $color = $subscription->category->color ?? '#6366f1';
    $initial = strtoupper(mb_substr($name, 0, 1));
    $radiusClass = match ($rounded) {
        'rounded-2' => 'rounded-lg',
        'rounded-3' => 'rounded-xl',
        'rounded-circle' => 'rounded-full',
        default => $rounded,
    };
@endphp

<div class="{{ $radiusClass }} inline-flex shrink-0 items-center justify-center overflow-hidden"
     style="width:{{ $size }}px;height:{{ $size }}px;background:{{ $color }}22;">
    @if($logoUrl)
        <img src="{{ $logoUrl }}"
             @if($fallbackSrc) data-fallback-src="{{ $fallbackSrc }}" @endif
             alt="{{ $name }} logo"
             width="{{ $size }}"
             height="{{ $size }}"
             loading="lazy"
             decoding="async"
             class="brand-fallback-img {{ $radiusClass }} object-contain"
             style="width:{{ $size }}px;height:{{ $size }}px;">
        <span class="hidden h-full w-full items-center justify-center font-bold"
              style="color:{{ $color }};font-size:{{ round($size * 0.45) }}px;">{{ $initial }}</span>
    @elseif($faviconUrl)
        <img src="{{ $faviconUrl }}"
             data-fallback-src="{{ $duckDuckGoUrl }}"
             alt="{{ $name }} logo"
             width="{{ round($size * 0.7) }}"
             height="{{ round($size * 0.7) }}"
             loading="lazy"
             decoding="async"
             class="brand-fallback-img object-contain">
        <span class="hidden h-full w-full items-center justify-center font-bold"
              style="color:{{ $color }};font-size:{{ round($size * 0.45) }}px;">{{ $initial }}</span>
    @else
        <span class="font-bold" style="color:{{ $color }};font-size:{{ round($size * 0.45) }}px;">{{ $initial }}</span>
    @endif
</div>
