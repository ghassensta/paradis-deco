{{--
    Carte produit — source unique pour toutes les listes du front.
    $product : App\Models\Product
    $eager   : true pour les cartes au-dessus de la ligne de flottaison
--}}
@php
    $eager = $eager ?? false;
    // « Nouveau » uniquement si le produit l'est réellement.
    $isNew = $product->created_at && $product->created_at->gt(now()->subDays(30));
    $rating = (float) ($product->approved_reviews_avg ?? 0);
    $reviewCount = (int) ($product->approved_reviews_count ?? 0);
    $url = route('preview-article', $product->slug);

    // Seconde photo révélée au survol (si la galerie en contient une distincte).
    $hoverImage = collect($product->images)
        ->map(fn ($img) => \App\Models\Product::mediaUrl($img))
        ->filter()
        ->first(fn ($img) => $img !== $product->cover_url);
@endphp

<article class="group relative flex h-full flex-col">
    <div class="relative">
    <a href="{{ $url }}" class="relative block aspect-[4/5] overflow-hidden rounded-xl bg-cream" tabindex="-1" aria-hidden="true">
        <img src="{{ $product->cover_url }}"
             alt="{{ $product->name }}"
             width="500" height="625" decoding="async"
             loading="{{ $eager ? 'eager' : 'lazy' }}"
             @if ($eager) fetchpriority="high" @endif
             class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.03] {{ $hoverImage ? 'group-hover:opacity-0' : '' }}"
             sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw">

        @if ($hoverImage)
            <img src="{{ $hoverImage }}" alt="" width="500" height="625" loading="lazy" decoding="async"
                 class="absolute inset-0 h-full w-full object-cover opacity-0 transition duration-700 ease-out group-hover:scale-[1.03] group-hover:opacity-100"
                 sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw">
        @endif

        {{-- Badges : uniquement des états réels du produit. --}}
        <span class="absolute left-3 top-3 flex flex-col items-start gap-1">
            @if ($product->stock == 0)
                <span class="rounded-full bg-ink/85 px-2.5 py-1 text-xs font-medium text-white">Épuisé</span>
            @elseif ($product->stock <= 5)
                <span class="rounded-full bg-white/95 px-2.5 py-1 text-xs font-medium text-ink">Dernières pièces</span>
            @endif

            @if ($isNew)
                <span class="rounded-full bg-gold px-2.5 py-1 text-xs font-medium text-white">Nouveau</span>
            @endif
        </span>
    </a>

    {{-- Ajout rapide : bouton rond posé sur la photo (toujours visible au
         tactile, révélé au survol sur desktop). --}}
    @if (! $product->has_variants && $product->stock > 0)
        <button type="button"
                onclick="addToCart(this)"
                data-id="{{ $product->id }}"
                data-name="{{ $product->name }}"
                data-price="{{ $product->price }}"
                data-image="{{ $product->cover_url }}"
                data-stock="{{ $product->stock }}"
                aria-label="Ajouter {{ $product->name }} au panier"
                class="absolute bottom-3 right-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink shadow-md transition-all duration-300 hover:bg-ink hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-gold lg:translate-y-2 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100 lg:focus-visible:opacity-100"
                data-quick-add>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" d="M12 5v14M5 12h14" />
            </svg>
        </button>
    @endif
    </div>

    <div class="flex flex-1 flex-col pt-3.5">
        <h3 class="line-clamp-2 text-[14px] font-medium leading-snug text-ink md:text-[15px]">
            <a href="{{ $url }}" class="transition-colors hover:text-gold-dark">
                {{ $product->name }}
            </a>
        </h3>

        {{-- Note affichée seulement si des avis approuvés existent. --}}
        @if ($reviewCount > 0)
            <p class="mt-1 flex items-center gap-1 text-xs text-gray-500">
                <span aria-hidden="true" class="text-gold">★</span>
                <span>{{ number_format($rating, 1, ',', ' ') }}</span>
                <span class="sr-only">sur 5 —</span>
                <span>({{ $reviewCount }} avis)</span>
            </p>
        @endif

        <div class="mt-auto flex items-end justify-between gap-2 pt-2">
            <p class="text-[15px] font-semibold text-ink">
                @if ($product->has_variants)
                    <span class="text-xs font-normal text-gray-500">Dès</span>
                @endif
                {{-- 1.490 DT plutôt que 1490,00 DT : décimales affichées seulement si utiles. --}}
                {{ rtrim(rtrim(number_format($product->price, 2, ',', '.'), '0'), ',') }} DT
            </p>

            @if ($product->has_variants)
                <a href="{{ $url }}" class="text-xs font-medium text-gold-dark underline-offset-4 hover:underline">Choisir</a>
            @elseif ($product->stock <= 0)
                <span class="text-xs text-gray-400">Indisponible</span>
            @endif
        </div>
    </div>
</article>
