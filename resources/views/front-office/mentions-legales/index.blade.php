@extends('front-office.layouts.app')

@section('description', 'Mentions légales de Paradis Déco : éditeur du site, coordonnées, hébergement, propriété intellectuelle et données personnelles.')
@section('title', 'Mentions légales | Paradis Déco')

@section('meta')
    <link rel="canonical" href="{{ url()->current() }}">

    @endsection

@section('content')
    @php
        $siteName = $config->site_name ?: 'Paradis Déco';
        $adresse = collect([$config->address, $config->city])->filter()->implode(', ');
    @endphp

    @include('front-office.partials.page-header', [
        'title' => 'Mentions légales',
        'intro' => 'Informations légales relatives au site ' . request()->getHost() . '.',
        'crumbs' => [['name' => 'Mentions légales', 'url' => route('mentions-legales')]],
    ])

    <section class="py-12 md:py-16">
        <div class="container mx-auto max-w-3xl px-5 sm:px-6">
            <div class="legal-content space-y-10 text-[15px] leading-relaxed text-gray-700">
                <div>
                    <h2>1. Éditeur du site</h2>
                    <p>Le site {{ request()->getHost() }} est édité par <strong>{{ $siteName }}</strong>.</p>
                    {{-- À COMPLÉTER avec les informations réelles de l'entreprise :
                         forme juridique, registre de commerce (RNE), matricule fiscal,
                         responsable de la publication. Aucune valeur fictive n'est affichée. --}}
                    <ul>
                        @if ($adresse)
                            <li><strong>Adresse :</strong> {{ $adresse }}, Tunisie</li>
                        @endif
                        @if ($config->support_phone)
                            <li><strong>Téléphone :</strong> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $config->support_phone) }}">{{ $config->support_phone }}</a></li>
                        @endif
                        @if ($config->support_email)
                            <li><strong>E-mail :</strong> <a href="mailto:{{ $config->support_email }}">{{ $config->support_email }}</a></li>
                        @endif
                    </ul>
                </div>

                <div>
                    <h2>2. Hébergement</h2>
                    {{-- À COMPLÉTER : nom, adresse et site web de l'hébergeur réel. --}}
                    <p>Le site est hébergé par un prestataire professionnel. Ses coordonnées peuvent être obtenues sur simple demande à l'adresse indiquée ci-dessus.</p>
                </div>

                <div>
                    <h2>3. Propriété intellectuelle</h2>
                    <p>Les textes, photos, logos et autres éléments du site sont la propriété de {{ $siteName }} ou de ses partenaires. Toute reproduction ou réutilisation sans autorisation écrite préalable est interdite.</p>
                </div>

                <div>
                    <h2>4. Données personnelles</h2>
                    <p>Conformément à la loi organique n° 2004-63 du 27 juillet 2004 relative à la protection des données personnelles, vous disposez d'un droit d'accès, de rectification et d'opposition sur les données vous concernant.</p>
                    <p>Pour exercer ces droits, contactez-nous{{ $config->support_email ? ' à ' . $config->support_email : '' }} ou via la <a href="{{ route('contact') }}">page contact</a>. Plus de détails dans notre <a href="{{ route('politique-confidentialite') }}">politique de confidentialité</a>.</p>
                </div>

                <div>
                    <h2>5. Cookies</h2>
                    <p>Le site utilise des cookies nécessaires à son fonctionnement (panier, sécurité) et, si activés, des outils de mesure d'audience. Vous pouvez les refuser dans les réglages de votre navigateur.</p>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('css')
    <style>
        .legal-content h2 { font-size: 1.25rem; font-weight: 600; color: #1c1b19; margin-bottom: .75rem; }
        .legal-content p + p { margin-top: .75rem; }
        .legal-content ul { list-style: disc; padding-left: 1.25rem; margin-top: .5rem; }
        .legal-content li { margin-bottom: .35rem; }
        .legal-content li::marker { color: #dfb54e; }
        .legal-content a { color: #a8842f; text-decoration: underline; text-underline-offset: 2px; }
        .legal-content a:hover { color: #1c1b19; }
    </style>
@endsection
