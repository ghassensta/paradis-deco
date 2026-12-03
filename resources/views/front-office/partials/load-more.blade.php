{{--
    « Charger plus » au défilement, à la place de la pagination numérotée.
    $paginator : LengthAwarePaginator de la liste
    $target    : id de la grille dont les éléments sont ajoutés
    $label     : texte du bouton (ex. « Charger plus de produits »)

    Le bouton est un vrai lien vers ?page=N+1 (rel="next") : sans JavaScript
    il mène à la page suivante, et les moteurs continuent de parcourir toutes
    les pages. Avec JavaScript, la page suivante est récupérée et ses éléments
    ajoutés à la grille, automatiquement quand le bouton approche de l'écran.
--}}
@if ($paginator->hasPages())
    <div class="js-load-more mt-12 flex flex-col items-center gap-3 border-t border-black/5 pt-10"
         data-target="{{ $target }}">
        <p class="js-load-more-count text-[13px] text-gray-500" aria-live="polite">
            {{ $paginator->lastItem() }} sur {{ $paginator->total() }}
        </p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
               class="js-load-more-link inline-flex items-center gap-2 rounded-lg border border-gold px-6 py-3 text-[14px] font-semibold text-gold-dark transition-colors hover:bg-gold hover:text-white">
                <span class="js-load-more-label">{{ $label ?? 'Charger plus' }}</span>
                <svg class="js-load-more-spinner hidden h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8h8a8 8 0 01-8 8 8 8 0 01-8-8z"></path>
                </svg>
            </a>
        @endif
    </div>

    @once
        <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.js-load-more').forEach((box) => {
                const grid = document.getElementById(box.dataset.target);
                const count = box.querySelector('.js-load-more-count');
                let link = box.querySelector('.js-load-more-link');
                let loading = false;
                let failed = false;

                if (!grid || !link) return;

                const load = async () => {
                    if (loading || !link) return;
                    loading = true;
                    link.querySelector('.js-load-more-spinner')?.classList.remove('hidden');
                    link.setAttribute('aria-busy', 'true');

                    try {
                        const res = await fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (!res.ok) throw new Error(res.status);
                        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                        const nextGrid = doc.getElementById(box.dataset.target);
                        const nextBox = doc.querySelector('.js-load-more');

                        if (nextGrid) {
                            grid.append(...Array.from(nextGrid.children));
                        }

                        const nextCount = nextBox?.querySelector('.js-load-more-count');
                        if (nextCount && count) count.textContent = nextCount.textContent.trim();

                        const nextLink = nextBox?.querySelector('.js-load-more-link');
                        if (nextLink) {
                            link.href = nextLink.getAttribute('href');
                        } else {
                            link.remove();
                            link = null;
                            observer?.disconnect();
                        }
                    } catch (e) {
                        // En cas d'échec, le lien reste cliquable et mène à la page suivante.
                        observer?.disconnect();
                        failed = true;
                    } finally {
                        loading = false;
                        if (link) {
                            link.querySelector('.js-load-more-spinner')?.classList.add('hidden');
                            link.removeAttribute('aria-busy');
                            // Bouton encore visible après l'ajout (écran haut) : on enchaîne.
                            if (!failed && box.getBoundingClientRect().top < window.innerHeight + 600) {
                                setTimeout(load, 100);
                            }
                        }
                    }
                };

                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    load();
                });

                // Chargement automatique quand le bouton approche du bas de l'écran.
                const observer = 'IntersectionObserver' in window
                    ? new IntersectionObserver((entries) => {
                        if (entries.some((entry) => entry.isIntersecting)) load();
                    }, { rootMargin: '600px 0px' })
                    : null;
                observer?.observe(box);
            });
        });
        </script>
    @endonce
@endif
