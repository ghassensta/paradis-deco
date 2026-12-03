@extends('front-office.layouts.app')

@section('description', 'Politique de confidentialité de Paradis Déco : données collectées lors d\'une commande, utilisation, cookies, durée de conservation et vos droits.')
@section('title', 'Politique de confidentialité | Paradis Déco')

@section('meta')
    <link rel="canonical" href="{{ url()->current() }}">
@endsection

@section('content')
    @php
        $siteName = $config->site_name ?: 'Paradis Déco';
        $tracking = \App\Support\TrackingService::fromConfig($config);
        $outils = array_values(array_filter([
            $tracking->enabled('ga4') ? 'Google Analytics (mesure d\'audience)' : null,
            $tracking->enabled('meta') ? 'Meta Pixel (mesure des campagnes Facebook / Instagram)' : null,
            $tracking->enabled('tiktok') ? 'TikTok Pixel (mesure des campagnes TikTok)' : null,
        ]));
        $sections = [
            'donnees' => 'Données collectées',
            'utilisation' => 'Utilisation des données',
            'partage' => 'Partage des données',
            'conservation' => 'Conservation',
            'cookies' => 'Cookies et mesure d\'audience',
            'droits' => 'Vos droits',
            'contact' => 'Contact',
        ];
    @endphp

    @include('front-office.partials.page-header', [
        'title' => 'Politique de confidentialité',
        'intro' => 'Comment ' . $siteName . ' collecte et utilise vos données personnelles lorsque vous visitez le site ou passez commande.',
        'crumbs' => [['name' => 'Politique de confidentialité', 'url' => route('politique-confidentialite')]],
    ])

    <section class="py-12 md:py-16">
        <div class="container mx-auto grid max-w-5xl gap-10 px-5 sm:px-6 lg:grid-cols-[220px_1fr]">
            <nav class="hidden lg:block" aria-label="Sommaire">
                <div class="sticky top-28">
                    <p class="mb-3 text-sm font-semibold text-ink">Sommaire</p>
                    <ol class="space-y-2 text-[14px] text-gray-600">
                        @foreach ($sections as $id => $label)
                            <li><a href="#{{ $id }}" class="hover:text-gold-dark">{{ $loop->iteration }}. {{ $label }}</a></li>
                        @endforeach
                    </ol>
                </div>
            </nav>

            <div class="legal-content space-y-10 text-[15px] leading-relaxed text-gray-700">
                <p>{{ $siteName }} respecte la loi organique n° 2004-63 du 27 juillet 2004 relative à la protection des données à caractère personnel. Cette page décrit les données réellement traitées par le site.</p>

                <div id="donnees" class="scroll-mt-28">
                    <h2>1. Données collectées</h2>
                    <ul>
                        <li><strong>Commande :</strong> nom et prénom, téléphone, adresse et gouvernorat de livraison, e-mail (facultatif), produits commandés.</li>
                        <li><strong>Formulaire de contact :</strong> nom, e-mail, téléphone (facultatif) et votre message.</li>
                        <li><strong>Avis produits :</strong> note, commentaire, et si vous les indiquez, votre nom et votre ville.</li>
                        <li><strong>Panier :</strong> conservé uniquement dans votre navigateur (stockage local), jamais sur nos serveurs avant la commande.</li>
                    </ul>
                    <p>Aucun compte client n'est créé et aucun paiement en ligne n'est demandé : le paiement se fait à la livraison.</p>
                </div>

                <div id="utilisation" class="scroll-mt-28">
                    <h2>2. Utilisation des données</h2>
                    <ul>
                        <li>Confirmer votre commande par téléphone et organiser la livraison.</li>
                        <li>Vous envoyer la confirmation de commande si vous avez indiqué un e-mail.</li>
                        <li>Répondre à vos messages et questions.</li>
                        <li>Publier les avis, après modération.</li>
                    </ul>
                </div>

                <div id="partage" class="scroll-mt-28">
                    <h2>3. Partage des données</h2>
                    <p>Vos coordonnées sont transmises uniquement au transporteur chargé de la livraison. Elles ne sont ni vendues ni louées à des tiers.</p>
                </div>

                <div id="conservation" class="scroll-mt-28">
                    <h2>4. Conservation</h2>
                    <p>Les données de commande sont conservées le temps nécessaire au suivi de la commande et au respect de nos obligations comptables. Les messages de contact sont conservés le temps de traiter votre demande.</p>
                </div>

                <div id="cookies" class="scroll-mt-28">
                    <h2>5. Cookies et mesure d'audience</h2>
                    <p>Le site utilise des cookies nécessaires à son fonctionnement (sécurité des formulaires, session).</p>
                    @if ($outils)
                        <p>Il utilise aussi les outils suivants :</p>
                        <ul>
                            @foreach ($outils as $outil)
                                <li>{{ $outil }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p>Vous pouvez bloquer ou supprimer les cookies dans les réglages de votre navigateur.</p>
                </div>

                <div id="droits" class="scroll-mt-28">
                    <h2>6. Vos droits</h2>
                    <p>Vous pouvez demander l'accès, la rectification ou la suppression de vos données, et vous opposer à leur traitement. Vous pouvez également saisir l'Instance Nationale de Protection des Données Personnelles (INPDP).</p>
                </div>

                <div id="contact" class="scroll-mt-28">
                    <h2>7. Contact</h2>
                    <p>Pour toute question ou demande concernant vos données :</p>
                    <ul>
                        @if ($config->support_email)
                            <li><strong>E-mail :</strong> <a href="mailto:{{ $config->support_email }}">{{ $config->support_email }}</a></li>
                        @endif
                        @if ($config->support_phone)
                            <li><strong>Téléphone :</strong> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $config->support_phone) }}">{{ $config->support_phone }}</a></li>
                        @endif
                        @php $adresse = collect([$config->address, $config->city])->filter()->implode(', '); @endphp
                        @if ($adresse)
                            <li><strong>Adresse :</strong> {{ $adresse }}, Tunisie</li>
                        @endif
                        <li>Ou via la <a href="{{ route('contact') }}">page contact</a>.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('css')
    <style>
        .legal-content h2 { font-size: 1.25rem; font-weight: 600; color: #1c1b19; margin-bottom: .75rem; }
        .legal-content p + p, .legal-content ul + p { margin-top: .75rem; }
        .legal-content ul { list-style: disc; padding-left: 1.25rem; margin-top: .5rem; }
        .legal-content li { margin-bottom: .4rem; }
        .legal-content li::marker { color: #dfb54e; }
        .legal-content a { color: #a8842f; text-decoration: underline; text-underline-offset: 2px; }
        .legal-content a:hover { color: #1c1b19; }
    </style>
@endsection
