{{--
    En-tête des pages de contenu (à propos, contact, FAQ, pages légales…).
    $title  : titre H1 de la page
    $intro  : phrase d'introduction (optionnelle)
    $crumbs : [['name' => …, 'url' => …], …] après « Accueil » ; le dernier est la page courante
    $slot   : contenu additionnel sous l'introduction (optionnel, via $extra)

    Émet aussi le BreadcrumbList correspondant au fil d'Ariane visible.
--}}
@php
    $crumbs = collect([['name' => 'Accueil', 'url' => route('welcome')]])->merge($crumbs ?? [])->values();
@endphp

<section class="border-b border-black/5 bg-cream">
    <div class="container mx-auto px-5 sm:px-6">
        <nav class="pt-6 text-[12px]" aria-label="Fil d'Ariane">
            <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-gray-500">
                @foreach ($crumbs as $crumb)
                    @unless ($loop->first)
                        <li aria-hidden="true" class="text-gray-300">/</li>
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
        </nav>

        <div class="max-w-3xl py-10 md:py-12">
            <h1 class="text-3xl font-bold leading-tight tracking-tight text-ink md:text-4xl">{{ $title }}</h1>
            @if (! empty($intro))
                <p class="mt-4 text-[15px] leading-relaxed text-gray-600 md:text-base">{{ $intro }}</p>
            @endif
            {!! $extra ?? '' !!}
        </div>
    </div>
</section>

<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => $crumbs->map(fn ($c, $i) => [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'name' => $c['name'],
        'item' => $c['url'],
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
