@extends('front-office.layouts.app')


@php
    // Page 1 = landing SEO ; pages suivantes : self-canonical + noindex,follow
    // pour éviter le duplicate, les produits restant crawlables (follow).
    $currentPage = $products->currentPage();
    $isFirstPage = $currentPage === 1;
    $canonical = $isFirstPage
        ? $selectedCategory->url
        : $selectedCategory->url . '?page=' . $currentPage;
    $seoTitle = $selectedCategory->seo_title;
    $seoDescription = $selectedCategory->seo_description;
    $ogSource = $selectedCategory->image ?: $selectedCategory->parent?->image;
    $ogImage = $ogSource
        ? asset('storage/' . $ogSource)
        : asset('images/default-og.jpg');
@endphp

@section('description', $seoDescription)
@section('title', $seoTitle)

@section('meta')
    <meta name="robots" content="{{ $isFirstPage ? 'index,follow' : 'noindex,follow' }},max-snippet:-1,max-image-preview:large">

    @if ($selectedCategory->meta_keywords)
    @endif

    <link rel="canonical" href="{{ $canonical }}">
    <link rel="alternate" href="{{ $selectedCategory->url }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ $selectedCategory->url }}" hreflang="x-default">

    {{-- Open Graph --}}
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    {{-- Twitter Card --}}
    {{-- Fil d'Ariane structuré --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($breadcrumbs)->values()->map(fn ($item, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $item['name'],
            'item' => $item['url'],
        ])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

    @if ($products->count() > 0)
    {{-- Liste des produits de la page courante --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $selectedCategory->name,
        'numberOfItems' => $products->total(),
        'itemListElement' => $products->values()->map(fn ($p, $i) => [
            '@type' => 'ListItem',
            'position' => $products->firstItem() + $i,
            'url' => route('preview-article', $p->slug),
            'name' => $p->name,
        ])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
    @endif
@endsection
@section('og_image', $ogImage)

@section('content')
    @php
        $parent = $selectedCategory->parent;
        $deliveryDays = (int) ($config->delivery_estimate_days ?? 0);
        $productCount = $products->total();
    @endphp

    {{-- ===================== EN-TÊTE DE COLLECTION =====================
         Sans visuel : titre et description à gauche, informations pratiques
         dans un encart à droite. --}}
    <section class="border-b border-black/5 bg-cream">
        <div class="container mx-auto px-5 sm:px-6">
            {{-- Fil d'Ariane --}}
            <nav class="pt-6 text-[12px]" aria-label="Fil d'Ariane">
                <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-gray-500">
                    @foreach ($breadcrumbs as $crumb)
                        @unless ($loop->first)
                            <li aria-hidden="true" class="text-gray-300">/</li>
                        @endunless
                        <li>
                            @if ($loop->last)
                                <span class="text-ink" aria-current="page">{{ $crumb['name'] }}</span>
                            @else
                                <a href="{{ $crumb['url'] }}" class="transition-colors hover:text-gold-dark">{{ $crumb['name'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>

            <div class="grid gap-8 py-10 md:py-12 lg:grid-cols-12 lg:items-end lg:gap-14">
                <div class="lg:col-span-8">
                    @if ($parent)
                        <a href="{{ $parent->url }}" class="text-sm font-medium text-gold-dark hover:text-ink">{{ $parent->name }}</a>
                    @endif
                    <h1 class="mt-1 text-3xl font-bold leading-tight tracking-tight text-ink md:text-5xl">
                        {{ $selectedCategory->name }}
                    </h1>
                    <span class="mt-5 block h-1 w-14 rounded-full bg-gold" aria-hidden="true"></span>
                    <p class="mt-5 max-w-2xl text-[15px] leading-relaxed text-gray-600 md:text-base">
                        {{ $selectedCategory->short_description ?: 'Découvrez nos produits ' . $selectedCategory->name . ', livrés partout en Tunisie.' }}
                    </p>
                </div>

                <dl class="divide-y divide-black/5 rounded-xl border border-black/5 bg-white px-5 text-[14px] lg:col-span-4">
                    <div class="flex items-baseline justify-between gap-4 py-3.5">
                        <dt class="text-gray-500">Produits</dt>
                        <dd class="text-lg font-bold text-ink">{{ $productCount }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-3.5">
                        <dt class="text-gray-500">Livraison</dt>
                        <dd class="text-right font-semibold text-ink">Partout en Tunisie{{ $deliveryDays > 0 ? ' · ' . $deliveryDays . ' j' : '' }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-3.5">
                        <dt class="text-gray-500">Paiement</dt>
                        <dd class="text-right font-semibold text-ink">À la livraison</dd>
                    </div>
                    @if ((float) ($freeShippingLimit ?? 0) > 0)
                        <div class="flex items-baseline justify-between gap-4 py-3.5">
                            <dt class="text-gray-500">Livraison offerte</dt>
                            <dd class="text-right font-semibold text-gold-dark">Dès {{ $freeShippingLimit }} DT</dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Sous-catégories (enfants) ou catégories sœurs : pastilles de navigation. --}}
            @php
                $chips = $subcategories->isNotEmpty() ? $subcategories : $siblings;
                $chipsParent = $subcategories->isNotEmpty() ? $selectedCategory : $parent;
            @endphp
            @if ($chips->isNotEmpty())
                <nav class="-mx-5 overflow-x-auto px-5 pb-6 sm:-mx-6 sm:px-6 [scrollbar-width:none]" aria-label="{{ $subcategories->isNotEmpty() ? 'Explorer ' . $selectedCategory->name : 'Aussi dans ' . ($parent->name ?? '') }}">
                    <ul class="flex w-max gap-2">
                        @if ($chipsParent)
                            <li>
                                <a href="{{ $chipsParent->url }}"
                                   class="inline-block whitespace-nowrap rounded-lg border px-4 py-2 text-[13px] font-medium transition-colors {{ $chipsParent->id === $selectedCategory->id ? 'border-gold bg-gold text-white' : 'border-black/10 bg-white text-ink hover:border-gold hover:text-gold-dark' }}">
                                    Tout voir
                                </a>
                            </li>
                        @endif
                        @foreach ($chips as $chip)
                            <li>
                                <a href="{{ $chip->url }}"
                                   class="inline-block whitespace-nowrap rounded-lg border px-4 py-2 text-[13px] font-medium transition-colors {{ $chip->id === $selectedCategory->id ? 'border-gold bg-gold text-white' : 'border-black/10 bg-white text-ink hover:border-gold hover:text-gold-dark' }}">
                                    {{ $chip->name }}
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
                {{-- Barre latérale : univers --}}
                <aside class="hidden w-60 shrink-0 lg:block">
                    <div class="sticky top-28">
                        <h2 class="mb-4 text-base font-semibold text-ink">Nos univers</h2>
                        <ul class="space-y-0.5 border-l border-black/10">
                            <li>
                                <a href="{{ route('allproduits') }}"
                                   class="-ml-px flex items-center justify-between border-l-2 border-transparent py-2 pl-4 text-[14px] text-gray-600 transition-colors hover:text-ink">
                                    <span>Tous les produits</span>
                                    <span class="text-[12px] text-gray-400">{{ $totalProducts ?? \App\Models\Product::active()->count() }}</span>
                                </a>
                            </li>
                            @foreach ($categories as $category)
                                @php $active = $selectedCategory && ($selectedCategory->id === $category->id || $selectedCategory->parent_id === $category->id); @endphp
                                <li>
                                    <a href="{{ $category->url }}"
                                       class="-ml-px flex items-center justify-between border-l-2 py-2 pl-4 text-[14px] transition-colors {{ $active ? 'border-gold font-medium text-ink' : 'border-transparent text-gray-600 hover:text-ink' }}"
                                       @if ($active) aria-current="page" @endif>
                                        <span>{{ $category->name }}</span>
                                        <span class="text-[12px] text-gray-400">{{ $category->products_count }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        @if ($config->whatsapp_number)
                            <div class="mt-8 rounded-2xl bg-cream p-5">
                                <p class="font-semibold text-xl leading-tight text-ink">Besoin d'un conseil ?</p>
                                <p class="mt-2 text-[13px] leading-relaxed text-gray-600">Dimensions, couleurs, associations : on vous répond sur WhatsApp.</p>
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $config->whatsapp_number) }}?text={{ rawurlencode('Bonjour, j\'ai une question sur la collection ' . $selectedCategory->name) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="mt-4 inline-flex items-center gap-2 text-[13px] font-medium text-gold-dark hover:text-ink">
                                    <i class="fab fa-whatsapp text-base" aria-hidden="true"></i> Écrire sur WhatsApp
                                </a>
                            </div>
                        @endif
                    </div>
                </aside>

                {{-- Grille produits --}}
                <div class="min-w-0 flex-1">
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-black/5 pb-4">
                        <p class="text-[14px] text-gray-600">
                            <span class="font-semibold text-ink">{{ $products->total() }}</span>
                            {{ $products->total() > 1 ? 'produits' : 'produit' }}
                        </p>

                        {{-- Mobile : accès rapide aux autres univers --}}
                        <label class="lg:hidden">
                            <span class="sr-only">Changer d'univers</span>
                            <select onchange="if (this.value) location.href = this.value"
                                    class="rounded-full border border-black/10 bg-white py-2 pl-4 pr-9 text-[13px] text-ink focus:border-gold focus:outline-none focus:ring-1 focus:ring-gold">
                                <option value="{{ route('allproduits') }}">Tous les produits</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->url }}" @selected($selectedCategory && ($selectedCategory->id === $category->id || $selectedCategory->parent_id === $category->id))>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    @if ($products->count() > 0)
                        <div id="productGrid" class="grid grid-cols-2 gap-x-3 gap-y-10 sm:gap-x-5 md:grid-cols-3">
                            @foreach ($products as $product)
                                @include('front-office.partials.product-card', ['product' => $product, 'eager' => $loop->index < 2])
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl bg-cream px-6 py-16 text-center">
                            <p class="font-semibold text-2xl text-ink">Aucun produit pour le moment</p>
                            <p class="mt-2 text-[15px] text-gray-600">
                                La collection « {{ $selectedCategory->name ?? 'cette catégorie' }} » se prépare. Découvrez nos autres pièces.
                            </p>
                            <a href="{{ route('allproduits') }}" class="btn-primary mt-6">Voir tous les produits</a>
                        </div>
                    @endif

                    @include('front-office.partials.load-more', ['paginator' => $products, 'target' => 'productGrid', 'label' => 'Charger plus de produits'])
                </div>
            </div>
        </div>
    </section>

    {{-- Contenu éditorial après les produits : l'utilisateur vient d'abord
         chercher des articles, le texte long sert la lecture approfondie. --}}
    @if ($selectedCategory->hasDistinctLongDescription())
        <section class="border-t border-black/5 bg-cream py-14 md:py-20" aria-labelledby="description-categorie">
            <div class="container mx-auto max-w-3xl px-5 sm:px-6">
                <h2 id="description-categorie" class="section-title">
                    {{ $selectedCategory->name }}
                </h2>
                {{-- HTML déjà nettoyé par App\Support\RichText. --}}
                <div class="product-description mt-8 max-w-none text-[15px] text-gray-700">
                    {!! $selectedCategory->safe_description !!}
                </div>
            </div>
        </section>
    @endif

    <div class="container mx-auto max-w-4xl px-5 pb-16 sm:px-6">
        @include('front-office.partials.faq', [
            'faqs' => $categoryFaqs,
            'heading' => 'Questions fréquentes sur ' . $selectedCategory->name,
            'uid' => 'faq-categorie',
        ])
    </div>
@endsection

@section('css')
<style>
    .product-description { line-height: 1.8; overflow-wrap: anywhere; }
    .product-description > *:first-child { margin-top: 0; }
    .product-description p { margin: 0 0 1rem; }
    .product-description h2 { font-size: 1.25rem; font-weight: 600; color: #1c1b19; margin: 2rem 0 .75rem; }
    .product-description h3 { font-size: 1.05rem; font-weight: 600; color: #1c1b19; margin: 1.5rem 0 .5rem; }
    .product-description ul, .product-description ol { margin: 0 0 1rem; padding-left: 1.5rem; }
    .product-description ul { list-style: disc; }
    .product-description ol { list-style: decimal; }
    .product-description li { margin-bottom: .35rem; }
    .product-description li::marker { color: #dfb54e; }
    .product-description a { color: #a8842f; text-decoration: underline; text-underline-offset: 2px; }
    .product-description strong { font-weight: 600; color: #1c1b19; }
</style>
@endsection

@section('js')
@include('front-office.partials.faq-js')

<script>
        // addToCart est défini une seule fois dans front-office/layouts/app.blade.php
        // (notification, ouverture du panier, compteur, évènement de tracking).
</script>
@endsection
