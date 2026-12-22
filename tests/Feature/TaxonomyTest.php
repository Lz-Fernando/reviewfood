<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\RestaurantStatus;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\User;
use App\Rules\ValidGroupCategory;
use App\Rules\ValidGroupTag;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class TaxonomyTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    public function test_available_for_group_scope_returns_defaults_and_own_custom_categories_only(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $customA = $groupA->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Coreana',
            'type' => CategoryType::CUSTOM,
        ]);

        $customB = $groupB->categories()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Peruana',
            'type' => CategoryType::CUSTOM,
        ]);

        $availableIds = Category::query()
            ->availableForGroup($groupA)
            ->pluck('id')
            ->all();

        $this->assertCount(16, $availableIds);
        $this->assertContains($customA->id, $availableIds);
        $this->assertNotContains($customB->id, $availableIds);

        // Garante que o agrupamento de parênteses do OR não vaza ao encadear filtros extras
        $filtered = Category::query()
            ->availableForGroup($groupA)
            ->where('name', 'Peruana')
            ->count();

        $this->assertSame(0, $filtered);
    }

    public function test_taxonomies_screen_renders_default_and_own_group_items_only(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $groupA->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Bistrô Francês',
            'type' => CategoryType::CUSTOM,
        ]);
        $groupA->tags()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Aniversário',
        ]);

        $groupB->categories()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Categoria Secreta Outro Casal',
            'type' => CategoryType::CUSTOM,
        ]);
        $groupB->tags()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Tag Secreta Outro Casal',
        ]);

        $this->actingAs($userA)
            ->get(route('taxonomies.index'))
            ->assertOk()
            ->assertSee('Pizzaria')
            ->assertSee('Bistrô Francês')
            ->assertSee('Aniversário')
            ->assertDontSee('Categoria Secreta Outro Casal')
            ->assertDontSee('Tag Secreta Outro Casal');
    }

    public function test_couple_members_have_equal_permissions_to_create_rename_and_delete_custom_category(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $group = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);
        $invite = $this->groupService->invite($group, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $userB);

        $this->actingAs($userA)
            ->postJson(route('categories.store'), ['name' => '  Comida   Coreana  '])
            ->assertCreated();

        $category = $group->categories()->where('name', 'Comida Coreana')->first();
        $this->assertNotNull($category);
        $this->assertSame(CategoryType::CUSTOM, $category->type);

        $this->actingAs($userB)
            ->patchJson(route('categories.update', $category), ['name' => 'Culinária Coreana'])
            ->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Culinária Coreana',
        ]);

        $this->actingAs($userB)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('taxonomies.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_custom_category_rejects_case_insensitive_duplicates_against_default_and_same_group(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);

        // Não pode duplicar categoria DEFAULT global ("Pizzaria")
        $this->actingAs($userA)
            ->postJson(route('categories.store'), ['name' => '  pizzaria  '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($userA)
            ->postJson(route('categories.store'), ['name' => 'Coreana'])
            ->assertCreated();

        // Não pode duplicar categoria CUSTOM do próprio grupo
        $this->actingAs($userA)
            ->postJson(route('categories.store'), ['name' => 'COREANA'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // Outro grupo pode ter sua própria categoria com o mesmo nome
        $this->actingAs($userB)
            ->postJson(route('categories.store'), ['name' => 'Coreana'])
            ->assertCreated();
    }

    public function test_default_and_other_group_categories_cannot_be_edited_or_deleted(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $outsider = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($outsider);

        $defaultCategory = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();
        $customA = $groupA->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Coreana',
            'type' => CategoryType::CUSTOM,
        ]);

        // Categoria DEFAULT é somente leitura (RF-CAT-001)
        $this->actingAs($userA)
            ->patchJson(route('categories.update', $defaultCategory), ['name' => 'Alterada'])
            ->assertForbidden();

        $this->actingAs($userA)
            ->delete(route('categories.destroy', $defaultCategory))
            ->assertForbidden();

        // Intruso de outro grupo não pode editar/excluir (RNF-SEG-003)
        $this->actingAs($outsider)
            ->patchJson(route('categories.update', $customA), ['name' => 'Hack'])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->delete(route('categories.destroy', $customA))
            ->assertForbidden();
    }

    public function test_custom_category_linked_to_restaurant_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $group = $this->groupService->createPersonalGroup($user);

        $category = $group->categories()->create([
            'created_by_user_id' => $user->id,
            'name' => 'Bistrô',
            'type' => CategoryType::CUSTOM,
        ]);

        Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $category->id,
            'created_by_user_id' => $user->id,
            'name' => 'Le Petit',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $this->actingAs($user)
            ->delete(route('categories.destroy', $category))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_tags_crud_enforces_case_insensitive_uniqueness_and_group_authorization(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $partnerA = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create();

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($partnerA);
        $this->groupService->createPersonalGroup($outsider);

        $invite = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $partnerA);

        $this->actingAs($userA)
            ->postJson(route('tags.store'), ['name' => '  Vista   Bonita  '])
            ->assertCreated();

        $tag = $groupA->tags()->where('name', 'Vista Bonita')->first();
        $this->assertNotNull($tag);

        $this->actingAs($userA)
            ->postJson(route('tags.store'), ['name' => 'VISTA BONITA'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // Outro grupo pode criar tag com mesmo nome
        $this->actingAs($outsider)
            ->postJson(route('tags.store'), ['name' => 'Vista Bonita'])
            ->assertCreated();

        // Intruso bloqueado
        $this->actingAs($outsider)
            ->patchJson(route('tags.update', $tag), ['name' => 'Invadida'])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->delete(route('tags.destroy', $tag))
            ->assertForbidden();

        // Parceiro do mesmo grupo tem permissões equivalentes (RN-003)
        $this->actingAs($partnerA)
            ->patchJson(route('tags.update', $tag), ['name' => 'Jantar Romântico'])
            ->assertOk();

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => 'Jantar Romântico',
        ]);

        $this->actingAs($partnerA)
            ->delete(route('tags.destroy', $tag))
            ->assertRedirect(route('taxonomies.index'));

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
    }

    public function test_cross_group_validation_rules_reject_foreign_categories_and_tags_ct_015(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $defaultCategory = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();
        $ownCustomCategory = $groupA->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Coreana',
            'type' => CategoryType::CUSTOM,
        ]);
        $foreignCustomCategory = $groupB->categories()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Peruana',
            'type' => CategoryType::CUSTOM,
        ]);

        $ownTag = $groupA->tags()->create(['created_by_user_id' => $userA->id, 'name' => 'Date']);
        $foreignTag = $groupB->tags()->create(['created_by_user_id' => $userB->id, 'name' => 'Secreto']);

        $categoryRule = new ValidGroupCategory($groupA);
        $tagRule = new ValidGroupTag($groupA);

        $this->assertTrue(Validator::make(['category_id' => $defaultCategory->id], ['category_id' => [$categoryRule]])->passes());
        $this->assertTrue(Validator::make(['category_id' => $ownCustomCategory->id], ['category_id' => [$categoryRule]])->passes());
        $this->assertFalse(Validator::make(['category_id' => $foreignCustomCategory->id], ['category_id' => [$categoryRule]])->passes());
        $this->assertFalse(Validator::make(['category_id' => (string) Str::uuid()], ['category_id' => [$categoryRule]])->passes());

        $this->assertTrue(Validator::make(['tag_id' => $ownTag->id], ['tag_id' => [$tagRule]])->passes());
        $this->assertFalse(Validator::make(['tag_id' => $foreignTag->id], ['tag_id' => [$tagRule]])->passes());
        $this->assertFalse(Validator::make(['tag_id' => (string) Str::uuid()], ['tag_id' => [$tagRule]])->passes());
    }
}
