@extends('front-office.layouts.app')


@section('description', 'Idées et conseils déco pour chaque pièce : salon, chambre, éclairage. Inspirez-vous et retrouvez les produits Paradis Déco livrés en Tunisie.')
@section('title', 'Inspirations déco : idées pour votre intérieur | Paradis Déco')

@section('meta')

    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">

    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="fr-tn">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="x-default">
@endsection

@section('content')
    @include('front-office.partials.page-header', [
        'title' => 'Inspirations déco',
        'intro' => 'Idées et conseils pour aménager et décorer chaque pièce de la maison.',
        'crumbs' => [['name' => 'Inspirations', 'url' => route('allinspirations')]],
    ])

    <section class="py-10 md:py-14">
        <div class="container mx-auto px-5 sm:px-6">
            <!-- Inspirations Count -->
            <div class="mb-4 sm:mb-6 flex justify-between items-center">
                <p class="text-sm sm:text-base text-gray-600">
                    <span class="font-medium text-gray-900">{{ $inspirations->total() }}</span> inspirations disponibles
                </p>
            </div>

            <!-- Inspirations Grid -->
            <div id="inspirationGrid" class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
                @forelse($inspirations as $inspiration)
                    <article class="bg-white rounded-xl overflow-hidden group transition-all duration-300 hover:shadow-lg border border-gray-100 hover:border-gray-200">
                        <!-- Image Section -->
                        <div class="relative overflow-hidden aspect-square">
                            <a href="{{ route('preview-inspiration', $inspiration->slug) }}" class="block h-full">
                                <img src="{{ $inspiration->image ? asset('storage/' . $inspiration->image) : asset('images/no-image.png') }}"
                                    alt="{{ $inspiration->title }}"
                                    class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    loading="lazy" />
                            </a>
                            <!-- Badge for New Inspirations -->
                            @if($inspiration->created_at->diffInDays(now()) < 30)
                                <div class="absolute top-2 right-2">
                                    <span class="bg-gold text-white text-xs font-semibold px-2 py-1 rounded-full shadow-sm">Nouveau</span>
                                </div>
                            @endif
                        </div>

                        <!-- Content Section -->
                        <div class="p-4">
                            <h3 class="text-base font-semibold text-gray-900 hover:text-primary transition-colors mb-1 line-clamp-2">
                                <a href="{{ route('preview-inspiration', $inspiration->slug) }}">{{ $inspiration->title }}</a>
                            </h3>
                            <p class="text-gray-500 text-xs sm:text-sm line-clamp-2 mb-2">{{ $inspiration->safe_resume ?: 'Pas de résumé disponible.' }}</p>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full text-center py-12">
                        <div class="max-w-md mx-auto">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <h3 class="text-xl font-medium text-gray-700 mb-2">Aucune inspiration trouvée</h3>
                            <p class="text-gray-500 mb-6">Revenez bientôt pour découvrir de nouvelles inspirations.</p>
                            <a href="{{ route('welcome') }}" class="inline-block px-6 py-2 bg-primary text-white rounded-lg hover:bg-primary-dark transition font-medium">
                                Retour à l'accueil
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- Pagination -->
                    @include('front-office.partials.load-more', ['paginator' => $inspirations, 'target' => 'inspirationGrid', 'label' => 'Charger plus d\'inspirations'])
        </div>
    </section>

    <!-- Newsletter -->
    <section class="py-12 sm:py-16 bg-gray-50 border-t border-gray-100">
        <div class="container mx-auto px-4 sm:px-6 max-w-4xl text-center">
            <div class="bg-white p-8 sm:p-10 rounded-xl shadow-sm border border-gray-100">
                <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-3">Restez informé</h2>
                <p class="text-gray-600 mb-6 max-w-lg mx-auto">
                    Abonnez-vous à notre newsletter pour recevoir en exclusivité nos nouveautés et inspirations.
                </p>
                <form class="flex flex-col sm:flex-row gap-3 max-w-md mx-auto">
                    <input type="email" placeholder="Votre email" class="flex-1 border border-gray-200 rounded-lg px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent shadow-sm">
                    <button type="submit" class="bg-black text-white px-6 py-3 rounded-lg font-medium hover:bg-gray-800 transition text-sm shadow-sm hover:shadow-md">
                        S'abonner
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection

@section('css')
    <style>
        /* Inspiration hover effect */
        article {
            transition: all 0.3s ease;
        }
        article:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        /* Badges */
        [class^="bg-"]:not(.bg-white):not(.bg-gray-50) {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        /* Line clamping for text */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Pagination active state */
        .pagination .active .page-link {
            background-color: #000;
            border-color: #000;
            color: white;
            font-weight: 500;
        }
        .pagination .page-link {
            color: #000;
            border: 1px solid #e5e7eb;
            padding: 0.5rem 0.75rem;
            border-radius: 0.375rem;
        }
        .pagination .page-link:hover {
            background-color: #f3f4f6;
        }

        /* Smooth transitions */
        .transition-all {
            transition-property: all;
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
            transition-duration: 150ms;
        }
    </style>
@endsection

@section('js')
    <script>
        // Hide Quill.js tooltip
        document.addEventListener('DOMContentLoaded', function () {
            const quillTooltips = document.querySelectorAll('.ql-tooltip.ql-hidden');
            quillTooltips.forEach(tooltip => {
                tooltip.style.display = 'none';
            });
        });
    </script>
@endsection
