{{--
    Une grande catégorie de la barre de navigation, avec son méga-menu.
    $categorie : catégorie racine (activeChildren déjà chargée)

    Le panneau s'ouvre au survol comme au clavier (focus-within), sans
    JavaScript ; il est positionné par rapport au conteneur de l'en-tête,
    donc il occupe toute la largeur du site.
--}}
@php $sousCategories = $categorie->activeChildren; @endphp

<li class="group">
    <a href="{{ $categorie->url }}"
       class="relative flex items-center gap-1 whitespace-nowrap px-2.5 py-7 text-[13px] font-medium tracking-wide text-ink transition-colors hover:text-gold-dark focus:text-gold-dark focus:outline-none xl:px-4 xl:text-[14px]">
        {{ $categorie->name }}
        <span class="absolute inset-x-2.5 bottom-5 h-px origin-left scale-x-0 bg-gold transition-transform duration-300 group-hover:scale-x-100 group-focus-within:scale-x-100 xl:inset-x-4" aria-hidden="true"></span>
    </a>

    @if ($sousCategories->isNotEmpty())
        <div class="invisible absolute inset-x-5 top-full z-50 opacity-0 transition-opacity duration-200 group-hover:visible group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100 sm:inset-x-6">
            <div class="grid grid-cols-[1fr_auto] gap-10 rounded-b-2xl border border-t-0 border-black/5 bg-white p-8 shadow-[0_24px_48px_-12px_rgba(0,0,0,0.12)]">
                <div>
                    <p class="mb-4 text-base font-semibold text-ink">{{ $categorie->name }}</p>
                    <ul class="grid grid-cols-2 gap-x-10 gap-y-1 xl:grid-cols-3">
                        @foreach ($sousCategories as $sousCategorie)
                            <li>
                                <a href="{{ $sousCategorie->url }}"
                                   class="block py-1.5 text-[14px] text-gray-600 transition-colors hover:text-gold-dark focus:text-gold-dark focus:outline-none">
                                    {{ $sousCategorie->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ $categorie->url }}" class="link-arrow mt-6">
                        Tout voir <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                @if ($categorie->image)
                    <a href="{{ $categorie->url }}" class="group/visuel relative block w-64 overflow-hidden rounded-xl" tabindex="-1">
                        <img src="{{ \App\Support\ImageStorage::variantUrl($categorie->image_url, 480) }}"
                             alt="{{ $categorie->name }}" width="480" height="360" loading="lazy" decoding="async"
                             class="aspect-[4/3] h-full w-full object-cover transition-transform duration-700 group-hover/visuel:scale-105">
                        <span class="font-semibold absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent p-4 text-lg text-white">
                            Découvrir {{ $categorie->name }}
                        </span>
                    </a>
                @endif
            </div>
        </div>
    @endif
</li>
