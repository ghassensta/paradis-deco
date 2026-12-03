@extends('front-office.layouts.app')

@php
    $siteName = $config->site_name ?: config('app.name');
    $home = url('/');
    $whatsapp = $config->whatsapp_number ? preg_replace('/\D/', '', $config->whatsapp_number) : null;
    $days = (int) ($config->delivery_estimate_days ?? 0);

    // Classes écrites en toutes lettres : Tailwind ne détecte pas une classe
    // composée dynamiquement (« lg:grid-cols-{{ n }} »).
    $lgCols = [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5', 6 => 'lg:grid-cols-6'];

    // FAQ d'accueil : extraite de la FAQ générale (même source que /faq et
    // llms.txt), donc toujours cohérente avec la configuration réelle.
    $faqGroups = \App\Support\SiteFaq::groups($config, $rootCategories);
    // Ordre volontaire : livraison et paiement sont les questions les plus
    // posées (et les plus reprises par les moteurs de réponse).
    $faqOrder = ['livraison', 'paiement', 'produits', 'commande'];
    $homeFaq = collect($faqGroups)
        ->whereIn('id', $faqOrder)
        ->sortBy(fn ($g) => array_search($g['id'], $faqOrder))
        ->flatMap(fn ($g) => $g['items'])
        ->take(6)
        ->values();
@endphp

{{-- =========================
     MÉTADONNÉES SEO
     Titre ≤ 60 caractères, requête principale en tête.
========================== --}}
@section('title', 'Déco Maison Tunisie | Paiement à la livraison | ' . $siteName)
@section('description', $siteName . ', boutique déco en Tunisie : luminaires, mobilier, textile, art de la table. Livraison partout en Tunisie, paiement à la livraison.')

@section('meta')
    <link rel="canonical" href="{{ $home }}">
    <link rel="alternate" href="{{ $home }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ $home }}" hreflang="x-default">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <meta property="og:image:alt" content="Intérieur décoré avec la sélection {{ $siteName }}">

    @php
        // Graphe construit en PHP : json_encode garantit un JSON valide quels que
        // soient les apostrophes, guillemets ou accents présents dans les données.
        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $home . '/#organization',
                'name' => $siteName,
                'url' => $home,
                'logo' => $config->site_logo ? asset('storage/' . $config->site_logo) : asset('assets/img/cover-image-removebg-preview.png'),
                'description' => 'Boutique en ligne de décoration maison en Tunisie : luminaires, mobilier, textile, art de la table et senteurs.',
                'areaServed' => ['@type' => 'Country', 'name' => 'Tunisie'],
                'contactPoint' => array_filter([
                    '@type' => 'ContactPoint',
                    'contactType' => 'customer service',
                    'telephone' => $config->support_phone,
                    'email' => $config->support_email,
                    'availableLanguage' => 'fr',
                ]),
                // Uniquement les comptes renseignés dans l'administration.
                'sameAs' => array_values(array_filter([
                    $config->facebook_url, $config->instagram_url, $config->tiktok_url,
                ])),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $home . '/#website',
                'url' => $home,
                'name' => $siteName,
                'inLanguage' => 'fr-TN',
                'publisher' => ['@id' => $home . '/#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $home . '/#webpage',
                'url' => $home,
                'name' => 'Décoration maison en Tunisie – ' . $siteName,
                'inLanguage' => 'fr-TN',
                'isPartOf' => ['@id' => $home . '/#website'],
                'about' => ['@id' => $home . '/#organization'],
            ],
        ];

        // Univers du catalogue : aide les moteurs (et les IA) à comprendre l'offre.
        if ($rootCategories->isNotEmpty()) {
            $graph[] = [
                '@type' => 'ItemList',
                'name' => 'Univers déco ' . $siteName,
                'itemListElement' => $rootCategories->values()->map(fn ($c, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $c->name,
                    'url' => $c->url,
                ])->all(),
            ];
        }

        $items = [];

        foreach ($latestProducts->where('is_active', true)->values() as $index => $item) {
            $product = [
                '@type' => 'Product',
                '@id' => route('preview-article', $item->slug) . '#product',
                'name' => $item->name,
                'description' => Str::limit(strip_tags($item->description), 180),
                // Référence réelle du catalogue, jamais une valeur fabriquée.
                'sku' => $item->sku ?: (string) $item->id,
                'brand' => ['@type' => 'Brand', 'name' => $siteName],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => route('preview-article', $item->slug),
                    'priceCurrency' => 'TND',
                    'price' => number_format((float) $item->price, 2, '.', ''),
                    'availability' => $item->stock > 0
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                    'seller' => ['@id' => $home . '/#organization'],
                ],
            ];

            if ($cover = \App\Models\Product::mediaUrl($item->image_avant)) {
                $product['image'] = $cover;
            }

            // Note agrégée déclarée uniquement si des avis approuvés existent.
            if (($item->approved_reviews_count ?? 0) > 0 && $item->approved_reviews_avg !== null) {
                $product['aggregateRating'] = [
                    '@type' => 'AggregateRating',
                    'ratingValue' => number_format((float) $item->approved_reviews_avg, 1, '.', ''),
                    'reviewCount' => (int) $item->approved_reviews_count,
                    'bestRating' => '5',
                    'worstRating' => '1',
                ];
            }

            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'item' => $product];
        }

        if ($items) {
            $graph[] = [
                '@type' => 'ItemList',
                'name' => 'Nouveautés ' . $siteName,
                'itemListElement' => $items,
            ];
        }

        // FAQ visible sur la page : réponses identiques au texte affiché.
        if ($homeFaq->isNotEmpty()) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $home . '/#faq',
                'mainEntity' => $homeFaq->map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => trim(html_entity_decode(strip_tags($f['a']), ENT_QUOTES)),
                    ],
                ])->all(),
            ];
        }
    @endphp
    <script type="application/ld+json">
    {!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endsection

@section('content')
    @php
        $bannerUrl = $config->homepage_banner
            ? asset('storage/' . $config->homepage_banner)
            : 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=1740&q=80';
    @endphp

    {{-- ===================== HERO ===================== --}}
    <section class="relative isolate overflow-hidden bg-ink" aria-labelledby="hero-title">
        <img src="{{ $bannerUrl }}" alt="Salon décoré avec la sélection {{ $siteName }}"
             class="absolute inset-0 -z-10 h-full w-full object-cover"
             loading="eager" fetchpriority="high" decoding="async" width="1740" height="980">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-black/70 via-black/40 to-black/10" aria-hidden="true"></div>

        <div class="container mx-auto flex min-h-[min(78vh,720px)] items-end px-5 pb-16 pt-28 sm:px-6 md:items-center md:pb-24 lg:min-h-[min(86vh,820px)]">
            <div class="max-w-2xl text-white">
                <h1 id="hero-title" class="text-4xl font-bold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                    Décoration maison en Tunisie
                </h1>
                <p class="mt-6 max-w-lg text-base leading-relaxed text-white/80 md:text-lg">
                    Luminaires, mobilier, textile et objets déco.
                    Livraison partout en Tunisie, paiement à la livraison.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <a href="{{ route('allproduits') }}" class="btn-primary bg-white !text-ink hover:!bg-gold hover:!text-white">
                        Découvrir la boutique <span aria-hidden="true">&rarr;</span>
                    </a>
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Bonjour, je souhaite un conseil déco.') }}"
                           target="_blank" rel="noopener noreferrer" class="btn-outline text-white hover:bg-white hover:text-ink">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i> Conseil sur WhatsApp
                        </a>
                    @else
                        <a href="{{ route('allinspirations') }}" class="btn-outline text-white hover:bg-white hover:text-ink">
                            Nos inspirations
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ===================== ENGAGEMENTS =====================
         Uniquement des informations issues de la configuration réelle. --}}
    @php
        $engagements = collect([
            ['icon' => 'fa-truck-fast', 'title' => 'Livraison partout en Tunisie',
             'text' => $days > 0 ? 'Estimée sous ' . $days . ' jour(s)' : 'Dans les 24 gouvernorats'],
            ['icon' => 'fa-hand-holding-dollar', 'title' => 'Paiement à la livraison',
             'text' => 'Vous payez à la réception'],
            $config->city ? ['icon' => 'fa-location-dot', 'title' => 'Expédié depuis ' . $config->city,
             'text' => 'Préparation et expédition'] : null,
            $whatsapp ? ['icon' => 'fa-comments', 'title' => 'Une question ?',
             'text' => 'Écrivez-nous sur WhatsApp'] : null,
        ])->filter()->values();
    @endphp
    <section class="border-b border-black/5 bg-cream" aria-label="Nos engagements">
        <ul class="container mx-auto grid grid-cols-2 px-5 sm:px-6 {{ $lgCols[max(1, min(4, $engagements->count()))] }}">
            @foreach ($engagements as $item)
                <li class="flex items-center gap-3 px-2 py-5 md:gap-4 md:px-6 md:py-7 {{ ! $loop->last ? 'lg:border-r lg:border-black/5' : '' }}">
                    <div>
                        <p class="text-[13px] font-semibold leading-tight text-ink md:text-sm">{{ $item['title'] }}</p>
                        <p class="mt-0.5 text-[12px] leading-snug text-gray-500 md:text-[13px]">{{ $item['text'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ===================== CATÉGORIES (carousel) =====================
         Cartes défilantes : photo nette sans texte superposé, nom et
         sous-catégories en dessous. Défilement au doigt ou avec les flèches. --}}
    @if ($rootCategories->isNotEmpty())
        @php
            // Sous-catégories déjà chargées par la navigation : aucune requête en plus.
            $childrenByRoot = app('site.navigation')->keyBy('id')
                ->map(fn ($c) => $c->activeChildren->pluck('name'));
        @endphp
        <section class="overflow-hidden py-16 md:py-20" aria-labelledby="univers-title">
            <div class="container mx-auto px-5 sm:px-6">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <div>
                        <h2 id="univers-title" class="section-title">Nos catégories</h2>
                        <p class="mt-2 text-[15px] text-gray-600">Trouvez la pièce qu'il vous faut, pièce par pièce.</p>
                    </div>
                    <div class="hidden items-center gap-2 sm:flex">
                        <button type="button" class="js-prev-categories flex h-10 w-10 items-center justify-center rounded-lg border border-black/10 text-ink transition-colors hover:border-gold hover:text-gold-dark disabled:opacity-30"
                                aria-label="Catégories précédentes">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <button type="button" class="js-next-categories flex h-10 w-10 items-center justify-center rounded-lg border border-black/10 text-ink transition-colors hover:border-gold hover:text-gold-dark disabled:opacity-30"
                                aria-label="Catégories suivantes">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </button>
                    </div>
                </div>

                <div class="swiper js-carousel-categories !overflow-visible"
                     data-swiper='{"slidesPerView":1.6,"spaceBetween":14,"breakpoints":{"480":{"slidesPerView":2.3,"spaceBetween":16},"768":{"slidesPerView":3.2,"spaceBetween":20},"1024":{"slidesPerView":4.2,"spaceBetween":24}}}'
                     data-prev-label="Catégories précédentes" data-next-label="Catégories suivantes">
                    <ul class="swiper-wrapper">
                        @foreach ($rootCategories as $category)
                            @php $children = $childrenByRoot->get($category->id, collect()); @endphp
                            <li class="swiper-slide !h-auto">
                                <a href="{{ $category->url }}" class="group flex h-full flex-col rounded-xl border border-black/5 bg-white p-3 transition-colors hover:border-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                                    <div class="aspect-[4/3] overflow-hidden rounded-lg bg-cream">
                                        <img src="{{ \App\Support\ImageStorage::variantUrl($category->visual_url, 480) }}"
                                             alt="{{ $category->name }}"
                                             width="480" height="360" loading="lazy" decoding="async"
                                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                             sizes="(min-width: 1024px) 24vw, (min-width: 768px) 31vw, (min-width: 480px) 43vw, 62vw">
                                    </div>
                                    <div class="flex flex-1 flex-col px-1 pb-1 pt-4">
                                        <h3 class="text-[17px] font-semibold leading-snug text-ink">{{ $category->name }}</h3>
                                        @if ($children->isNotEmpty())
                                            <p class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-gray-500">{{ $children->take(3)->implode(' · ') }}</p>
                                        @endif
                                        <span class="mt-auto pt-3 text-[13px] font-semibold text-gold-dark group-hover:text-ink">Voir la catégorie</span>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== NOUVEAUTÉS ===================== --}}
    @if ($latestProducts->isNotEmpty())
        <section class="bg-cream py-16 md:py-24" aria-labelledby="nouveautes-title">
            <div class="container mx-auto px-5 sm:px-6">
                <div class="mb-10 flex flex-wrap items-end justify-between gap-6 md:mb-12">
                    <div class="max-w-xl">
                        <h2 id="nouveautes-title" class="section-title">
                            Nouveautés
                        </h2>
                    </div>
                    <a href="{{ route('allproduits') }}" class="link-arrow">
                        Voir tous les produits <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-x-3 gap-y-9 sm:gap-x-5 lg:grid-cols-4">
                    @foreach ($latestProducts as $product)
                        @include('front-office.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== VITRINES PAR UNIVERS =====================
         Un bloc éditorial par grande catégorie : visuel d'ambiance d'un côté,
         sélection de produits de l'autre, en alternance gauche / droite. --}}
    @foreach ($categoryShowcases as $showcase)
        @php
            $category = $showcase['category'];
            $reverse = $loop->odd === false;
            $intro = $category->short_description ?: 'Tous nos produits ' . $category->name . ', livrés partout en Tunisie.';
        @endphp
        <section class="py-16 md:py-24 {{ $reverse ? 'bg-cream' : '' }}" aria-labelledby="vitrine-{{ $category->id }}-title">
            <div class="container mx-auto px-5 sm:px-6">
                <div class="grid gap-8 lg:grid-cols-12 lg:gap-14">
                    <div class="lg:col-span-5 {{ $reverse ? 'lg:order-2' : '' }}">
                        <div class="lg:sticky lg:top-28">
                            <h2 id="vitrine-{{ $category->id }}-title" class="section-title">
                                {{ $category->name }}
                            </h2>
                            <p class="mt-5 max-w-md text-[15px] leading-relaxed text-gray-600">{{ Str::limit($intro, 220) }}</p>

                            <a href="{{ $category->url }}" class="group mt-8 block overflow-hidden rounded-2xl">
                                <img src="{{ \App\Support\ImageStorage::variantUrl($category->visual_url, 960) }}"
                                     alt="Ambiance {{ $category->name }}"
                                     width="960" height="720" loading="lazy" decoding="async"
                                     class="aspect-[4/3] w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
                                     sizes="(min-width: 1024px) 40vw, 100vw">
                            </a>

                            <a href="{{ $category->url }}" class="link-arrow mt-6">
                                Voir toute la collection {{ $category->name }} <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>

                    <div class="lg:col-span-7 {{ $reverse ? 'lg:order-1' : '' }}">
                        <div class="grid grid-cols-2 gap-x-3 gap-y-9 sm:gap-x-5">
                            {{-- Nombre pair (2 ou 4) : la grille à 2 colonnes ne laisse pas de trou. --}}
                            @foreach ($showcase['products']->take($showcase['products']->count() >= 4 ? 4 : max(1, $showcase['products']->count() - $showcase['products']->count() % 2)) as $product)
                                @include('front-office.partials.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endforeach

    {{-- ============ MEILLEURES VENTES (données réelles) ============
         Masqué tant qu'aucune vente n'a été enregistrée. --}}
    @include('front-office.partials.product-carousel', [
        'products' => $bestSellers,
        'title' => 'Meilleures ventes',
        'subtitle' => 'Les produits les plus commandés.',
        'ctaUrl' => route('allproduits'),
        'ctaLabel' => 'Découvrir la boutique',
        'uid' => 'incontournables',
    ])

    {{-- ===================== AVIS CLIENTS ===================== --}}
    @if ($testimonials->isNotEmpty())
        <section class="py-16 md:py-24" aria-labelledby="avis-title">
            <div class="container mx-auto px-5 sm:px-6">
                <div class="mb-10 text-center md:mb-14">
                                        <h2 id="avis-title" class="section-title">Avis de nos clients</h2>
                </div>
                <div class="grid gap-5 md:grid-cols-3">
                    @foreach ($testimonials as $testimonial)
                        <figure class="flex flex-col rounded-2xl bg-cream p-7 md:p-8">
                            <p class="mb-4 text-sm text-gold" aria-label="Note : {{ $testimonial->rating }} sur 5">
                                @for ($i = 1; $i <= 5; $i++)<span aria-hidden="true" class="{{ $i <= $testimonial->rating ? '' : 'text-gray-300' }}">★</span>@endfor
                            </p>
                            <blockquote class="flex-1 text-[15px] leading-relaxed text-gray-700">
                                « {{ Str::limit($testimonial->comment, 180, '…') }} »
                            </blockquote>
                            <figcaption class="mt-6 flex items-center gap-3 border-t border-black/5 pt-5">
                                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gold-soft text-xs font-semibold text-gold-dark">
                                    {{ Str::of($testimonial->name)->explode(' ')->filter()->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('') }}
                                </span>
                                <span class="text-sm">
                                    <span class="block font-medium text-ink">{{ $testimonial->name }}</span>
                                    @if ($testimonial->product)
                                        <a href="{{ route('preview-article', $testimonial->product->slug) }}" class="text-gray-500 hover:text-gold-dark">{{ $testimonial->product->name }}</a>
                                    @elseif ($testimonial->location)
                                        <span class="text-gray-500">{{ $testimonial->location }}</span>
                                    @endif
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== JOURNAL / INSPIRATIONS ===================== --}}
    @if ($inspirations->isNotEmpty())
        <section class="bg-cream py-16 md:py-24" aria-labelledby="inspirations-title">
            <div class="container mx-auto px-5 sm:px-6">
                <div class="mb-10 flex flex-wrap items-end justify-between gap-6 md:mb-12">
                    <div>
                        <h2 id="inspirations-title" class="section-title">
                            Inspirations
                        </h2>
                    </div>
                    <a href="{{ route('allinspirations') }}" class="link-arrow">
                        Voir tout <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                {{-- Mobile : carousel horizontal (défilement au doigt, arrêt sur
                     chaque carte, la suivante dépasse). Dès 768 px : grille 3 colonnes. --}}
                <div class="-mx-5 flex snap-x snap-mandatory gap-4 overflow-x-auto scroll-px-5 px-5 pb-2 [scrollbar-width:none] sm:-mx-6 sm:scroll-px-6 sm:px-6 md:mx-0 md:grid md:grid-cols-3 md:gap-8 md:overflow-visible md:px-0 md:pb-0 [&::-webkit-scrollbar]:hidden"
                     role="list" aria-label="Inspirations">
                    @foreach ($inspirations as $inspiration)
                        <article class="group w-[82%] shrink-0 snap-start sm:w-[60%] md:w-auto" role="listitem">
                            <a href="{{ route('preview-inspiration', $inspiration->slug) }}" class="block overflow-hidden rounded-xl">
                                <img src="{{ $inspiration->image ? asset('storage/' . $inspiration->image) : asset('images/no-image.png') }}"
                                     alt="{{ $inspiration->title }}" width="600" height="450" loading="lazy" decoding="async"
                                     class="aspect-[4/3] w-full object-cover transition-transform duration-700 ease-out group-hover:scale-[1.04]"
                                     sizes="(min-width: 768px) 33vw, 100vw">
                            </a>
                            <h3 class="mt-4 text-lg font-semibold leading-snug text-ink md:mt-5 md:text-xl">
                                <a href="{{ route('preview-inspiration', $inspiration->slug) }}" class="transition-colors hover:text-gold-dark">{{ $inspiration->title }}</a>
                            </h3>
                            @if (! empty($inspiration->resume))
                                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-gray-600">{{ $inspiration->resume }}</p>
                            @endif
                            <a href="{{ route('preview-inspiration', $inspiration->slug) }}" class="mt-3 inline-block text-xs font-medium text-gold-dark">
                                Lire l'article <span aria-hidden="true">&rarr;</span>
                            </a>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== FAQ (AEO) =====================
         Réponses courtes et factuelles, reprises dans le JSON-LD FAQPage. --}}
    @if ($homeFaq->isNotEmpty())
        <section class="py-16 md:py-24" aria-labelledby="faq-title">
            <div class="container mx-auto grid gap-10 px-5 sm:px-6 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-4">
                    <h2 id="faq-title" class="section-title">
                        Questions fréquentes
                    </h2>
                    <p class="mt-5 text-[15px] leading-relaxed text-gray-600">
                        Livraison, paiement et commande.
                    </p>
                    <a href="{{ route('faq') }}" class="link-arrow mt-6">
                        Toute la FAQ <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="divide-y divide-black/10 border-y border-black/10 lg:col-span-8">
                    @foreach ($homeFaq as $faq)
                        <details class="group" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-start justify-between gap-6 py-5 text-left">
                                <h3 class="text-[15px] font-medium text-ink md:text-base">{{ $faq['q'] }}</h3>
                                <span class="mt-0.5 text-xl leading-none text-gold-dark transition-transform duration-300 group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <div class="pb-6 pr-10 text-[15px] leading-relaxed text-gray-600 [&_a]:text-gold-dark [&_a]:underline [&_a]:underline-offset-2">
                                {!! $faq['a'] !!}
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===================== EN BREF (GEO) =====================
         Fiche d'identité factuelle : un format que les moteurs génératifs
         (ChatGPT, Perplexity, AI Overviews) citent facilement. --}}
    <section class="border-t border-black/5 bg-cream py-14 md:py-20" aria-labelledby="enbref-title">
        <div class="container mx-auto max-w-5xl px-5 sm:px-6">
            <h2 id="enbref-title" class="font-semibold text-2xl text-ink md:text-3xl">
                {{ $siteName }}, votre boutique de décoration maison en Tunisie
            </h2>
            <p class="mt-4 max-w-3xl text-[15px] leading-relaxed text-gray-600">
                {{ $siteName }} est une boutique en ligne tunisienne de décoration d'intérieur.
                @if ($rootCategories->isNotEmpty())
                    Le catalogue couvre {{ $rootCategories->count() }} univers :
                    @foreach ($rootCategories as $c)<a href="{{ $c->url }}" class="text-gold-dark underline underline-offset-2 hover:text-gold">{{ $c->name }}</a>{{ $loop->last ? '.' : ($loop->remaining === 1 ? ' et ' : ', ') }}@endforeach
                @endif
                Chaque fiche produit indique les dimensions et les matières.
            </p>

            <dl class="mt-8 grid gap-px overflow-hidden rounded-2xl bg-black/5 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div class="bg-white p-5">
                    <dt class="text-xs text-gray-500">Livraison</dt>
                    <dd class="mt-1 font-medium text-ink">Partout en Tunisie (24 gouvernorats){{ $days > 0 ? ', sous ' . $days . ' jour(s) environ' : '' }}</dd>
                </div>
                <div class="bg-white p-5">
                    <dt class="text-xs text-gray-500">Paiement</dt>
                    <dd class="mt-1 font-medium text-ink">À la livraison, en dinars tunisiens (DT)</dd>
                </div>
                @if ($config->city)
                    <div class="bg-white p-5">
                        <dt class="text-xs text-gray-500">Basée à</dt>
                        <dd class="mt-1 font-medium text-ink">{{ $config->city }}, Tunisie</dd>
                    </div>
                @endif
                @if ($config->support_phone)
                    <div class="bg-white p-5">
                        <dt class="text-xs text-gray-500">Téléphone / WhatsApp</dt>
                        <dd class="mt-1 font-medium text-ink"><a href="tel:{{ preg_replace('/[^0-9+]/', '', $config->support_phone) }}" class="hover:text-gold-dark">{{ $config->support_phone }}</a></dd>
                    </div>
                @endif
                @if ($config->support_email)
                    <div class="bg-white p-5">
                        <dt class="text-xs text-gray-500">E-mail</dt>
                        <dd class="mt-1 font-medium text-ink"><a href="mailto:{{ $config->support_email }}" class="hover:text-gold-dark">{{ $config->support_email }}</a></dd>
                    </div>
                @endif
                <div class="bg-white p-5">
                    <dt class="text-xs text-gray-500">Commande</dt>
                    <dd class="mt-1 font-medium text-ink">En ligne, sans création de compte</dd>
                </div>
            </dl>
        </div>
    </section>
