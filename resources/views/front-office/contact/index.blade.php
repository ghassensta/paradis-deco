@extends('front-office.layouts.app')


@section('description', 'Besoin d’aide ou d’informations ? Contactez Paradis Déco – votre boutique de décoration intérieure en Tunisie. Notre équipe répond à vos questions sur les meubles tunisiens, tapis Kairouan, luminaires et accessoires maison.')
{{-- ===== TITRE ===== --}}
@section('title', 'Contact | Paradis Déco - Boutique Déco Tunisie | Décoration Intérieure Tunisie')

{{-- ===== MÉTA ===== --}}
@section('meta')
    {{-- SEO de base --}}
    <meta name="keywords"
          content="contact Paradis Déco, service client décoration Tunisie, questions boutique déco, meubles tunisiens, tapis Kairouan, luminaires Tunisie, accessoires maison Tunisie, boutique déco en ligne">
    <meta name="author" content="Paradis Déco">

    {{-- Canonical & hreflang --}}
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="x-default">

    {{-- Open Graph / Social --}}
    {{-- Indexation --}}
    <meta name="robots" content="index, follow">
@endsection

@section('content')
<!-- CONTACT -->
<section class="py-16 bg-gray-50">
    <div class="container mx-auto px-6">
        <div class="text-center mb-12">
            <h1 class="text-3xl font-bold">Contactez-Nous</h1>
            <h2 class="text-gray-600 max-w-2xl mx-auto">Nous sommes à votre écoute pour toute question ou demande d'information.</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            <!-- Formulaire de contact -->
            <div class="bg-white p-8 rounded-xl shadow-md">
                <h3 class="text-xl font-bold mb-6">Envoyez-nous un message</h3>
                <form action="{{ route('contact.submit') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="name" class="block text-gray-700 mb-2">Nom complet</label>
                        <input type="text" id="name" name="name" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 mb-2">Email</label>
                        <input type="email" id="email" name="email" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div class="mb-4">
                        <label for="phone" class="block text-gray-700 mb-2">Téléphone</label>
                        <input type="tel" id="phone" name="phone"
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>
                    <div class="mb-4">
                        <label for="message" class="block text-gray-700 mb-2">Message</label>
                        <textarea id="message" name="message" rows="5" required
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                    </div>
                    <button type="submit"
                        class="bg-gray-200/80 font-bold hover:bg-primary-dark px-6 py-3 rounded-lg transition w-full">
                        Envoyer le message
                    </button>
                </form>
            </div>

            <!-- Informations de contact -->
            <div>
                <div class="bg-white p-8 rounded-xl shadow-md mb-6">
                    <h3 class="text-xl font-bold mb-4">Nos coordonnées</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <i class="fas fa-map-marker-alt text-primary mt-1 mr-4"></i>
                            <div>
                                <h4 class="font-semibold">Adresse</h4>
                                <p class="text-gray-600">{{ $config->address ?? 'Msaken,Sousse,Tunisie' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-phone-alt text-primary mt-1 mr-4"></i>
                            <div>
                                <h4 class="font-semibold">Téléphone</h4>
                                <p class="text-gray-600">{{ $config->support_phone }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-envelope text-primary mt-1 mr-4"></i>
                            <div>
                                <h4 class="font-semibold">Email</h4>
                                <p class="text-gray-600">{{ $config->support_email }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <i class="fas fa-clock text-primary mt-1 mr-4"></i>
                            <div>
                                <h4 class="font-semibold">Horaires d'ouverture</h4>
                                <p class="text-gray-600">{{ $config->working_hours ?: 'Voir la FAQ' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Adresse -->
                <div class="bg-white p-4 rounded-xl shadow-md">
                    <div>
                        @if ($config->address)
                            <p class="text-gray-600">{{ collect([$config->address, $config->city])->filter()->implode(', ') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<div class="max-w-5xl mx-auto px-4 pb-16">
    {{-- Les réponses détaillées (livraison, paiement, commande) vivent dans la FAQ. --}}
    @include('front-office.partials.explore-links', ['heading' => 'Une question ? Consultez aussi'])
</div>
@endsection

