@php
    $quickBrands = [
        ['Netflix', 'Netflix', 'https://netflix.com', 'Entertainment', 'monthly'],
        ['Spotify', 'Spotify', 'https://spotify.com', 'Music', 'monthly'],
        ['YouTube', 'YouTube Premium', 'https://youtube.com', 'Entertainment', 'monthly'],
        ['GitHub', 'GitHub Copilot', 'https://github.com', 'Software & Dev', 'monthly'],
        ['ChatGPT', 'ChatGPT Plus', 'https://openai.com', 'Productivity', 'monthly'],
        ['Claude', 'Claude Pro', 'https://anthropic.com', 'Productivity', 'monthly'],
        ['Apple', 'Apple iCloud+', 'https://apple.com', 'Cloud Storage', 'monthly'],
        ['Adobe', 'Adobe Creative Cloud', 'https://adobe.com', 'Software & Dev', 'monthly'],
        ['Canva', 'Canva Pro', 'https://canva.com', 'Software & Dev', 'annual'],
        ['Figma', 'Figma Professional', 'https://figma.com', 'Software & Dev', 'monthly'],
        ['Disney+', 'Disney+', 'https://disneyplus.com', 'Entertainment', 'monthly'],
        ['Notion', 'Notion Plus', 'https://notion.so', 'Productivity', 'monthly'],
        ['Calm', 'Calm', 'https://calm.com', 'Health & Fitness', 'annual'],
        ['Strava', 'Strava', 'https://strava.com', 'Health & Fitness', 'annual'],
    ];
@endphp

<div class="mb-5 rounded-2xl border border-dashed border-brand-500/35 bg-brand-50/70 p-4 dark:bg-brand-600/8">
    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-bold text-brand-700 dark:text-brand-300">
            <i class="bi bi-magic mr-1"></i>Quick Brand Auto-Fill
        </span>
        <span class="text-[11px] text-zinc-500 dark:text-zinc-400">Pick a popular service or type below — spelling typos are automatically detected</span>
    </div>

    <div class="flex flex-wrap gap-1.5" id="quickPills">
        @foreach($quickBrands as [$label, $name, $url, $category, $cycle])
            <button type="button"
                    class="quick-brand-btn inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#e2dfd5] bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-700 transition hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700 dark:border-surface-700 dark:bg-surface-800 dark:text-zinc-200 dark:hover:border-brand-400/60 dark:hover:bg-brand-600/15"
                    data-name="{{ $name }}" data-url="{{ $url }}" data-category="{{ $category }}" data-cycle="{{ $cycle }}">
                <img src="https://t2.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url={{ $url }}&size=32" width="14" height="14" loading="lazy" decoding="async" alt="" class="rounded-xs">
                <span>{{ $label }}</span>
            </button>
        @endforeach
    </div>
</div>