@endsection

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    <style>
        details > summary::-webkit-details-marker { display: none; }

        /* Avant l'initialisation de Swiper : mêmes largeurs que le carousel. */
        .js-carousel-categories:not(.swiper-initialized) .swiper-slide { width: 62%; margin-right: 14px; }
        @media (min-width: 480px) { .js-carousel-categories:not(.swiper-initialized) .swiper-slide { width: 43%; margin-right: 16px; } }
        @media (min-width: 768px) { .js-carousel-categories:not(.swiper-initialized) .swiper-slide { width: 31%; margin-right: 20px; } }
        @media (min-width: 1024px) { .js-carousel-categories:not(.swiper-initialized) .swiper-slide { width: 23.5%; margin-right: 24px; } }
    </style>
@endsection

@section('js')
    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof Swiper === 'undefined') {
                return;
            }

            // Pas d'autoplay : le défilement reste à la main du visiteur.
            document.querySelectorAll('[class*="js-carousel-"]').forEach((node) => {
                const uid = (node.className.match(/js-carousel-([\w-]+)/) || [])[1];

                if (!uid) {
                    return;
                }

                let surcharge = {};

                try {
                    surcharge = JSON.parse(node.dataset.swiper || '{}');
                } catch (e) {
                    surcharge = {};
                }

                new Swiper(node, {
                    slidesPerView: 2,
                    spaceBetween: 12,
                    breakpoints: {
                        640: { slidesPerView: 2, spaceBetween: 16 },
                        768: { slidesPerView: 3, spaceBetween: 20 },
                        1024: { slidesPerView: 4, spaceBetween: 24 },
                    },
                    ...surcharge,
                    grabCursor: true,
                    watchOverflow: true,
                    a11y: {
                        prevSlideMessage: node.dataset.prevLabel || 'Produits précédents',
                        nextSlideMessage: node.dataset.nextLabel || 'Produits suivants',
                    },
                    navigation: {
                        prevEl: `.js-prev-${uid}`,
                        nextEl: `.js-next-${uid}`,
                    },
                });
            });
        });
    </script>
@endsection
