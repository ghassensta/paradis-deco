@extends('front-office.layouts.app')

@php
    $variants = $product->storefrontVariants();
    // Variante présélectionnée : la première disponible, pour que le prix et
    // l'image affichés correspondent à ce qui part au panier dès le chargement.
    $selectedVariant = collect($variants)->first(fn ($v) => $v['stock'] > 0) ?? ($variants[0] ?? null);
    $displayPrice = $selectedVariant['price'] ?? $product->price;
    $displayStock = $selectedVariant['stock'] ?? $product->stock;
    $displayImage = $selectedVariant['image'] ?? $product->cover_url;
@endphp
@section('description', $product->seo_description)
@section('title', $product->seo_title)
@section('meta')
    <meta name="robots" content="index,follow,max-snippet:-1,max-image-preview:large,max-video-preview:-1">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="x-default">

    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="product:availability" content="{{ $product->stock > 0 ? 'in stock' : 'out of stock' }}">
    <meta property="product:price:amount" content="{{ number_format($product->price, 2) }}">
    <meta property="product:price:currency" content="TND">
    @php
        // Données structurées construites via json_encode : échappement garanti,
        // aucune clé inventée, et les champs absents sont simplement omis.
        $schemaImages = collect([$product->image_avant])
            ->merge($images)
            ->filter()
            ->map(fn ($path) => \App\Models\Product::mediaUrl($path))
            ->values();

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            // Priorité : résumé dédié, sinon description longue. RichText::toText
            // nettoie le HTML avant extraction : aucun balisage ni code résiduel.
            'description' => Str::limit(
                \App\Support\RichText::toText($product->description_courte ?: $product->description ?: $product->name),
                300
            ),
            'sku' => $product->sku ?: (string) $product->id,
            'brand' => ['@type' => 'Brand', 'name' => \App\Models\Product::siteName()],
            'url' => route('preview-article', $product->slug),
            'offers' => [
                '@type' => 'Offer',
                'url' => route('preview-article', $product->slug),
                'priceCurrency' => 'TND',
                'price' => number_format((float) $product->price, 2, '.', ''),
                'availability' => $product->stock > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ],
        ];

        // Une offre par variante : prix et disponibilité réels de chaque option.
        if ($variants !== []) {
            $productSchema['offers'] = collect($variants)->map(fn ($variant) => [
                '@type' => 'Offer',
                'name' => $variant['label'],
                'url' => route('preview-article', ['slug' => $product->slug, 'variant' => $variant['id']]),
                'image' => $variant['image'],
                'priceCurrency' => 'TND',
                'price' => number_format($variant['price'], 2, '.', ''),
                'availability' => $variant['stock'] > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ])->all();
        }

        if ($schemaImages->isNotEmpty()) {
            $productSchema['image'] = $schemaImages->all();
        }

        // Aucune note n'est déclarée tant qu'aucun avis approuvé n'existe.
        if ($totalReviews > 0) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => number_format((float) $averageRating, 1, '.', ''),
                'reviewCount' => $totalReviews,
            ];
        }
    @endphp
    <script type="application/ld+json">
    {!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>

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


@endsection
@section('og_image', $product->cover_url)

@section('content')
    @php
        // Galerie : visuel principal puis photos complémentaires, sans doublon.
        $gallery = collect([$product->image_avant])
            ->merge($product->images)
            ->filter()
            ->map(fn ($path) => \App\Models\Product::mediaUrl($path))
            ->filter()
            ->unique()
            ->values();

        if ($gallery->isEmpty()) {
            $gallery = collect([$product->cover_url]);
        }

        $shippingFee = (float) ($config->shipping_cost ?? 0);
        $freeFrom = (float) ($config->free_shipping_threshold ?? 0);
        $deliveryDays = (int) ($config->delivery_estimate_days ?? 0);
        $dt = fn ($v) => number_format($v, fmod($v, 1) ? 2 : 0, ',', ' ') . ' DT';
        $whatsapp = $config->whatsapp_number ? preg_replace('/\D/', '', $config->whatsapp_number) : null;
        $governorates = \App\Http\Controllers\CheckoutController::GOVERNORATES;
        $productUrl = route('preview-article', $product->slug);
        // Récapitulatif initial rendu côté serveur (même règle que le panier) :
        // aucun « — » affiché le temps que le JavaScript se charge.
        $initialShipping = $freeFrom > 0 && $displayPrice >= $freeFrom ? 0 : $shippingFee;
    @endphp

    {{-- Fil d'Ariane --}}
    <nav class="border-b border-black/5 bg-cream" aria-label="Fil d'Ariane">
        <div class="container mx-auto px-5 py-3.5 sm:px-6">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-gray-500">
                @foreach ($breadcrumbs as $crumb)
                    @unless ($loop->first)
                        <li class="text-gray-300" aria-hidden="true">/</li>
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
        </div>
    </nav>

    <main class="pb-24 lg:pb-0">
        {{-- ===================== FICHE PRODUIT ===================== --}}
        <section class="container mx-auto px-5 py-8 sm:px-6 md:py-12">
            <div class="grid gap-8 lg:grid-cols-12 lg:gap-14">

                {{-- Galerie --}}
                <div class="lg:col-span-7">
                    <div class="lg:sticky lg:top-28 lg:flex lg:gap-4">
                        {{-- Miniatures : verticales sur desktop, en ligne sur mobile --}}
                        @if ($gallery->count() > 1)
                            <div class="order-2 mt-3 flex gap-3 overflow-x-auto pb-1 scrollbar-hide lg:order-1 lg:mt-0 lg:max-h-[640px] lg:w-20 lg:flex-col lg:overflow-y-auto">
                                @foreach ($gallery as $index => $image)
                                    <button type="button" data-thumb="{{ $index }}"
                                            class="thumb h-20 w-20 shrink-0 overflow-hidden rounded-lg border-2 transition-colors {{ $loop->first ? 'border-ink' : 'border-transparent hover:border-black/20' }}"
                                            aria-label="Voir l'image {{ $index + 1 }}">
                                        <img src="{{ $image }}" alt="{{ $product->name }} - image {{ $index + 1 }}" loading="lazy"
                                             width="80" height="80" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="group relative order-1 flex-1 overflow-hidden rounded-2xl bg-cream lg:order-2">
                            <img id="mainImage" src="{{ $displayImage }}"
                                 alt="{{ $product->name }} - image principale"
                                 width="900" height="900" fetchpriority="high" decoding="async"
                                 class="main-image aspect-square w-full object-cover" />

                            @if ($product->created_at && $product->created_at->diffInDays(now()) < 10)
                                <span class="absolute left-4 top-4 rounded-full bg-gold px-3 py-1 text-xs font-medium text-white">Nouveauté</span>
                            @endif

                            @if ($gallery->count() > 1)
                                <button id="prevImage" type="button"
                                        class="gallery-nav absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-ink shadow-md transition-opacity lg:opacity-0 lg:group-hover:opacity-100 focus:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold"
                                        aria-label="Image précédente">
                                    <i class="fas fa-chevron-left text-sm" aria-hidden="true"></i>
                                </button>
                                <button id="nextImage" type="button"
                                        class="gallery-nav absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-ink shadow-md transition-opacity lg:opacity-0 lg:group-hover:opacity-100 focus:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold"
                                        aria-label="Image suivante">
                                    <i class="fas fa-chevron-right text-sm" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Informations + commande --}}
                <div class="lg:col-span-5">
                    @if ($primaryCategory)
                        <a href="{{ $primaryCategory->url }}" class="text-sm font-medium text-gold-dark hover:text-ink">{{ $primaryCategory->name }}</a>
                    @endif

                    <h1 class="mt-2 text-2xl font-bold leading-snug tracking-tight text-ink md:text-3xl">
                        {{ $product->name }}
                    </h1>

                    {{-- Note + stock --}}
                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px]">
                        @if ($totalReviews > 0)
                            <a href="#reviews" class="flex items-center gap-1.5 text-gray-600 hover:text-ink">
                                <span class="text-gold" aria-hidden="true">
                                    @for ($i = 1; $i <= 5; $i++){{ $i <= round($averageRating) ? '★' : '☆' }}@endfor
                                </span>
                                <span>{{ number_format($averageRating, 1, ',', ' ') }} · {{ $totalReviews }} avis</span>
                            </a>
                        @endif
                        <span id="stockInStock" class="{{ $displayStock > 0 ? 'flex' : 'hidden' }} items-center gap-1.5 text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span> En stock, prêt à être expédié
                        </span>
                        <span id="stockOut" class="{{ $displayStock > 0 ? 'hidden' : 'flex' }} items-center gap-1.5 text-red-600">
                            <span class="h-2 w-2 rounded-full bg-red-500" aria-hidden="true"></span> Rupture de stock
                        </span>
                    </div>

                    {{-- Prix --}}
                    <div class="mt-6 flex items-baseline gap-3">
                        <p class="text-3xl font-semibold tracking-tight text-ink">
                            <span id="productPrice">{{ number_format($displayPrice, 2) }}</span> <span class="text-xl">DT</span>
                        </p>
                    </div>
                    <p class="mt-1 text-[13px] text-gray-600">
                        @if ($shippingFee > 0)
                            + {{ $dt($shippingFee) }} de livraison
                            @if ($freeFrom > 0)
                                · <strong class="font-medium text-ink">offerte dès {{ $dt($freeFrom) }}</strong>
                            @endif
                        @else
                            <strong class="font-medium text-ink">Livraison offerte</strong>
                        @endif
                    </p>

                    @if (filled($product->short_description))
                        <p class="mt-5 text-[15px] leading-relaxed text-gray-600">{{ $product->short_description }}</p>
                    @endif

                    {{-- Variantes --}}
                    @if ($variants !== [])
                        <div id="variantPicker" class="mt-7 space-y-5">
                            @foreach (['type' => 'Type', 'size' => 'Taille'] as $axis => $axisLabel)
                                @php $axisValues = collect($variants)->pluck($axis)->filter()->unique()->values(); @endphp
                                @if ($axisValues->isNotEmpty())
                                    <fieldset>
                                        <legend class="mb-2.5 text-[13px] text-gray-600">
                                            {{ $axisLabel }} :
                                            <span class="font-medium text-ink" data-axis-selected="{{ $axis }}">{{ $selectedVariant[$axis] }}</span>
                                        </legend>
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($axisValues as $value)
                                                <button type="button" data-axis="{{ $axis }}" data-value="{{ $value }}"
                                                        aria-pressed="{{ $selectedVariant[$axis] === $value ? 'true' : 'false' }}"
                                                        class="variant-option min-w-[3rem] rounded-lg border px-4 py-2 text-[13px] font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                                                    {{ $value }}
                                                </button>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- ===================== COMMANDE EXPRESS =====================
                         Même point d'entrée que la page panier (/order/submit) :
                         validation, stock, prix et frais restent calculés par le
                         serveur. Seul le panier envoyé change : ce produit seul. --}}
                    <div id="commande-express" class="mt-8 scroll-mt-28 overflow-hidden rounded-2xl border border-gold/40 bg-white shadow-[0_12px_40px_-16px_rgba(168,132,47,0.35)]">
                        <div class="border-b border-gold/20 bg-gold-soft/60 px-5 py-4 md:px-6">
                            <p class="font-semibold flex items-center gap-2 text-2xl text-ink">
                                Commande express
                            </p>
                            <p class="mt-1 text-[13px] leading-snug text-gray-600">
                                Remplissez le formulaire, nous vous appelons pour confirmer. Paiement à la livraison.
                            </p>
                        </div>

                        <form id="expressForm" class="space-y-4 p-5 md:p-6" novalidate>
                            {{-- Quantité --}}
                            <div class="flex items-center justify-between">
                                <span class="text-[13px] font-medium text-ink">Quantité</span>
                                <div class="flex items-center rounded-lg border border-black/10">
                                    <button type="button"
                                            class="js-quantity-button flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:text-ink {{ $displayStock == 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                                            onclick="changeQuantity(-1)"
                                            aria-label="Diminuer la quantité" {{ $displayStock == 0 ? 'disabled' : '' }}>
                                        <i class="fas fa-minus text-xs" aria-hidden="true"></i>
                                    </button>
                                    <span id="quantity" class="w-8 text-center text-[15px] font-medium" aria-live="polite">1</span>
                                    <button type="button"
                                            class="js-quantity-button flex h-10 w-10 items-center justify-center rounded-full text-gray-600 hover:text-ink {{ $displayStock == 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                                            onclick="changeQuantity(1)"
                                            aria-label="Augmenter la quantité" {{ $displayStock == 0 ? 'disabled' : '' }}>
                                        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="mb-1 block text-[12px] font-medium text-gray-600">Nom et prénom <span class="text-red-500">*</span></span>
                                    <span class="relative block">
                                        <input type="text" name="full_name" required autocomplete="name" maxlength="100"
                                               class="express-input" placeholder="Votre nom">
                                    </span>
                                </label>
                                <label class="block">
                                    <span class="mb-1 block text-[12px] font-medium text-gray-600">Téléphone <span class="text-red-500">*</span></span>
                                    <span class="relative block">
                                        <input type="tel" name="phone" required autocomplete="tel" inputmode="tel"
                                               class="express-input" placeholder="20 123 456">
                                    </span>
                                </label>
                            </div>

                            <label class="block">
                                <span class="mb-1 block text-[12px] font-medium text-gray-600">Gouvernorat <span class="text-red-500">*</span></span>
                                <span class="relative block">
                                    <select name="city" required class="express-input appearance-none bg-[url('data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 20 20%22 fill=%22%239ca3af%22><path d=%22M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z%22/></svg>')] bg-[length:18px] bg-[right_12px_center] bg-no-repeat">
                                        <option value="">Choisir votre gouvernorat</option>
                                        @foreach ($governorates as $gov)
                                            <option value="{{ $gov }}">{{ $gov }}</option>
                                        @endforeach
                                    </select>
                                </span>
                            </label>

                            <label class="block">
                                <span class="mb-1 block text-[12px] font-medium text-gray-600">Adresse de livraison <span class="text-red-500">*</span></span>
                                <span class="relative block">
                                    <input type="text" name="address" required autocomplete="street-address" maxlength="255"
                                           class="express-input" placeholder="Rue, ville, code postal">
                                </span>
                            </label>

                            {{-- Récapitulatif : même règle de livraison que le panier et le serveur. --}}
                            <dl class="space-y-2 rounded-xl bg-cream p-4 text-[14px]">
                                <div class="flex justify-between text-gray-600">
                                    <dt>Total produit</dt>
                                    <dd id="expressSubtotal" class="font-medium text-ink">{{ number_format($displayPrice, 2, '.', '') }} DT</dd>
                                </div>
                                <div class="flex justify-between text-gray-600">
                                    <dt>Livraison</dt>
                                    <dd id="expressShipping" class="font-medium text-ink">{{ $initialShipping > 0 ? number_format($initialShipping, 2, '.', '') . ' DT' : 'Offerte' }}</dd>
                                </div>
                                <div class="flex items-baseline justify-between border-t border-black/10 pt-2">
                                    <dt class="font-semibold text-ink">Total commande</dt>
                                    <dd id="expressTotal" class="text-xl font-semibold text-ink">{{ number_format($displayPrice + $initialShipping, 2, '.', '') }} DT</dd>
                                </div>
                            </dl>

                            <p id="expressError" class="hidden rounded-lg bg-red-50 px-4 py-3 text-[13px] text-red-700" role="alert"></p>

                            <button type="submit" id="expressSubmit"
                                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-gold px-6 py-4 text-[15px] font-semibold text-white shadow-md transition-colors hover:bg-[#cba640] disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2"
                                    {{ $displayStock == 0 ? 'disabled' : '' }}>
                                <svg id="expressSpinner" class="hidden h-5 w-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8h8a8 8 0 01-8 8 8 8 0 01-8-8z"></path>
                                </svg>
                                <span>Confirmer la commande</span>
                            </button>

                            @if ($whatsapp)
                                <a id="expressWhatsapp" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"
                                   class="flex w-full items-center justify-center gap-2 rounded-lg border border-[#25D366] px-6 py-3.5 text-[14px] font-medium text-[#128C7E] transition-colors hover:bg-[#25D366] hover:text-white">
                                    <i class="fab fa-whatsapp text-lg" aria-hidden="true"></i> Commander sur WhatsApp
                                </a>
                            @endif

                            <ul class="grid grid-cols-1 gap-2 pt-1 text-[12px] text-gray-600 sm:grid-cols-2">
                                <li class="flex items-center gap-2">Livraison partout en Tunisie{{ $deliveryDays > 0 ? ' (' . $deliveryDays . ' j)' : '' }}</li>
                                <li class="flex items-center gap-2">Paiement à la livraison</li>
                                <li class="flex items-center gap-2">Confirmation par téléphone</li>
                                <li class="flex items-center gap-2">Sans création de compte</li>
                            </ul>
                        </form>

                        {{-- Confirmation : remplace le formulaire après succès. --}}
                        <div id="expressConfirmation" class="hidden p-6 text-center md:p-8" role="status">
                            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-2xl text-emerald-600">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                            </span>
                            <p class="font-semibold mt-4 text-2xl text-ink">Merci, votre commande est enregistrée !</p>
                            <p class="mt-2 text-[14px] text-gray-600">
                                Référence : <strong id="expressReference" class="text-ink"></strong><br>
                                Nous vous appelons très vite pour confirmer la livraison.
                            </p>
                            <a href="{{ route('allproduits') }}" class="link-arrow mt-5">Continuer mes achats <span aria-hidden="true">&rarr;</span></a>
                        </div>
                    </div>

                    {{-- Ajout au panier : pour commander plusieurs produits ensemble. --}}
                    <button id="addToCartButton" type="button"
                            class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg border border-gold px-6 py-3.5 text-[14px] font-semibold text-gold-dark transition-colors hover:bg-gold hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold {{ $displayStock == 0 ? 'opacity-50 cursor-not-allowed' : '' }}"
                            data-id="{{ $product->id }}" data-name="{{ $product->name }}"
                            data-price="{{ $displayPrice }}"
                            data-image="{{ $displayImage }}"
                            data-stock="{{ $displayStock }}" data-quantity="1"
                            data-variant-id="{{ $selectedVariant['id'] ?? '' }}"
                            data-variant-label="{{ $selectedVariant['label'] ?? '' }}"
                            onclick="addToCart(this)"
                            aria-label="Ajouter {{ $product->name }} au panier"
                            {{ $displayStock == 0 ? 'disabled' : '' }}>
Ajouter au panier
                        <svg class="hidden h-5 w-5 animate-spin" id="addToCartSpinner" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8h8a8 8 0 01-8 8 8 8 0 01-8-8z"></path>
                        </svg>
                    </button>
                    <p class="mt-2 text-center text-[12px] text-gray-500">Vous pouvez aussi ajouter plusieurs articles au panier et commander en une fois.</p>

                    {{-- Partage --}}
                    <div class="mt-6 flex items-center gap-3 border-t border-black/5 pt-5 text-[13px] text-gray-500">
                        <span>Partager :</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($productUrl) }}" target="_blank" rel="noopener noreferrer"
                           class="flex h-9 w-9 items-center justify-center rounded-full border border-black/10 transition-colors hover:border-ink hover:text-ink" aria-label="Partager sur Facebook">
                            <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        </a>
                        <a href="https://wa.me/?text={{ rawurlencode($product->name . ' — ' . $productUrl) }}" target="_blank" rel="noopener noreferrer"
                           class="flex h-9 w-9 items-center justify-center rounded-full border border-black/10 transition-colors hover:border-ink hover:text-ink" aria-label="Partager sur WhatsApp">
                            <i class="fab fa-whatsapp" aria-hidden="true"></i>
                        </a>
                        <a href="https://pinterest.com/pin/create/button/?url={{ urlencode($productUrl) }}&media={{ urlencode($product->cover_url) }}&description={{ urlencode($product->name) }}" target="_blank" rel="noopener noreferrer"
                           class="flex h-9 w-9 items-center justify-center rounded-full border border-black/10 transition-colors hover:border-ink hover:text-ink" aria-label="Partager sur Pinterest">
                            <i class="fab fa-pinterest-p" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===================== DESCRIPTION + INFOS ===================== --}}
        <section class="border-t border-black/5 bg-cream py-14 md:py-20">
            <div class="container mx-auto grid gap-10 px-5 sm:px-6 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-7">
                    @if ($product->hasDistinctLongDescription())
                        <h2 id="description-produit" class="section-title">{{ $product->name }}</h2>
                        {{-- HTML déjà nettoyé par App\Support\RichText (liste blanche
                             de balises, aucun script ni attribut d'événement). --}}
                        <div class="product-description mt-8 max-w-none text-[15px] text-gray-700">
                            {!! $product->safe_description !!}
                        </div>
                    @else
                        <h2 id="description-produit" class="section-title">{{ $product->name }}</h2>
                        <p class="mt-6 text-[15px] leading-relaxed text-gray-700">{{ $product->short_description }}</p>
                    @endif

                    @if ($primaryCategory)
                        <p class="mt-8 text-[14px] text-gray-500">
                            Retrouvez ce produit dans la collection
                            <a href="{{ $primaryCategory->url }}" class="text-gold-dark underline underline-offset-2 hover:text-ink">{{ $primaryCategory->name }}</a>@if ($primaryCategory->parent),
                                rayon <a href="{{ $primaryCategory->parent->url }}" class="text-gold-dark underline underline-offset-2 hover:text-ink">{{ $primaryCategory->parent->name }}</a>@endif.
                        </p>
                    @endif
                </div>

                <aside class="lg:col-span-5">
                    <div class="rounded-2xl bg-white p-6 md:p-8">
                        <h2 class="font-semibold text-2xl text-ink">Livraison & paiement</h2>
                        <dl class="mt-5 divide-y divide-black/5 text-[14px]">
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-gray-500">Livraison</dt>
                                <dd class="text-right font-medium text-ink">Partout en Tunisie{{ $deliveryDays > 0 ? ', sous ' . $deliveryDays . ' jour(s) environ' : '' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-gray-500">Frais</dt>
                                <dd class="text-right font-medium text-ink">
                                    {{ $shippingFee > 0 ? $dt($shippingFee) : 'Offerts' }}{{ $shippingFee > 0 && $freeFrom > 0 ? ' · offerts dès ' . $dt($freeFrom) : '' }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4 py-3">
                                <dt class="text-gray-500">Paiement</dt>
                                <dd class="text-right font-medium text-ink">À la livraison</dd>
                            </div>
                            @if ($config->city)
                                <div class="flex justify-between gap-4 py-3">
                                    <dt class="text-gray-500">Expédition</dt>
                                    <dd class="text-right font-medium text-ink">Depuis {{ $config->city }}</dd>
                                </div>
                            @endif
                            @if ($product->sku)
                                <div class="flex justify-between gap-4 py-3">
                                    <dt class="text-gray-500">Référence</dt>
                                    <dd class="text-right font-medium text-ink">{{ $product->sku }}</dd>
                                </div>
                            @endif
                        </dl>
                        <a href="{{ route('faq') }}#livraison" class="link-arrow mt-6">En savoir plus <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </aside>
            </div>
        </section>

        <div class="container mx-auto max-w-4xl px-5 sm:px-6">
            @include('front-office.partials.faq', [
                'faqs' => $productFaqs,
                'heading' => 'Questions fréquentes sur ' . $product->name,
                'uid' => 'faq-produit',
            ])
        </div>

        {{-- ===================== AVIS CLIENTS ===================== --}}
        <section id="reviews" class="container mx-auto scroll-mt-28 px-5 py-14 sm:px-6 md:py-20">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-16">
                <div class="lg:col-span-4">
                    <h2 class="section-title">Ce qu'en pensent nos clients</h2>

                    <div class="mt-6 flex items-end gap-3">
                        <span class="text-5xl font-bold leading-none text-ink">{{ number_format($averageRating, 1, ',', ' ') }}</span>
                        <div class="pb-1">
                            <p class="text-gold" aria-hidden="true">@for ($i = 1; $i <= 5; $i++){{ $i <= round($averageRating) ? '★' : '☆' }}@endfor</p>
                            <p class="text-[13px] text-gray-500">{{ $totalReviews }} avis</p>
                        </div>
                    </div>

                    <ul class="mt-5 space-y-1.5">
                        @foreach ([5, 4, 3, 2, 1] as $rating)
                            <li class="flex items-center gap-3 text-[12px] text-gray-600">
                                <span class="w-6">{{ $rating }} ★</span>
                                <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-black/5">
                                    <span class="block h-full rounded-full bg-gold" style="width: {{ $ratingDistribution[$rating] }}%"></span>
                                </span>
                                <span class="w-9 text-right">{{ number_format($ratingDistribution[$rating], 0) }}%</span>
                            </li>
                        @endforeach
                    </ul>

                    <button id="writeReviewBtn" type="button" class="btn-primary mt-7" aria-label="Écrire un avis">
Écrire un avis
                    </button>
                </div>

                <div class="lg:col-span-8">
                    <div id="reviewForm" class="mb-8 hidden rounded-2xl bg-cream p-6 md:p-8">
                        <h3 class="font-semibold text-2xl text-ink">Votre avis</h3>
                        <form id="reviewFormSubmit" class="mt-5 space-y-4">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <div>
                                <span class="mb-2 block text-[12px] font-medium text-gray-600">Votre note</span>
                                <div class="flex gap-1" role="radiogroup" aria-label="Note du produit">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <button type="button" class="star-btn text-gray-300 hover:text-gold focus:outline-none"
                                                data-rating="{{ $i }}" aria-label="{{ $i }} étoile{{ $i > 1 ? 's' : '' }}">
                                            <i class="fas fa-star text-2xl"></i>
                                        </button>
                                    @endfor
                                </div>
                                <input type="hidden" id="rating" name="rating" required>
                                <p id="ratingError" class="mt-1 hidden text-sm text-red-500">Veuillez sélectionner une note.</p>
                            </div>
                            <div>
                                <label for="comment" class="mb-1 block text-[12px] font-medium text-gray-600">Votre commentaire</label>
                                <textarea id="comment" name="comment" rows="4" class="express-input"
                                          placeholder="Décrivez votre expérience avec ce produit..." required></textarea>
                                <p id="commentError" class="mt-1 hidden text-sm text-red-500">Veuillez entrer un commentaire.</p>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="name" class="mb-1 block text-[12px] font-medium text-gray-600">Votre nom (optionnel)</label>
                                    <input type="text" id="name" name="name" class="express-input" placeholder="Votre nom">
                                </div>
                                <div>
                                    <label for="location" class="mb-1 block text-[12px] font-medium text-gray-600">Votre ville (optionnel)</label>
                                    <input type="text" id="location" name="location" class="express-input" placeholder="Votre ville">
                                </div>
                            </div>
                            <div class="flex gap-3">
                                <button type="submit" class="btn-primary">Publier l'avis</button>
                                <button type="button" id="cancelReview" class="btn-outline text-ink hover:bg-ink hover:text-white">Annuler</button>
                            </div>
                        </form>
                        <div id="successMessage" class="mt-4 hidden text-sm text-emerald-700">
                            Merci pour votre avis ! Il sera affiché après modération.
                        </div>
                        <div id="errorMessage" class="mt-4 hidden text-sm text-red-600"></div>
                    </div>

                    <div class="divide-y divide-black/5 border-y border-black/5">
                        @forelse ($reviews as $review)
                            <article class="py-6">
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3">
                                        <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-gold-soft text-xs font-semibold text-gold-dark">
                                            {{ Str::of($review->name ?: 'Client')->explode(' ')->filter()->take(2)->map(fn ($p) => Str::upper(Str::substr($p, 0, 1)))->implode('') }}
                                        </span>
                                        <div>
                                            <p class="text-[14px] font-medium text-ink">{{ $review->name ?: 'Client' }}{{ $review->location ? ', ' . $review->location : '' }}</p>
                                            <p class="text-[13px] text-gold" aria-label="Note : {{ $review->rating }} sur 5">
                                                @for ($i = 1; $i <= 5; $i++)<span aria-hidden="true" class="{{ $i <= $review->rating ? '' : 'text-gray-300' }}">★</span>@endfor
                                            </p>
                                        </div>
                                    </div>
                                    <span class="text-[12px] text-gray-400">{{ $review->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="mt-3 text-[15px] leading-relaxed text-gray-700">{{ $review->comment }}</p>
                            </article>
                        @empty
                            <p class="py-10 text-center text-[15px] text-gray-500">
                                Aucun avis pour ce produit pour le moment. Soyez le premier à donner le vôtre !
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- ===================== PRODUITS SIMILAIRES ===================== --}}
        @php $related = $similarProducts->where('is_active', true)->take(4); @endphp
        @if ($related->isNotEmpty())
            <section class="border-t border-black/5 bg-cream py-14 md:py-20" aria-labelledby="similaires-title">
                <div class="container mx-auto px-5 sm:px-6">
                    <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2 id="similaires-title" class="section-title">Vous aimerez aussi</h2>
                        </div>
                        @if ($primaryCategory)
                            <a href="{{ $primaryCategory->url }}" class="link-arrow">Toute la collection <span aria-hidden="true">&rarr;</span></a>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-10 sm:gap-x-5 lg:grid-cols-4">
                        @foreach ($related as $item)
                            @include('front-office.partials.product-card', ['product' => $item])
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <div class="container mx-auto px-5 pb-10 sm:px-6">
            @include('front-office.partials.explore-links', ['heading' => 'Idées et collections à découvrir'])
        </div>
    </main>

    {{-- ===================== BARRE COMMANDE MOBILE =====================
         Visible tant que le formulaire express n'est pas à l'écran. --}}
    <div id="stickyOrderBar"
         class="fixed inset-x-0 bottom-0 z-30 translate-y-full border-t border-black/10 bg-white/95 px-4 py-3 shadow-[0_-8px_24px_rgba(0,0,0,0.08)] backdrop-blur transition-transform duration-300 lg:hidden">
        <div class="flex items-center gap-3">
            <img src="{{ $displayImage }}" alt="" width="44" height="44" class="h-11 w-11 shrink-0 rounded-lg object-cover" id="stickyImage">
            <div class="min-w-0 flex-1">
                <p class="truncate text-[13px] font-medium text-ink">{{ $product->name }}</p>
                <p class="text-[14px] font-semibold text-ink"><span id="stickyPrice">{{ number_format($displayPrice, 2) }}</span> DT</p>
            </div>
            <a href="#commande-express" class="shrink-0 rounded-lg bg-gold px-5 py-3 text-[13px] font-semibold text-white">
                Commander
            </a>
        </div>
    </div>
@endsection

@section('css')
    <style>
        /* Mise en forme du contenu éditorial de la description longue. */
        .product-description { line-height: 1.8; overflow-wrap: anywhere; }
        .product-description > *:first-child { margin-top: 0; }
        .product-description p { margin: 0 0 1rem; }
        .product-description h2 { font-size: 1.25rem; font-weight: 600; color: #1c1b19; margin: 2rem 0 .75rem; }
        .product-description h3 { font-size: 1.05rem; font-weight: 600; color: #1c1b19; margin: 1.5rem 0 .5rem; }
        .product-description ul,
        .product-description ol { margin: 0 0 1rem; padding-left: 1.5rem; }
        .product-description ul { list-style: disc; }
        .product-description ol { list-style: decimal; }
        .product-description li { margin-bottom: .35rem; }
        .product-description li::marker { color: #dfb54e; }
        .product-description a { color: #a8842f; text-decoration: underline; text-underline-offset: 2px; }
        .product-description a:hover { color: #1c1b19; }
        .product-description strong { font-weight: 600; color: #1c1b19; }
        .product-description blockquote {
            margin: 1.25rem 0; padding: .5rem 0 .5rem 1rem;
            border-left: 3px solid #dfb54e; color: #4b5563; font-style: italic;
        }

        /* Champs du formulaire express (icône à gauche). */
        .express-input {
            display: block; width: 100%;
            border: 1px solid rgba(0,0,0,.12); border-radius: .5rem;
            background-color: #fff;
            padding: .8rem 1rem;
            font-size: 15px; color: #1c1b19;
            transition: border-color .2s, box-shadow .2s;
        }
        .express-input::placeholder { color: #9ca3af; }
        .express-input:focus { outline: none; border-color: #dfb54e; box-shadow: 0 0 0 3px rgba(223,181,78,.2); }
        .express-input.is-invalid { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,.12); }

        /* Variantes : état sélectionné / disponible. */
        .variant-option { border-color: rgba(0,0,0,.12); color: #1c1b19; background: #fff; }
        .variant-option:hover { border-color: #dfb54e; }
        .variant-option[aria-pressed="true"] { border-color: #dfb54e; background: #fdf5e6; color: #8a6a1f; }

        .main-image { transition: opacity .3s ease; }
        .main-image.fade-out { opacity: 0; }
        .main-image.fade-in { opacity: 1; }

        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }

        button.loading #addToCartSpinner { display: inline-block; }

        /* Le bouton WhatsApp flottant remonte au-dessus de la barre de commande mobile. */
        @media (max-width: 1023px) { .wa-float { bottom: 6rem !important; } }
    </style>
@endsection

@section('js')
    <script>
        // ViewContent : consultation réelle d'une fiche, données du produit.
        window.paradisTrack && window.paradisTrack('ViewContent', {
            // Même identifiant que AddToCart et Purchase : Meta relie ainsi les évènements.
            content_ids: [@json((string) $product->id)],
            content_name: @json($product->name),
            content_type: 'product',
            value: {{ (float) $product->price }},
            currency: @json($config->currency ?: 'TND')
        });
    </script>

    @include('front-office.partials.faq-js')

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Gallery Management
            const mainImage = document.getElementById('mainImage');
            const thumbnails = document.querySelectorAll('[data-thumb]');
            const prevButton = document.getElementById('prevImage');
            const nextButton = document.getElementById('nextImage');
            let currentIndex = 0;
            const images = Array.from(thumbnails).map(btn => btn.querySelector('img').src);

            images.forEach(src => {
                const img = new Image();
                img.src = src;
            });

            const changeImage = (index) => {
                if (!images.length) return;
                if (index < 0) index = images.length - 1;
                if (index >= images.length) index = 0;
                mainImage.classList.add('fade-out');
                setTimeout(() => {
                    mainImage.src = images[index];
                    mainImage.classList.remove('fade-out');
                    mainImage.classList.add('fade-in');
                    thumbnails.forEach(thumb => {
                        thumb.classList.remove('border-ink');
                        thumb.classList.add('border-transparent');
                    });
                    thumbnails[index].classList.add('border-ink');
                    thumbnails[index].classList.remove('border-transparent');
                    currentIndex = index;
                }, 200);
            };

            thumbnails.forEach((thumb, index) => {
                thumb.addEventListener('click', () => changeImage(index));
            });

            prevButton?.addEventListener('click', () => changeImage(currentIndex - 1));
            nextButton?.addEventListener('click', () => changeImage(currentIndex + 1));

            let touchStartX = 0;
            let touchEndX = 0;
            mainImage.parentElement.addEventListener('touchstart', (e) => {
                touchStartX = e.changedTouches[0].screenX;
            }, { passive: true });
            mainImage.parentElement.addEventListener('touchend', (e) => {
                touchEndX = e.changedTouches[0].screenX;
                if (touchStartX - touchEndX > 50) changeImage(currentIndex + 1);
                if (touchEndX - touchStartX > 50) changeImage(currentIndex - 1);
            });

            // Review Form Management
            const writeReviewBtn = document.getElementById('writeReviewBtn');
            const reviewForm = document.getElementById('reviewForm');
            const cancelReviewBtn = document.getElementById('cancelReview');
            const reviewFormSubmit = document.getElementById('reviewFormSubmit');
            const ratingButtons = document.querySelectorAll('.star-btn');
            const ratingInput = document.getElementById('rating');
            const ratingError = document.getElementById('ratingError');
            const commentError = document.getElementById('commentError');
            const successMessage = document.getElementById('successMessage');
            const errorMessage = document.getElementById('errorMessage');

            if (writeReviewBtn && reviewForm && cancelReviewBtn && reviewFormSubmit) {
                // Toggle review form visibility
                writeReviewBtn.addEventListener('click', function() {
                    reviewForm.classList.toggle('hidden');
                    if (!reviewForm.classList.contains('hidden')) {
                        reviewForm.scrollIntoView({ behavior: 'smooth' });
                    }
                });

                // Cancel review form
                cancelReviewBtn.addEventListener('click', function() {
                    reviewForm.classList.add('hidden');
                    reviewFormSubmit.reset();
                    ratingButtons.forEach(btn => btn.classList.remove('text-gold'));
                    ratingInput.value = '';
                    ratingError.classList.add('hidden');
                    commentError.classList.add('hidden');
                    successMessage.classList.add('hidden');
                    errorMessage.classList.add('hidden');
                });

                // Handle star rating selection
                ratingButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        const rating = this.getAttribute('data-rating');
                        ratingInput.value = rating;
                        ratingButtons.forEach(btn => {
                            btn.classList.toggle('text-gold', btn.getAttribute('data-rating') <= rating);
                            btn.classList.toggle('text-gray-300', btn.getAttribute('data-rating') > rating);
                        });
                        ratingError.classList.add('hidden');
                    });
                });

                // Handle form submission
                reviewFormSubmit.addEventListener('submit', function(e) {
                    e.preventDefault();

                    if (!ratingInput.value) {
                        ratingError.classList.remove('hidden');
                        return;
                    }

                    if (!document.getElementById('comment').value.trim()) {
                        commentError.classList.remove('hidden');
                        return;
                    }

                    const formData = new FormData(reviewFormSubmit);
                    formData.append('_token', '{{ csrf_token() }}');

                    fetch('{{ route('avis.storeReview') }}', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                successMessage.classList.remove('hidden');
                                errorMessage.classList.add('hidden');
                                reviewFormSubmit.reset();
                                ratingButtons.forEach(btn => btn.classList.remove('text-gold'));
                                ratingInput.value = '';
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Succès',
                                    text: data.message,
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#1c1b19'
                                });
                                setTimeout(() => {
                                    reviewForm.classList.add('hidden');
                                    successMessage.classList.add('hidden');
                                }, 2000);
                            } else {
                                errorMessage.classList.remove('hidden');
                                errorMessage.textContent = data.errors ? Object.values(data.errors).flat()
                                    .join(' ') : 'Une erreur est survenue.';
                                successMessage.classList.add('hidden');
                            }
                        })
                        .catch(error => {
                            console.error('Fetch error:', error);
                            errorMessage.classList.remove('hidden');
                            errorMessage.textContent =
                                'Une erreur est survenue lors de l\'envoi de l\'avis.';
                            successMessage.classList.add('hidden');
                        });
                });
            }

            /* ============ COMMANDE EXPRESS ============
               Le produit affiché (option et quantité comprises) est envoyé seul
               à /order/submit, exactement comme le panier de la page commande :
               le serveur revalide prix, stock et frais de livraison. */
            const SHIPPING_FEE = {{ json_encode((float) ($config->shipping_cost ?? 0), JSON_NUMERIC_CHECK) }};
            const FREE_SHIPPING_MIN = {{ json_encode((float) ($config->free_shipping_threshold ?? 0), JSON_NUMERIC_CHECK) }};
            const CURRENCY = @json($config->currency ?: 'TND');
            const WHATSAPP = @json($whatsapp);
            const PRODUCT_URL = @json($productUrl);
            const form = document.getElementById('expressForm');
            const addToCartButton = document.getElementById('addToCartButton');
            const fmt = v => `${Number(v).toFixed(2)} DT`;

            const expressItem = () => ({
                id: Number(addToCartButton.dataset.id),
                name: addToCartButton.dataset.name,
                price: Number(addToCartButton.dataset.price),
                image: addToCartButton.dataset.image,
                stock: Number(addToCartButton.dataset.stock),
                quantity: Math.max(1, Number(addToCartButton.dataset.quantity) || 1),
                variant_id: Number(addToCartButton.dataset.variantId) || null,
                variant_label: addToCartButton.dataset.variantLabel || ''
            });

            function updateExpressSummary() {
                const item = expressItem();
                const subtotal = item.price * item.quantity;
                // Même règle que le serveur : sans seuil configuré, les frais s'appliquent.
                const ship = FREE_SHIPPING_MIN > 0 && subtotal >= FREE_SHIPPING_MIN ? 0 : SHIPPING_FEE;

                document.getElementById('expressSubtotal').textContent = fmt(subtotal);
                document.getElementById('expressShipping').textContent = ship === 0 ? 'Offerte' : fmt(ship);
                document.getElementById('expressTotal').textContent = fmt(subtotal + ship);

                const wa = document.getElementById('expressWhatsapp');
                if (wa && WHATSAPP) {
                    const message = `Bonjour, je souhaite commander :\n• ${item.name}`
                        + (item.variant_label ? ` (${item.variant_label})` : '')
                        + `\n• Quantité : ${item.quantity}\n• Total produit : ${fmt(subtotal)}\n${PRODUCT_URL}`;
                    wa.href = `https://wa.me/${WHATSAPP}?text=${encodeURIComponent(message)}`;
                }
            }

            // Quantité et variantes. Le nom updateQuantity est réservé au panier
            // (layout) : le réutiliser ici cassait ses boutons + et −.
            const quantityDisplay = document.getElementById('quantity');
            const expressSubmit = document.getElementById('expressSubmit');

            const setQuantity = (quantity) => {
                quantityDisplay.textContent = quantity;
                addToCartButton.dataset.quantity = quantity;
                updateExpressSummary();
            };

            window.changeQuantity = (change) => {
                const stock = Number(addToCartButton.dataset.stock);
                const quantity = Number(quantityDisplay.textContent) + change;

                if (quantity < 1) {
                    showNotification('La quantité minimale est 1.');
                } else if (quantity > stock) {
                    showNotification('Stock maximum atteint.', 'error');
                } else {
                    setQuantity(quantity);
                }
            };

            const variantPicker = document.getElementById('variantPicker');

            if (variantPicker) {
                const variants = @json($variants);
                const options = variantPicker.querySelectorAll('.variant-option');
                const axes = ['type', 'size'].filter(axis => variants.some(v => v[axis]));
                let selected = variants.find(v => v.id === {{ $selectedVariant['id'] ?? 'null' }});

                variants.forEach(v => { new Image().src = v.image; });

                // Tout clic aboutit sur une combinaison réelle : on garde l'autre
                // axe s'il existe avec cette valeur, sinon on prend la meilleure.
                // Le barré des options s'appuie sur ce même résultat.
                const resolveVariant = (axis, value) => {
                    const otherAxis = axes.find(a => a !== axis);
                    const candidates = variants.filter(v => v[axis] === value);

                    return candidates.find(v => otherAxis && v[otherAxis] === selected[otherAxis])
                        ?? candidates.find(v => v.stock > 0)
                        ?? candidates[0];
                };

                const selectVariant = (variant) => {
                    selected = variant;

                    options.forEach(option => {
                        const axis = option.dataset.axis;
                        const isSelected = variant[axis] === option.dataset.value;
                        const inStock = resolveVariant(axis, option.dataset.value).stock > 0;

                        option.setAttribute('aria-pressed', isSelected);
                        option.classList.toggle('line-through', !inStock);
                        option.classList.toggle('opacity-50', !inStock);
                    });

                    axes.forEach(axis => {
                        variantPicker.querySelector(`[data-axis-selected="${axis}"]`).textContent = variant[axis];
                    });

                    const available = variant.stock > 0;
                    const priceText = variant.price
                        .toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    document.getElementById('productPrice').textContent = priceText;
                    document.getElementById('stickyPrice').textContent = priceText;
                    document.getElementById('stockInStock').classList.toggle('hidden', !available);
                    document.getElementById('stockInStock').classList.toggle('flex', available);
                    document.getElementById('stockOut').classList.toggle('hidden', available);
                    document.getElementById('stockOut').classList.toggle('flex', !available);
                    mainImage.src = variant.image;
                    document.getElementById('stickyImage').src = variant.image;

                    Object.assign(addToCartButton.dataset, {
                        price: variant.price,
                        image: variant.image,
                        stock: variant.stock,
                        variantId: variant.id,
                        variantLabel: variant.label,
                    });

                    [addToCartButton, expressSubmit, ...document.querySelectorAll('.js-quantity-button')].forEach(button => {
                        if (!button) return;
                        button.disabled = !available;
                        button.classList.toggle('opacity-50', !available);
                        button.classList.toggle('cursor-not-allowed', !available);
                    });

                    setQuantity(1);
                };

                options.forEach(option => option.addEventListener('click', () => {
                    selectVariant(resolveVariant(option.dataset.axis, option.dataset.value));
                }));

                // ?variant=ID : lien direct vers une option (données structurées).
                const requested = Number(new URLSearchParams(location.search).get('variant'));
                selectVariant(variants.find(v => v.id === requested) ?? selected);
            }

            updateExpressSummary();

            // Une tentative = une clé tant que le contenu ne change pas : un
            // double clic ou une réponse perdue ne crée pas deux commandes.
            const ATTEMPT_KEY = 'express_attempt';
            const checkoutKeyFor = item => {
                const signature = JSON.stringify([item.id, item.variant_id, item.quantity]);
                let attempt = null;
                try { attempt = JSON.parse(sessionStorage.getItem(ATTEMPT_KEY)); } catch (e) { attempt = null; }

                if (!attempt || attempt.signature !== signature) {
                    const key = crypto.randomUUID ? crypto.randomUUID()
                        : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
                    attempt = { key, signature };
                    try { sessionStorage.setItem(ATTEMPT_KEY, JSON.stringify(attempt)); } catch (e) {}
                }
                return attempt.key;
            };

            // Début de commande : émis une seule fois, au premier champ rempli.
            let checkoutTracked = false;
            form.addEventListener('focusin', () => {
                if (checkoutTracked) return;
                checkoutTracked = true;
                const item = expressItem();
                window.paradisTrack && window.paradisTrack('InitiateCheckout', {
                    content_ids: [String(item.id)],
                    content_type: 'product',
                    num_items: item.quantity,
                    value: Number((item.price * item.quantity).toFixed(3)),
                    currency: CURRENCY
                });
            });

            form.querySelectorAll('.express-input').forEach(input => {
                input.addEventListener('input', () => input.classList.remove('is-invalid'));
            });

            const errorBox = document.getElementById('expressError');
            const showExpressError = msg => {
                errorBox.textContent = msg;
                errorBox.classList.remove('hidden');
            };

            let submitting = false;
            form.addEventListener('submit', async e => {
                e.preventDefault();
                if (submitting) return;
                errorBox.classList.add('hidden');

                let firstInvalid = null;
                form.querySelectorAll('[required]').forEach(f => {
                    const empty = !f.value.trim();
                    f.classList.toggle('is-invalid', empty);
                    if (empty && !firstInvalid) firstInvalid = f;
                });
                if (firstInvalid) {
                    firstInvalid.focus();
                    showExpressError('Veuillez remplir tous les champs obligatoires.');
                    return;
                }

                const item = expressItem();
                if (item.stock <= 0) {
                    showExpressError('Ce produit est en rupture de stock.');
                    return;
                }

                const payload = Object.fromEntries(new FormData(form));
                const cart = [item];

                submitting = true;
                expressSubmit.disabled = true;
                document.getElementById('expressSpinner').classList.remove('hidden');

                try {
                    const res = await fetch(@json(route('order.submit')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ ...payload, cart, checkout_key: checkoutKeyFor(item) })
                    });

                    if (res.ok) {
                        const data = await res.json();
                        const reference = data.order_reference || null;

                        // Purchase : une seule fois par référence (même registre que la page commande).
                        const TRACKED_KEY = 'paradis_purchases';
                        let tracked = [];
                        try { tracked = JSON.parse(localStorage.getItem(TRACKED_KEY) || '[]'); } catch (e) { tracked = []; }

                        if (!reference || tracked.indexOf(reference) === -1) {
                            window.paradisTrack && window.paradisTrack('Purchase', {
                                order_id: reference,
                                content_ids: [String(item.id)],
                                content_type: 'product',
                                num_items: item.quantity,
                                value: Number((item.price * item.quantity).toFixed(3)),
                                currency: CURRENCY
                            }, reference ? `order-${reference}` : undefined);

                            if (reference) {
                                tracked.push(reference);
                                try { localStorage.setItem(TRACKED_KEY, JSON.stringify(tracked.slice(-20))); } catch (e) {}
                            }
                        }

                        try { sessionStorage.removeItem(ATTEMPT_KEY); } catch (e) {}
                        form.classList.add('hidden');
                        document.getElementById('expressReference').textContent = reference || '';
                        document.getElementById('expressConfirmation').classList.remove('hidden');
                        document.getElementById('commande-express').scrollIntoView({ behavior: 'smooth', block: 'center' });
                    } else if (res.status === 422) {
                        const errs = await res.json();
                        const fields = errs.errors || {};
                        Object.keys(fields).forEach(name => {
                            form.querySelector(`[name="${name}"]`)?.classList.add('is-invalid');
                        });
                        showExpressError(Object.values(fields).flat().join(' ') || errs.message || 'Vérifiez le formulaire.');
                    } else {
                        showExpressError('Erreur serveur. Réessayez ou commandez sur WhatsApp.');
                    }
                } catch (err) {
                    showExpressError('Connexion impossible. Vérifiez votre réseau et réessayez.');
                } finally {
                    submitting = false;
                    expressSubmit.disabled = expressItem().stock <= 0;
                    document.getElementById('expressSpinner').classList.add('hidden');
                }
            });

            /* Barre de commande mobile : masquée quand le formulaire est visible. */
            const stickyBar = document.getElementById('stickyOrderBar');
            const expressBox = document.getElementById('commande-express');
            if (stickyBar && expressBox && 'IntersectionObserver' in window) {
                let formVisible = false;
                let pastTop = false;
                const refresh = () => stickyBar.classList.toggle('translate-y-full', formVisible || !pastTop);
                new IntersectionObserver(([entry]) => { formVisible = entry.isIntersecting; refresh(); })
                    .observe(expressBox);
                window.addEventListener('scroll', () => { pastTop = window.scrollY > 400; refresh(); }, { passive: true });
            }

        // addToCart est défini une seule fois dans front-office/layouts/app.blade.php
        // (notification, ouverture du panier, compteur, évènement de tracking).
        function showNotification(message, type = 'success') {
                const toast = document.createElement('div');
                toast.classList.add('fixed', 'top-4', 'right-4', 'p-4', 'rounded-lg', 'shadow-lg', 'text-white',
                    'text-sm', 'transition-opacity', 'duration-300', 'z-50');
                toast.classList.add(type === 'success' ? 'bg-green-600' : 'bg-red-600');
                toast.textContent = message;
                document.body.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }
        });
    </script>
@endsection
