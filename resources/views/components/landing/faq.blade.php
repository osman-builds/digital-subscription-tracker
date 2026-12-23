@php
    $faqs = [
        [
            'q' => 'Can I track my subscriptions without linking a bank account?',
            'a' => 'Yes. SubShield is built with zero bank logins and zero card scraping. You add subscriptions manually, pick from popular services, or upload a billing receipt or PDF invoice to pre-fill details in seconds.',
        ],
        [
            'q' => 'Are my uploaded receipt screenshots or PDF invoices stored?',
            'a' => 'No. Uploaded receipt images and PDF invoices are analyzed transiently to extract the service name, amount, billing cycle, and renewal date, then immediately discarded. Nothing is added to your account until you review and confirm.',
        ],
        [
            'q' => 'Does SubShield support multiple currencies?',
            'a' => 'Yes. You can record each subscription in its original billing currency across 160+ world currencies (such as USD, EUR, GBP, AUD, SGD, and MYR) and automatically see unified monthly and annual totals in your preferred display currency.',
        ],
        [
            'q' => 'Can I install SubShield as a mobile app on iPhone or Android?',
            'a' => 'Yes. SubShield is an installable Progressive Web App (PWA) with a dedicated mobile interface, 5-tab bottom navigation, and dark/light themes that you can add directly to your iOS or Android home screen from Safari or Chrome.',
        ],
        [
            'q' => 'Can I try SubShield for free before creating an account?',
            'a' => 'Yes. Launch the instant 10-minute Demo Sandbox with pre-loaded sample subscriptions, expenditure forecasts, and AI tools—no sign-up or email required. Temporary demo edits clear automatically when you exit.',
        ],
    ];
@endphp

<section id="faq" class="border-t border-surface-700/80 bg-surface-900 py-20">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-10 text-center">
            <span class="inline-flex items-center gap-1.5 rounded-md border border-gold-400/30 bg-gold-400/8 px-3 py-1 text-xs font-bold tracking-wider text-gold-300 uppercase">
                <i class="bi bi-question-circle" aria-hidden="true"></i><span>Common Questions</span>
            </span>
            <h2 class="mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                Frequently Asked Questions
            </h2>
            <p class="mt-2.5 text-sm text-zinc-400">
                Everything you need to know about tracking recurring bills, currencies, receipts, and privacy on SubShield.
            </p>
        </div>

        <div class="space-y-3">
            @foreach($faqs as $item)
                <details class="group rounded-2xl border border-surface-700 bg-surface-850 px-5 py-4 transition open:border-brand-500/50">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-sm font-bold text-white sm:text-base">
                        <span>{{ $item['q'] }}</span>
                        <i class="bi bi-chevron-down shrink-0 text-brand-400 transition-transform duration-200 group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <p class="mt-3 text-sm leading-relaxed text-zinc-300">
                        {{ $item['a'] }}
                    </p>
                </details>
            @endforeach
        </div>
    </div>
</section>
