<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Configuration;
use Illuminate\Http\Request;
use App\Models\Avis;
use App\Support\SiteFaq;

class AboutController extends Controller
{
    public function index()
    {
        // Récupère la configuration du site
        $config = Configuration::first();

        // Récupère 3 catégories actives
        // Grandes catégories, dans l'ordre du back-office (les sous-catégories
        // n'ont souvent pas de visuel et leur URL dépend du parent).
        $categories = Category::active()
            ->roots()
            ->ordered()
            ->take(3)
            ->get();

        // Récupère 3 avis approuvés avec leurs produits associés
        $avis = Avis::with('product')
            ->where('approved', true)
            ->latest()
            ->take(3)
            ->get();

        return view('front-office.apropos.index', [
            'config' => $config,
            'categories' => $categories,
            'avis' => $avis
        ]);
    }

    public function faq()
    {
        return view('front-office.faq.index', [
            'groups' => SiteFaq::groups(app('site.configuration'), app('site.navigation')),
        ]);
    }

    /** Plan du site lisible (le sitemap.xml reste destiné aux moteurs). */
    public function planDuSite()
    {
        return view('front-office.plan-du-site.index', [
            'categories' => app('site.navigation'),
            'products' => \App\Models\Product::active()->orderBy('name')->get(['name', 'slug']),
            'inspirations' => \App\Models\Inspiration::active()->orderBy('title')->get(['title', 'slug']),
        ]);
    }

    public function PolitiqueConfidentialite()
    {
        return view('front-office.politique-confidentialite.index');
    }

    public function MentionsLegales()
    {
        return view('front-office.mentions-legales.index');
    }
}


