@extends('front-office.layouts.app')

@section('title', 'Plan du site | Paradis Déco')
@section('description', 'Plan du site Paradis Déco : toutes les catégories, les produits, les inspirations déco et les pages d\'information.')

@section('meta')
    <link rel="canonical" href="{{ route('plan-du-site') }}">
@endsection

@section('content')
    @include('front-office.partials.page-header', [
        'title' => 'Plan du site',
        'intro' => 'Toutes les pages du site, classées par rubrique.',
        'crumbs' => [['name' => 'Plan du site', 'url' => route('plan-du-site')]],
    ])

    <section class="py-12 md:py-16">
        <div class="container mx-auto grid gap-12 px-5 sm:px-6 md:grid-cols-2 lg:grid-cols-3">
            {{-- Catégories et sous-catégories --}}
            <div>
                <h2 class="mb-4 text-lg font-semibold text-ink">Catégories</h2>
                <ul class="space-y-3 text-[15px]">
                    <li><a href="{{ route('allproduits') }}" class="font-medium text-ink hover:text-gold-dark">Tous les produits</a></li>
                    @foreach ($categories as $categorie)
                        <li>
                            <a href="{{ $categorie->url }}" class="font-medium text-ink hover:text-gold-dark">{{ $categorie->name }}</a>
                            @if ($categorie->activeChildren->isNotEmpty())
                                <ul class="mt-1.5 space-y-1 border-l border-black/10 pl-4 text-[14px]">
                                    @foreach ($categorie->activeChildren as $sous)
                                        <li><a href="{{ $sous->url }}" class="text-gray-600 hover:text-gold-dark">{{ $sous->name }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Produits --}}
            <div>
                <h2 class="mb-4 text-lg font-semibold text-ink">Produits</h2>
                <ul class="space-y-1.5 text-[14px]">
                    @foreach ($products as $product)
                        <li><a href="{{ route('preview-article', $product->slug) }}" class="text-gray-600 hover:text-gold-dark">{{ $product->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            {{-- Inspirations et informations --}}
            <div class="space-y-10">
                @if ($inspirations->isNotEmpty())
                    <div>
                        <h2 class="mb-4 text-lg font-semibold text-ink">Inspirations</h2>
                        <ul class="space-y-1.5 text-[14px]">
                            <li><a href="{{ route('allinspirations') }}" class="font-medium text-ink hover:text-gold-dark">Toutes les inspirations</a></li>
                            @foreach ($inspirations as $inspiration)
                                <li><a href="{{ route('preview-inspiration', $inspiration->slug) }}" class="text-gray-600 hover:text-gold-dark">{{ $inspiration->title }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h2 class="mb-4 text-lg font-semibold text-ink">Informations</h2>
                    <ul class="space-y-1.5 text-[14px]">
                        <li><a href="{{ route('about') }}" class="text-gray-600 hover:text-gold-dark">À propos</a></li>
                        <li><a href="{{ route('contact') }}" class="text-gray-600 hover:text-gold-dark">Contact</a></li>
                        <li><a href="{{ route('faq') }}" class="text-gray-600 hover:text-gold-dark">Questions fréquentes</a></li>
                        <li><a href="{{ route('mentions-legales') }}" class="text-gray-600 hover:text-gold-dark">Mentions légales</a></li>
                        <li><a href="{{ route('politique-confidentialite') }}" class="text-gray-600 hover:text-gold-dark">Politique de confidentialité</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection
