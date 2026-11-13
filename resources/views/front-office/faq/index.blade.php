@extends('front-office.layouts.app')

@php
    $siteName = $config->site_name ?: config('app.name');
    $plainFaq = \App\Support\SiteFaq::plain($groups);
@endphp

@section('title', 'FAQ ' . $siteName . ' : commande, livraison et paiement en Tunisie')
@section('description', 'Réponses aux questions fréquentes sur ' . $siteName . ' : comment commander, frais et délais de livraison partout en Tunisie, paiement à la livraison, produits et contact.')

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

    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('welcome')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'FAQ', 'item' => route('faq')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endsection

@section('content')
    <div class="bg-gray-100 py-3">
        <div class="max-w-5xl mx-auto px-4">
            <nav class="flex text-sm" aria-label="Fil d'Ariane">
                <ol class="flex flex-wrap items-center gap-x-2">
                    <li><a href="{{ route('welcome') }}" class="text-gray-500 hover:text-yellow-600">Accueil</a></li>
                    <li class="text-gray-400" aria-hidden="true">/</li>
                    <li><span class="text-yellow-600 font-medium" aria-current="page">FAQ</span></li>
                </ol>
            </nav>
        </div>
    </div>

    <main class="max-w-5xl mx-auto px-4 py-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-900 mb-3">Questions fréquentes</h1>
            <p class="text-gray-600 max-w-3xl">
                Tout ce qu'il faut savoir pour commander chez {{ $siteName }} : commande sans compte,
                livraison partout en Tunisie et paiement à la livraison.
            </p>

            <nav class="mt-6 flex flex-wrap gap-2" aria-label="Rubriques de la FAQ">
                @foreach ($groups as $group)
                    <a href="#{{ $group['id'] }}"
                       class="rounded-full border border-gray-300 bg-white px-4 py-1.5 text-sm text-gray-700 hover:border-yellow-600 hover:text-yellow-700">
                        {{ $group['title'] }}
                    </a>
                @endforeach
            </nav>
        </header>

        @foreach ($groups as $group)
            <section id="{{ $group['id'] }}" class="mb-8 scroll-mt-24 bg-white rounded-xl shadow-sm p-6"
                     aria-labelledby="{{ $group['id'] }}-title">
                <h2 id="{{ $group['id'] }}-title" class="text-xl md:text-2xl font-bold text-gray-900 mb-2">
                    {{ $group['title'] }}
                </h2>

                <div class="divide-y divide-gray-100">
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
