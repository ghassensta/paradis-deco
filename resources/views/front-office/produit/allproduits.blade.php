@extends('front-office.layouts.app')


@section('description', 'Tous les produits Paradis Déco : luminaires, mobilier, textile, art de la table et senteurs. Livraison partout en Tunisie, paiement à la livraison.')
{{-- ============  MÉTADONNÉES – PAGE LISTE PRODUITS  ============ --}}
@section('title', 'Tous nos produits déco | Paradis Déco')

@php
    // Même stratégie que les pages catégorie : la page 1 est la landing SEO,
    // les suivantes sont en noindex,follow avec un canonical vers elles-mêmes.
    $currentPage = $products->currentPage();
    $isFirstPage = $currentPage === 1;
    $canonical = $isFirstPage
        ? route('allproduits')
        : route('allproduits') . '?page=' . $currentPage;
@endphp

@section('meta')

    <meta name="robots" content="{{ $isFirstPage ? 'index,follow' : 'noindex,follow' }},max-snippet:-1,max-image-preview:large">

    <link rel="canonical" href="{{ $canonical }}">
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => route('welcome')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tous les produits', 'item' => route('allproduits')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    <link rel="alternate" href="{{ route('allproduits') }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ route('allproduits') }}" hreflang="x-default">


@endsection

@section('content')
    {{-- ===================== EN-TÊTE ===================== --}}
    <section class="border-b border-black/5 bg-cream">
        <div class="container mx-auto px-5 sm:px-6">
            <nav class="pt-6 text-[12px]" aria-label="Fil d'Ariane">
                <ol class="flex flex-wrap items-center gap-x-2 text-gray-500">
                    <li><a href="{{ route('welcome') }}" class="transition-colors hover:text-gold-dark">Accueil</a></li>
                    <li aria-hidden="true" class="text-gray-300">/</li>
                    <li><span class="text-ink" aria-current="page">Tous les produits</span></li>
                </ol>
            </nav>

            <div class="max-w-3xl py-10 md:py-12">
                <h1 class="text-3xl font-bold leading-tight tracking-tight text-ink md:text-4xl">Tous nos produits</h1>
                <p class="mt-4 text-[15px] leading-relaxed text-gray-600 md:text-base">
                    Luminaires, mobilier, textile, art de la table et objets déco. Livraison partout en Tunisie, paiement à la livraison.
                </p>
            </div>

            @if ($categories->isNotEmpty())
                <nav class="-mx-5 overflow-x-auto px-5 pb-6 sm:-mx-6 sm:px-6 [scrollbar-width:none]" aria-label="Catégories">
                    <ul class="flex w-max gap-2">
                        <li>
                            <span class="inline-block whitespace-nowrap rounded-lg border border-gold bg-gold px-4 py-2 text-[13px] font-medium text-white">Tout voir</span>
                        </li>
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ $category->url }}"
                                   class="inline-block whitespace-nowrap rounded-lg border border-black/10 bg-white px-4 py-2 text-[13px] font-medium text-ink transition-colors hover:border-gold hover:text-gold-dark">
                                    {{ $category->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </section>

    {{-- ===================== CATALOGUE ===================== --}}
    <section class="py-10 md:py-14">
        <div class="container mx-auto px-5 sm:px-6">
            <div class="flex flex-col gap-10 lg:flex-row">
                <aside class="hidden w-60 shrink-0 lg:block">
                    <div class="sticky top-28">
                        <h2 class="mb-4 text-base font-semibold text-ink">Catégories</h2>
                        <ul class="space-y-0.5 border-l border-black/10">
                            <li>
                                <span class="-ml-px flex items-center justify-between border-l-2 border-gold py-2 pl-4 text-[14px] font-medium text-ink" aria-current="page">
                                    <span>Tous les produits</span>
                                    <span class="text-[12px] text-gray-400">{{ $products->total() }}</span>
                                </span>
                            </li>
                            @foreach ($categories as $category)
                                <li>
                                    <a href="{{ $category->url }}"
                                       class="-ml-px flex items-center justify-between border-l-2 border-transparent py-2 pl-4 text-[14px] text-gray-600 transition-colors hover:text-ink">
                                        <span>{{ $category->name }}</span>
                                        <span class="text-[12px] text-gray-400">{{ $category->products_count }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        @if ($config->whatsapp_number ?? null)
                            <div class="mt-8 rounded-xl bg-cream p-5">
                                <p class="text-base font-semibold text-ink">Une question ?</p>
                                <p class="mt-1 text-[13px] leading-relaxed text-gray-600">Dimensions, couleurs, disponibilité : écrivez-nous.</p>
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $config->whatsapp_number) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="mt-3 inline-flex items-center gap-2 text-[13px] font-medium text-gold-dark hover:text-ink">
                                    <i class="fab fa-whatsapp text-base" aria-hidden="true"></i> WhatsApp
                                </a>
                            </div>
                        @endif
                    </div>
                </aside>

                <div class="min-w-0 flex-1">
                    <div class="mb-6 border-b border-black/5 pb-4">
                        <p class="text-[14px] text-gray-600">
                            <span class="font-semibold text-ink">{{ $products->total() }}</span>
                            {{ $products->total() > 1 ? 'produits' : 'produit' }}
                        </p>
                    </div>

                    @if ($products->count() > 0)
                        <div id="productGrid" class="grid grid-cols-2 gap-x-3 gap-y-10 sm:gap-x-5 md:grid-cols-3">
                            @foreach ($products as $product)
                                @include('front-office.partials.product-card', ['product' => $product, 'eager' => $loop->index < 2])
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl bg-cream px-6 py-16 text-center">
                            <p class="text-xl font-semibold text-ink">Aucun produit pour le moment</p>
                            <p class="mt-2 text-[15px] text-gray-600">Revenez bientôt pour découvrir nos nouveautés.</p>
                        </div>
                    @endif

                    @include('front-office.partials.load-more', ['paginator' => $products, 'target' => 'productGrid', 'label' => 'Charger plus de produits'])
                </div>
            </div>
        </div>
    </section>
@endsection
