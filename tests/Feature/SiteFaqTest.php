<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Configuration;
use App\Models\Inspiration;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteFaqTest extends TestCase
{
    use RefreshDatabase;

    private Configuration $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = Configuration::create([
            'site_name' => 'Paradis Déco',
            'support_email' => 'contact@example.test',
            'support_phone' => '99 111 222',
            'default_language' => 'fr',
            'currency' => 'TND',
            'shipping_cost' => 8,
            'free_shipping_threshold' => 500,
            'delivery_estimate_days' => 3,
            'maintenance_mode' => false,
        ]);

        Category::create(['name' => 'Lampes', 'slug' => 'lampes', 'image' => 'x.webp', 'is_active' => true]);
    }

    public function test_la_faq_reprend_les_valeurs_de_l_administration(): void
    {
        $this->get('/faq')
            ->assertOk()
            ->assertSee('Les frais de livraison sont de 8 DT par commande.')
            ->assertSee('La livraison est offerte dès 500 DT')
            ->assertSee('sous 3 jours environ')
            ->assertSee('99 111 222')
            ->assertSee('Paiement à la livraison')
            ->assertSee(route('categorie.produits', 'lampes'), false);
    }

    public function test_une_information_absente_n_est_pas_inventee(): void
    {
        $this->config->update(['free_shipping_threshold' => 0, 'delivery_estimate_days' => 0, 'support_phone' => null]);

        $html = $this->get('/faq')->assertOk()->getContent();

        $this->assertStringNotContainsString('offerte dès', $html);
        $this->assertStringNotContainsString('Quel est le délai de livraison', $html);
        $this->assertStringNotContainsString('tel:', $html);
    }

    /** L'ancien balisage contenait un commentaire JavaScript : JSON invalide. */
    public function test_le_balisage_faqpage_est_valide_et_identique_a_la_page(): void
    {
        $html = $this->get('/faq')->assertOk()->getContent();

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
        $schemas = collect($blocks[1])->map(fn ($json) => json_decode($json, true));

        $this->assertNotContains(null, $schemas->all(), 'Chaque bloc JSON-LD doit être du JSON valide.');

        $faq = $schemas->firstWhere('@type', 'FAQPage');

        $this->assertGreaterThanOrEqual(10, count($faq['mainEntity']));

        foreach ($faq['mainEntity'] as $question) {
            $this->assertStringContainsString(e($question['name']), $html);
            $this->assertStringNotContainsString('<', $question['acceptedAnswer']['text']);
        }
    }

    public function test_aucune_coordonnee_fictive_sur_les_pages_statiques(): void
    {
        foreach (['/', '/faq', '/contact', '/a-propos', '/mentions-legales', '/politique-confidentialite'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            foreach (['73 000', 'paradisdeco.tn', 'Habib Thameur', 'votresite'] as $fake) {
                $this->assertStringNotContainsString($fake, $html, "$url contient « $fake »");
            }
        }
    }

    public function test_le_maillage_relie_faq_produits_et_inspirations(): void
    {
        $category = Category::first();
        Product::create([
            'name' => 'Lampe dorée', 'slug' => 'lampe-doree', 'description' => 'x', 'price' => 65, 'stock' => 4,
            'is_active' => true, 'category_ids' => [$category->id], 'images' => [],
        ]);
        Inspiration::create(['title' => 'Salon cosy', 'slug' => 'salon-cosy', 'description' => '<p>x</p>', 'is_active' => true]);

        $this->get('/faq')->assertSee(route('preview-inspiration', 'salon-cosy'), false);
        $this->get('/article/lampe-doree')
            ->assertSee(route('preview-inspiration', 'salon-cosy'), false)
            ->assertSee(route('faq') . '#livraison', false);
        $this->get('/inspiration/salon-cosy')
            ->assertSee(route('preview-article', 'lampe-doree'), false)
            ->assertSee(route('categorie.produits', 'lampes'), false);
    }

    public function test_llms_txt_expose_les_informations_pratiques(): void
    {
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('## Informations pratiques')
            ->assertSee('Les frais de livraison sont de 8 DT par commande.');
    }
}
