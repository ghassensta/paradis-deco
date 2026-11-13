{{--
    Maillage interne : collections, inspirations et pages utiles.
    $heading          : titre de la section
    $linkInspirations : inspirations à proposer (par défaut les 3 plus récentes)
    $linkProducts     : produits à proposer (facultatif)
--}}
@php
    $linkCategories = app('site.navigation');
    $linkInspirations = $linkInspirations ?? \App\Models\Inspiration::active()->latest()->take(3)->get(['title', 'slug']);
    $linkProducts = $linkProducts ?? collect();
@endphp

<section class="mt-12 bg-white rounded-xl shadow-sm p-6" aria-labelledby="explore-links-title">
    <h2 id="explore-links-title" class="text-xl md:text-2xl font-bold text-gray-900 mb-5">{{ $heading ?? 'À découvrir aussi' }}</h2>

    <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-3">
        @if ($linkCategories->isNotEmpty())
            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Nos collections</h3>
                <ul class="space-y-2">
                    @foreach ($linkCategories as $linkCategory)
                        <li><a href="{{ $linkCategory->url }}" class="text-gray-800 hover:text-yellow-700 hover:underline">{{ $linkCategory->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('allproduits') }}" class="font-medium text-yellow-700 hover:underline">Tous les produits</a></li>
                </ul>
            </div>
        @endif

        @if ($linkProducts->isNotEmpty())
            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Produits à découvrir</h3>
                <ul class="space-y-2">
                    @foreach ($linkProducts as $linkProduct)
                        <li><a href="{{ route('preview-article', $linkProduct->slug) }}" class="text-gray-800 hover:text-yellow-700 hover:underline">{{ $linkProduct->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($linkInspirations->isNotEmpty())
            <div>
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Inspirations déco</h3>
                <ul class="space-y-2">
                    @foreach ($linkInspirations as $linkInspiration)
                        <li><a href="{{ route('preview-inspiration', $linkInspiration->slug) }}" class="text-gray-800 hover:text-yellow-700 hover:underline">{{ $linkInspiration->title }}</a></li>
                    @endforeach
                    <li><a href="{{ route('allinspirations') }}" class="font-medium text-yellow-700 hover:underline">Toutes les inspirations</a></li>
                </ul>
            </div>
        @endif

        <div>
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Infos pratiques</h3>
            <ul class="space-y-2">
                <li><a href="{{ route('faq') }}#livraison" class="text-gray-800 hover:text-yellow-700 hover:underline">Livraison en Tunisie</a></li>
                <li><a href="{{ route('faq') }}#paiement" class="text-gray-800 hover:text-yellow-700 hover:underline">Paiement à la livraison</a></li>
                <li><a href="{{ route('about') }}" class="text-gray-800 hover:text-yellow-700 hover:underline">À propos de {{ $config->site_name ?: config('app.name') }}</a></li>
                <li><a href="{{ route('contact') }}" class="text-gray-800 hover:text-yellow-700 hover:underline">Nous contacter</a></li>
            </ul>
        </div>
    </div>
</section>
