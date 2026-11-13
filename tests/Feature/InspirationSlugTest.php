<?php

namespace Tests\Feature;

use App\Models\Configuration;
use App\Models\Inspiration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InspirationSlugTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Role::findOrCreate('superadmin');

        Configuration::create([
            'site_name' => 'Paradis Déco',
            'support_email' => 'contact@example.test',
            'default_language' => 'fr',
            'currency' => 'TND',
            'shipping_cost' => 7.5,
            'free_shipping_threshold' => 120,
            'delivery_estimate_days' => 3,
            'maintenance_mode' => false,
        ]);

        $this->admin = tap(User::create([
            'name' => 'admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('secret'),
        ]))->assignRole('superadmin');
    }

    private function inspiration(string $slug = 'salon-cosy'): Inspiration
    {
        return Inspiration::create([
            'title' => 'Salon cosy',
            'slug' => $slug,
            'description' => '<p>Contenu</p>',
            'is_active' => true,
        ]);
    }

    private function save(array $payload, ?Inspiration $inspiration = null)
    {
        $payload += ['title' => 'Salon cosy', 'description' => '<p>Contenu</p>', 'is_active' => 1];

        return $inspiration
            ? $this->actingAs($this->admin)->put("/admin/paradis-deco/inspirations/{$inspiration->id}", $payload)
            : $this->actingAs($this->admin)->post('/admin/paradis-deco/inspirations', $payload);
    }

    public function test_le_slug_saisi_a_la_creation_est_normalise(): void
    {
        $this->save(['slug' => "  Salon Cosy d'Hiver  "])->assertSessionHasNoErrors();

        $this->assertSame('salon-cosy-dhiver', Inspiration::first()->slug);
    }

    public function test_sans_slug_il_est_genere_sans_collision(): void
    {
        $this->inspiration('salon-cosy');

        $this->save([])->assertSessionHasNoErrors();

        $this->assertSame('salon-cosy-2', Inspiration::latest('id')->first()->slug);
    }

    public function test_un_slug_deja_pris_est_refuse(): void
    {
        $this->inspiration('salon-cosy');

        $this->save(['title' => 'Autre', 'slug' => 'Salon Cosy'])->assertSessionHasErrors('slug');
    }

    /** Régression : le slug était recalculé depuis le titre à chaque modification. */
    public function test_changer_le_titre_ne_change_plus_l_adresse(): void
    {
        $inspiration = $this->inspiration();

        $this->save(['title' => 'Un tout autre titre', 'slug' => ''], $inspiration)->assertSessionHasNoErrors();

        $this->assertSame('salon-cosy', $inspiration->fresh()->slug);
        $this->assertSame('Un tout autre titre', $inspiration->fresh()->title);
    }

    public function test_modifier_le_slug_redirige_l_ancienne_adresse_en_301(): void
    {
        $inspiration = $this->inspiration();

        $this->save(['slug' => 'salon-cosy-hiver'], $inspiration)->assertSessionHasNoErrors();

        $this->assertSame('salon-cosy-hiver', $inspiration->fresh()->slug);
        $this->get('/inspiration/salon-cosy')
            ->assertStatus(301)
            ->assertRedirect(route('preview-inspiration', 'salon-cosy-hiver'));
        $this->get('/inspiration/salon-cosy-hiver')->assertOk();
    }

    public function test_l_ancienne_adresse_d_une_inspiration_inactive_reste_404(): void
    {
        $inspiration = $this->inspiration();
        $inspiration->changeSlug('salon-cosy-hiver');
        $inspiration->update(['is_active' => false]);

        $this->get('/inspiration/salon-cosy')->assertNotFound();
    }

    public function test_le_champ_slug_est_present_dans_les_formulaires(): void
    {
        $inspiration = $this->inspiration();

        $this->actingAs($this->admin)->get('/admin/paradis-deco/inspirations/create')
            ->assertOk()->assertSee('name="slug"', false)->assertSee('data-source="title"', false);
        $this->actingAs($this->admin)->get("/admin/paradis-deco/inspirations/{$inspiration->id}/edit")
            ->assertOk()->assertSee('value="salon-cosy"', false);
    }
}
