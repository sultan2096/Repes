<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Permission;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationContentTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $roleCode): User
    {
        $definition = config('access.roles.'.$roleCode);
        $role = Role::firstOrCreate(['code' => $roleCode], ['label' => $definition['label']]);
        $codes = $definition['permissions'] === '*' ? array_column(config('access.permissions'), 'code') : $definition['permissions'];
        $permIds = [];
        foreach ($codes as $code) {
            $permIds[] = Permission::firstOrCreate(['code' => $code], ['label' => $code, 'module' => 'X'])->id;
        }
        $role->permissions()->sync($permIds);

        return User::factory()->create([
            'role_id' => $role->id,
            'two_factor_secret' => 'x',
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_crud_complet_evenements(): void
    {
        $editeur = $this->user('resp_communication');

        // Création.
        $this->actingAs($editeur)->post(route('admin.content.events.store'), [
            'title_fr' => 'Forum de la pêche', 'starts_at' => '2026-03-15 09:00',
            'location' => 'Dakar', 'is_published' => '1',
        ]);
        $event = Event::where('title_fr', 'Forum de la pêche')->firstOrFail();

        // Modification : correction du titre et du lieu, dépublication.
        $this->actingAs($editeur)->patch(route('admin.content.events.update', $event), [
            'title_fr' => 'Forum national de la pêche', 'starts_at' => '2026-03-15 09:00',
            'location' => 'Saint-Louis',
        ]);
        $event->refresh();
        $this->assertSame('Forum national de la pêche', $event->title_fr);
        $this->assertSame('Saint-Louis', $event->location);
        $this->assertFalse((bool) $event->is_published);

        // Suppression réelle.
        $this->actingAs($editeur)->delete(route('admin.content.events.destroy', $event));
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_galerie_edition_et_suppression(): void
    {
        $editeur = $this->user('resp_communication');
        $item = GalleryItem::create([
            'title_fr' => 'Photo', 'image_path' => 'gallery/test.jpg',
            'is_published' => true, 'sort_order' => 1,
        ]);

        // Retrait de la publication et mise à jour du titre.
        $this->actingAs($editeur)->patch(route('admin.content.gallery.update', $item), [
            'title_fr' => 'Pirogues au port', 'sort_order' => 3,
        ]);
        $item->refresh();
        $this->assertSame('Pirogues au port', $item->title_fr);
        $this->assertFalse((bool) $item->is_published);

        // Suppression.
        $this->actingAs($editeur)->delete(route('admin.content.gallery.destroy', $item));
        $this->assertDatabaseMissing('gallery_items', ['id' => $item->id]);
    }

    public function test_previsualisation_article_brouillon(): void
    {
        $editeur = $this->user('resp_communication');
        $post = Post::create([
            'title_fr' => 'Brouillon à prévisualiser', 'body_fr' => 'Contenu du brouillon',
            'status' => 'draft', 'author_id' => $editeur->id,
        ]);

        // Le brouillon est invisible publiquement…
        $this->get(route('portal.post', $post))->assertNotFound();
        // …mais prévisualisable par le responsable communication avec le gabarit public.
        $response = $this->actingAs($editeur)->get(route('admin.content.posts.preview', $post));
        $response->assertOk();
        $response->assertSee('Brouillon à prévisualiser');
        $response->assertSee('Contenu du brouillon');
    }

    public function test_permissions_communication(): void
    {
        $agent = $this->user('agent');
        $editeur = $this->user('resp_communication');
        $post = Post::create([
            'title_fr' => 'Titre', 'body_fr' => 'Corps', 'status' => 'draft', 'author_id' => $editeur->id,
        ]);
        $event = Event::create(['title_fr' => 'E', 'starts_at' => now()]);

        // Un agent ne peut ni prévisualiser, ni modifier, ni supprimer.
        $this->actingAs($agent)->get(route('admin.content.posts.preview', $post))->assertForbidden();
        $this->actingAs($agent)->patch(route('admin.content.events.update', $event), [
            'title_fr' => 'x', 'starts_at' => now(),
        ])->assertForbidden();
        $this->actingAs($agent)->delete(route('admin.content.events.destroy', $event))->assertForbidden();
    }
}
