@php
    $navCategories = $navCategories ?? collect();
    $logoUrl = $config->site_logo
        ? asset('storage/' . $config->site_logo)
        : asset('assets/img/cover-image-removebg-preview.png');
    $whatsapp = $config->whatsapp_number ? preg_replace('/\D/', '', $config->whatsapp_number) : null;
    $telephone = $config->support_phone ? preg_replace('/[^0-9+]/', '', $config->support_phone) : null;

    // Messages de la barre d'annonce : uniquement des faits configurés.
    $annonces = array_values(array_filter([
        'Livraison partout en Tunisie · Paiement à la livraison',
        ($config->delivery_estimate_days ?? 0) > 0 ? 'Livrée sous ' . $config->delivery_estimate_days . ' jour(s) ouvrés' : null,
        ($config->free_shipping_threshold ?? 0) > 0 ? 'Livraison offerte dès ' . number_format($config->free_shipping_threshold, 0, ',', ' ') . ' DT' : null,
        $whatsapp ? 'Un conseil ? Écrivez-nous sur WhatsApp' : null,
    ]));
@endphp

{{-- ===================== BARRE D'ANNONCE ===================== --}}
<div class="bg-ink text-[12px] text-white/85">
    <div class="container mx-auto flex h-9 items-center justify-between gap-4 px-5 sm:px-6">
        <div class="hidden items-center gap-4 md:flex">
            @if ($config->instagram_url)
                <a href="{{ $config->instagram_url }}" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-gold" aria-label="Instagram">
                    <i class="fab fa-instagram" aria-hidden="true"></i>
                </a>
            @endif
            @if ($config->facebook_url)
                <a href="{{ $config->facebook_url }}" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-gold" aria-label="Facebook">
                    <i class="fab fa-facebook-f" aria-hidden="true"></i>
                </a>
            @endif
            @if ($config->tiktok_url)
                <a href="{{ $config->tiktok_url }}" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-gold" aria-label="TikTok">
                    <i class="fab fa-tiktok" aria-hidden="true"></i>
                </a>
            @endif
        </div>

        {{-- Messages qui alternent ; le premier reste lisible sans JavaScript. --}}
        <p class="js-annonce flex-1 truncate text-center tracking-wide" aria-live="polite"
           data-messages='@json($annonces)'>{{ $annonces[0] }}</p>

        <div class="hidden items-center gap-4 md:flex">
            @if ($telephone)
                <a href="tel:{{ $telephone }}" class="transition-colors hover:text-gold">
{{ $config->support_phone }}
                </a>
            @endif
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="transition-colors hover:text-gold">
                    <i class="fab fa-whatsapp mr-1" aria-hidden="true"></i>WhatsApp
                </a>
            @endif
        </div>
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-black/5 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/85">
    <div class="container relative mx-auto px-5 sm:px-6">
        <div class="grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-3 lg:h-20 lg:grid-cols-[auto_1fr_auto] lg:gap-8">

            {{-- Mobile : bouton menu --}}
            <div class="flex items-center lg:hidden">
                <button id="mobileMenuButton" type="button"
                        class="-ml-2 flex h-10 w-10 items-center justify-center rounded-full text-ink transition-colors hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold"
                        aria-label="Ouvrir le menu" aria-controls="mobileMenuOverlay" aria-expanded="false">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10" />
                    </svg>
                </button>
            </div>

            {{-- Logo : centré sur mobile, à gauche sur desktop --}}
            <a href="{{ route('welcome') }}" class="justify-self-center lg:justify-self-start"
               aria-label="{{ $config->site_name ?? 'Paradis Déco' }} — accueil">
                <img src="{{ $logoUrl }}" width="80" height="100"
                     alt="{{ $config->site_name ?? 'Paradis Déco' }}"
                     class="h-11 w-auto lg:h-14">
            </a>

            {{-- Desktop : collections au centre, avec méga-menu --}}
            @if ($navCategories->isNotEmpty())
                <nav class="hidden justify-self-center lg:block" aria-label="Collections">
                    <ul class="flex items-center">
                        @foreach ($navCategories as $categorie)
                            @include('front-office.partials.nav-categorie', ['categorie' => $categorie])
                        @endforeach
                    </ul>
                </nav>
            @else
                <span class="hidden lg:block"></span>
            @endif

            {{-- Icônes --}}
            <div class="flex items-center justify-end gap-1 sm:gap-2">
                <a href="{{ route('allproduits') }}"
                   class="hidden h-10 w-10 items-center justify-center rounded-full text-ink transition-colors hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold sm:flex"
                   aria-label="Voir toute la boutique" title="Toute la boutique">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6Zm0 9.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6Zm0 9.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                </a>

                <button type="button" aria-label="Ouvrir le panier"
                        class="cart-button relative flex h-10 w-10 items-center justify-center rounded-full text-ink transition-colors hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-[22px] w-[22px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" />
                    </svg>
                    <span id="cartCount" data-cart-count
                          class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-gold px-1 text-[10px] font-semibold text-white">0</span>
                </button>
            </div>
        </div>
    </div>

</header>

{{-- Menu mobile hors du <header> : le flou (backdrop-filter) de l'en-tête
     crée un bloc conteneur qui limitait ce panneau « fixed » à 64 px de haut. --}}
{{-- ===================== MENU MOBILE ===================== --}}
<div id="mobileMenuOverlay" class="fixed inset-0 z-50 hidden bg-black/30 backdrop-blur-sm transition-opacity duration-300">
    <div class="absolute left-0 top-0 flex h-full w-[86%] max-w-sm -translate-x-full flex-col bg-white shadow-xl transition-transform duration-300 ease-in-out" data-panel>
        <div class="flex items-center justify-between border-b border-black/5 p-5">
            <img src="{{ $logoUrl }}" width="80" height="100" alt="{{ $config->site_name }}" class="h-10 w-auto">
            <button id="closeMobileMenu" type="button"
                    class="flex h-10 w-10 items-center justify-center rounded-full text-ink transition-colors hover:text-gold focus:outline-none focus-visible:ring-2 focus-visible:ring-gold"
                    aria-label="Fermer le menu">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-5" aria-label="Navigation mobile">
            @if ($navCategories->isNotEmpty())
                <p class="mb-2 px-1 text-sm font-semibold text-ink">Nos univers</p>
                <ul class="divide-y divide-black/5 border-y border-black/5">
                    @foreach ($navCategories as $categorie)
                        @php $sousCategories = $categorie->activeChildren; @endphp
                        <li>
                            @if ($sousCategories->isNotEmpty())
                                <details class="group">
                                    <summary class="flex cursor-pointer list-none items-center justify-between px-1 py-3.5 text-[15px] font-medium text-ink">
                                        {{ $categorie->name }}
                                        <span class="text-lg leading-none text-gray-400 transition-transform duration-200 group-open:rotate-45" aria-hidden="true">+</span>
                                    </summary>
                                    <ul class="mb-3 space-y-0.5 pl-3">
                                        <li>
                                            <a href="{{ $categorie->url }}" class="block py-2 text-[13px] font-medium text-gold-dark">Tout voir</a>
                                        </li>
                                        @foreach ($sousCategories as $sousCategorie)
                                            <li>
                                                <a href="{{ $sousCategorie->url }}" class="block py-2 text-[14px] text-gray-600 transition-colors hover:text-gold-dark">
                                                    {{ $sousCategorie->name }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                <a href="{{ $categorie->url }}" class="block px-1 py-3.5 text-[15px] font-medium text-ink transition-colors hover:text-gold-dark">
                                    {{ $categorie->name }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <ul class="mt-6 space-y-1 px-1 text-[14px] text-gray-600">
                <li><a href="{{ route('allproduits') }}" class="block py-2 hover:text-gold-dark">Toute la boutique</a></li>
                <li><a href="{{ route('allinspirations') }}" class="block py-2 hover:text-gold-dark">Inspirations</a></li>
                <li><a href="{{ route('about') }}" class="block py-2 hover:text-gold-dark">À propos</a></li>
                <li><a href="{{ route('faq') }}" class="block py-2 hover:text-gold-dark">FAQ</a></li>
                <li><a href="{{ route('contact') }}" class="block py-2 hover:text-gold-dark">Contact</a></li>
            </ul>
        </nav>

        @if ($whatsapp)
            <div class="border-t border-black/5 p-5">
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"
                   class="flex w-full items-center justify-center gap-2 rounded-full bg-[#25D366] py-3 text-sm font-medium text-white">
                    <i class="fab fa-whatsapp text-lg" aria-hidden="true"></i> Conseil sur WhatsApp
                </a>
            </div>
        @endif
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    /* Barre d'annonce : les messages alternent toutes les 4 s. */
    const annonce = document.querySelector('.js-annonce');
    if (annonce && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        let messages = [];
        try { messages = JSON.parse(annonce.dataset.messages || '[]'); } catch (e) {}
        if (messages.length > 1) {
            let i = 0;
            annonce.style.transition = 'opacity .35s ease';
            setInterval(() => {
                annonce.style.opacity = 0;
                setTimeout(() => {
                    i = (i + 1) % messages.length;
                    annonce.textContent = messages[i];
                    annonce.style.opacity = 1;
                }, 350);
            }, 4000);
        }
    }

    /* Menu mobile */
    const bouton = document.getElementById('mobileMenuButton');
    const fermer = document.getElementById('closeMobileMenu');
    const overlay = document.getElementById('mobileMenuOverlay');

    if (!bouton || !overlay) {
        return;
    }

    const panneau = overlay.querySelector('[data-panel]');

    function ouvrir() {
        overlay.classList.remove('hidden');
        bouton.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');
        requestAnimationFrame(() => panneau.classList.remove('-translate-x-full'));
    }

    function fermerMenu() {
        panneau.classList.add('-translate-x-full');
        bouton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');
        setTimeout(() => overlay.classList.add('hidden'), 300);
    }

    bouton.addEventListener('click', ouvrir);
    fermer?.addEventListener('click', fermerMenu);
    overlay.addEventListener('click', (e) => { if (e.target === overlay) fermerMenu(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !overlay.classList.contains('hidden')) fermerMenu();
    });
});
</script>
