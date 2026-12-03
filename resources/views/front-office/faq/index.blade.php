@extends('front-office.layouts.app')

@php
    $siteName = $config->site_name ?: config('app.name');
    $plainFaq = \App\Support\SiteFaq::plain($groups);
@endphp

@section('title', 'FAQ ' . $siteName . ' : commande, livraison et paiement en Tunisie')
@section('description', 'FAQ ' . $siteName . ' : commander sans compte, frais et délais de livraison en Tunisie, paiement à la livraison et contact.')

@section('meta')
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Même contenu que la page visible : généré depuis les mêmes données. --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($plainFaq)->map(fn ($item) => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

@endsection

@section('content')
    @php
        $faqNav = '<nav class="mt-6 flex flex-wrap gap-2" aria-label="Rubriques de la FAQ">';
        foreach ($groups as $group) {
            $faqNav .= '<a href="#' . e($group['id']) . '" class="rounded-lg border border-black/10 bg-white px-4 py-2 text-[13px] font-medium text-ink transition-colors hover:border-gold hover:text-gold-dark">' . e($group['title']) . '</a>';
        }
        $faqNav .= '</nav>';
    @endphp
    @include('front-office.partials.page-header', [
        'title' => 'Questions fréquentes',
        'intro' => 'Commande sans compte, livraison partout en Tunisie et paiement à la livraison : tout ce qu\'il faut savoir pour commander chez ' . $siteName . '.',
        'crumbs' => [['name' => 'FAQ', 'url' => route('faq')]],
        'extra' => $faqNav,
    ])

    <main class="container mx-auto max-w-4xl px-5 py-10 sm:px-6 md:py-14">
        @foreach ($groups as $group)
                    <a href="#{{ $group['id'] }}"
                       class="rounded-full border border-gray-300 bg-white px-4 py-1.5 text-sm text-gray-700 hover:border-gold hover:text-ink">
                        {{ $group['title'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        @foreach ($groups as $group)
            <section id="{{ $group['id'] }}" class="mb-10 scroll-mt-28"
                     aria-labelledby="{{ $group['id'] }}-title">
                <h2 id="{{ $group['id'] }}-title" class="mb-2 text-xl font-semibold text-ink md:text-2xl">
                    {{ $group['title'] }}
                </h2>

                <div class="divide-y divide-black/10 border-y border-black/10">
                    @foreach ($group['items'] as $item)
                        {{-- details/summary : lisible sans JavaScript, par les moteurs comme par les IA. --}}
                        <details class="group py-4">
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-4 font-medium text-gray-900">
                                <h3 class="text-base font-medium">{{ $item['q'] }}</h3>
                                <span class="mt-0.5 text-gray-400 transition-transform group-open:rotate-180" aria-hidden="true">▾</span>
                            </summary>
                            {{-- HTML construit par App\Support\SiteFaq, valeurs échappées. --}}
                            <div class="product-description mt-3 text-gray-700">{!! $item['a'] !!}</div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endforeach

        @include('front-office.partials.explore-links', ['heading' => 'Continuer votre visite'])
    </main>
@endsection
