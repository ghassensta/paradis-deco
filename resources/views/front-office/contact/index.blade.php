@extends('front-office.layouts.app')


@section('description', 'Contactez Paradis Déco par téléphone, WhatsApp, e-mail ou formulaire : question sur un produit, une commande ou la livraison en Tunisie.')
{{-- ===== TITRE ===== --}}
@section('title', 'Contact | Paradis Déco, boutique déco en Tunisie')

{{-- ===== MÉTA ===== --}}
@section('meta')
    {{-- SEO de base --}}

    {{-- Canonical & hreflang --}}
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="x-default">

    {{-- Open Graph / Social --}}
    {{-- Indexation --}}
    <meta name="robots" content="index, follow">
@endsection

@section('content')
@include('front-office.partials.page-header', [
    'title' => 'Contactez ' . ($config->site_name ?: 'Paradis Déco'),
    'intro' => 'Une question sur un produit, une commande ou la livraison ? Écrivez-nous ou appelez-nous, nous vous répondons rapidement.',
    'crumbs' => [['name' => 'Contact', 'url' => route('contact')]],
])

<section class="py-12 md:py-16">
    <div class="container mx-auto px-5 sm:px-6">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
            <!-- Formulaire de contact -->
            <div class="rounded-xl border border-black/5 bg-white p-6 md:p-8">
                <h2 class="mb-6 text-xl font-semibold text-ink">Envoyez-nous un message</h2>
                <form action="{{ route('contact.submit') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="name" class="mb-1.5 block text-sm font-medium text-gray-700">Nom complet</label>
                        <input type="text" id="name" name="name" required
                            class="w-full rounded-lg border border-black/10 px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-gold">
                    </div>
                    <div class="mb-4">
                        <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" id="email" name="email" required
                            class="w-full rounded-lg border border-black/10 px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-gold">
                    </div>
                    <div class="mb-4">
                        <label for="phone" class="mb-1.5 block text-sm font-medium text-gray-700">Téléphone</label>
                        <input type="tel" id="phone" name="phone"
                            class="w-full rounded-lg border border-black/10 px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-gold">
                    </div>
                    <div class="mb-4">
                        <label for="message" class="mb-1.5 block text-sm font-medium text-gray-700">Message</label>
                        <textarea id="message" name="message" rows="5" required
                            class="w-full rounded-lg border border-black/10 px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-gold"></textarea>
                    </div>
                    <button type="submit"
                        class="w-full rounded-lg bg-gold px-6 py-3 font-semibold text-white shadow-sm transition-colors hover:bg-[#cba640]">
                        Envoyer le message
                    </button>
                </form>
            </div>

            <!-- Informations de contact -->
            <div>
                <div class="mb-6 rounded-xl bg-cream p-6 md:p-8">
                    <h3 class="text-xl font-bold mb-4">Nos coordonnées</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div>
                                <h4 class="font-semibold">Adresse</h4>
                                <p class="text-gray-600">{{ $config->address ?? 'Msaken,Sousse,Tunisie' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div>
                                <h4 class="font-semibold">Téléphone</h4>
                                <p class="text-gray-600">{{ $config->support_phone }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div>
                                <h4 class="font-semibold">Email</h4>
                                <p class="text-gray-600">{{ $config->support_email }}</p>
                            </div>
                        </div>
                        <div class="flex items-start">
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

