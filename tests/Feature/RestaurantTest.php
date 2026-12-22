<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\RestaurantStatus;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Visit;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RestaurantTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private const VALID_WEBP_BASE64 = 'UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=';

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    private function fakePng(string $name = 'capa.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_PNG_BASE64, true));
    }

    private function fakeWebp(string $name = 'capa.webp'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_WEBP_BASE64, true));
    }

    public function test_create_screen_displays_default_and_own_custom_categories_only(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $groupA->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Izakaya Japonês',
            'type' => CategoryType::CUSTOM,
        ]);

        $groupB->categories()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Categoria Privada Outro Grupo',
            'type' => CategoryType::CUSTOM,
        ]);

        $this->actingAs($userA)
            ->get(route('restaurants.create'))
            ->assertOk()
            ->assertSee('Novo restaurante')
            ->assertSee('data-custom-select', false)
            ->assertSee('Italiana')
            ->assertSee('Izakaya Japonês')
            ->assertDontSee('Categorias personalizadas do grupo')
            ->assertDontSee('Categorias padrão')
            ->assertDontSee('Categoria Privada Outro Grupo');
    }

    public function test_member_can_create_restaurant_quickly_without_address_or_photo_starting_in_to_visit(): void
    {
        $this->seed(CategorySeeder::class);

        $user = User::factory()->create();
        $group = $this->groupService->createPersonalGroup($user);
        $category = Category::query()->where('name', 'Italiana')->firstOrFail();

        $response = $this->actingAs($user)->postJson(route('restaurants.store'), [
            'name' => '  Casa   Toscana  ',
            'category_id' => $category->id,
            'address' => '   ',
            'notes' => '',
        ]);

        $response->assertCreated();

        $restaurant = Restaurant::query()->where('group_id', $group->id)->first();
        $this->assertNotNull($restaurant);
        $this->assertSame('Casa Toscana', $restaurant->name);
        $this->assertSame(RestaurantStatus::TO_VISIT, $restaurant->status);
        $this->assertNull($restaurant->address);
        $this->assertNull($restaurant->notes);
        $this->assertNull($restaurant->cover_photo_disk);
        $this->assertNull($restaurant->cover_photo_path);
        $this->assertNull($restaurant->archived_at);

        // Na tela de detalhes (TEL-05), métricas ausentes exibem "Não informado", nunca zero (UC-06 / RN-023)
        $this->actingAs($user)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Casa Toscana')
            ->assertSee('Italiana')
            ->assertSee('Quero conhecer')
            ->assertSee('Não informado')
            ->assertSee('Excluir');
    }

    public function test_cover_photo_is_stored_privately_and_served_only_via_authorized_temporary_signed_url_ct_011(): void
    {
        Storage::fake('photos');
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $outsider = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($outsider);
        $category = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();

        // Rejeita arquivo malicioso disfarçado com extensão de imagem (RNF-SEG-006)
        $disguisedFile = UploadedFile::fake()->createWithContent('malicioso.webp', '<?php echo "hack";');
        $this->actingAs($userA)
            ->postJson(route('restaurants.store'), [
                'name' => 'Teste Inválido',
                'category_id' => $category->id,
                'cover_photo' => $disguisedFile,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cover_photo');

        // Aceita imagem WebP válida e armazena com nome UUID aleatório + disk/path explícitos (RN-030)
        $this->actingAs($userA)
            ->postJson(route('restaurants.store'), [
                'name' => 'Osteria del Mare',
                'category_id' => $category->id,
                'address' => 'Pinheiros, São Paulo',
                'notes' => 'Pedir mesa próxima à janela.',
                'cover_photo' => $this->fakeWebp('minha-foto-original.webp'),
            ])
            ->assertCreated();

        $restaurant = Restaurant::query()->where('group_id', $groupA->id)->firstOrFail();

        $this->assertSame('photos', $restaurant->cover_photo_disk);
        $this->assertNotNull($restaurant->cover_photo_path);
        $this->assertStringStartsWith("groups/{$groupA->id}/restaurants/", $restaurant->cover_photo_path);
        $this->assertStringEndsWith('.webp', $restaurant->cover_photo_path);
        $this->assertStringNotContainsString('minha-foto-original', $restaurant->cover_photo_path);

        Storage::disk('photos')->assertExists($restaurant->cover_photo_path);

        // Gera URL assinada autenticada para userA
        $this->actingAs($userA);
        $signedUrl = $restaurant->coverPhotoUrl(15);
        $this->assertNotNull($signedUrl);
        $this->assertStringContainsString('signature=', $signedUrl);

        // Usuário autorizado obtém a imagem privada (200 OK)
        $this->actingAs($userA)
            ->get($signedUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Usuário de outro grupo é bloqueado mesmo se interceptar a URL assinada (uid vinculado)
        $this->actingAs($outsider)
            ->get($signedUrl)
            ->assertForbidden();

        // Acesso direto sem assinatura é bloqueado (403 Invalid signature)
        $unsignedPath = "/media/photos/{$restaurant->cover_photo_path}";
        $this->actingAs($userA)
            ->get($unsignedPath)
            ->assertForbidden();

        // Após expiração do TTL de 15 minutos, a URL assinada expira (RNF-SEG-005)
        $this->travel(16)->minutes();
        $this->actingAs($userA)
            ->get($signedUrl)
            ->assertForbidden();
    }

    public function test_couple_partner_can_update_restaurant_and_replace_or_remove_cover_photo_with_storage_cleanup(): void
    {
        Storage::fake('photos');
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $partnerB = User::factory()->create(['email' => 'maria@example.com']);

        $group = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($partnerB);
        $invite = $this->groupService->invite($group, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $partnerB);

        $catItaliana = Category::query()->where('name', 'Italiana')->firstOrFail();
        $catJaponesa = Category::query()->where('name', 'Japonesa')->firstOrFail();

        $this->actingAs($userA)
            ->postJson(route('restaurants.store'), [
                'name' => 'Bistrô Inicial',
                'category_id' => $catItaliana->id,
                'cover_photo' => $this->fakePng('primeira.png'),
            ])
            ->assertCreated();

        $restaurant = Restaurant::query()->where('group_id', $group->id)->firstOrFail();
        $firstPhotoPath = $restaurant->cover_photo_path;
        Storage::disk('photos')->assertExists($firstPhotoPath);

        // Parceiro B tem permissões equivalentes (RN-003) e substitui a foto de capa
        $this->actingAs($partnerB)
            ->patchJson(route('restaurants.update', $restaurant), [
                'name' => 'Omakase do Casal',
                'category_id' => $catJaponesa->id,
                'address' => 'Rua Augusta, 900',
                'notes' => 'Excelente carta de saquês',
                'cover_photo' => $this->fakeWebp('nova.webp'),
            ])
            ->assertOk();

        $restaurant->refresh();
        $secondPhotoPath = $restaurant->cover_photo_path;

        $this->assertSame('Omakase do Casal', $restaurant->name);
        $this->assertSame($catJaponesa->id, $restaurant->category_id);
        $this->assertNotSame($firstPhotoPath, $secondPhotoPath);
        Storage::disk('photos')->assertMissing($firstPhotoPath);
        Storage::disk('photos')->assertExists($secondPhotoPath);

        // Parceiro B remove a foto de capa mantendo coerência disk=null e path=null (ck_restaurants_cover_storage)
        $this->actingAs($partnerB)
            ->patchJson(route('restaurants.update', $restaurant), [
                'name' => 'Omakase do Casal',
                'category_id' => $catJaponesa->id,
                'address' => 'Rua Augusta, 900',
                'notes' => 'Excelente carta de saquês',
                'remove_cover_photo' => true,
            ])
            ->assertOk();

        $restaurant->refresh();
        $this->assertNull($restaurant->cover_photo_disk);
        $this->assertNull($restaurant->cover_photo_path);
        Storage::disk('photos')->assertMissing($secondPhotoPath);
    }

    public function test_store_and_update_reject_custom_category_from_another_group_ct_015(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $defaultCategory = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();
        $foreignCategory = $groupB->categories()->create([
            'created_by_user_id' => $userB->id,
            'name' => 'Secreta Grupo B',
            'type' => CategoryType::CUSTOM,
        ]);

        $this->actingAs($userA)
            ->postJson(route('restaurants.store'), [
                'name' => 'Tentativa Cross-Group',
                'category_id' => $foreignCategory->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');

        $restaurant = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $defaultCategory->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Restaurante Válido',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $this->actingAs($userA)
            ->patchJson(route('restaurants.update', $restaurant), [
                'name' => 'Restaurante Válido',
                'category_id' => $foreignCategory->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');
    }

    public function test_outsider_cannot_view_edit_delete_archive_or_restore_restaurant_by_uuid_ct_003(): void
    {
        $this->seed(CategorySeeder::class);

        $owner = User::factory()->create();
        $outsider = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($owner);
        $this->groupService->createPersonalGroup($outsider);
        $category = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();

        $restaurant = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $category->id,
            'created_by_user_id' => $owner->id,
            'name' => 'Segredo do Casal A',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $this->actingAs($outsider)->get(route('restaurants.show', $restaurant))->assertForbidden();
        $this->actingAs($outsider)->get(route('restaurants.edit', $restaurant))->assertForbidden();
        $this->actingAs($outsider)->patchJson(route('restaurants.update', $restaurant), [
            'name' => 'Invadido',
            'category_id' => $category->id,
        ])->assertForbidden();
        $this->actingAs($outsider)->deleteJson(route('restaurants.destroy', $restaurant))->assertForbidden();
        $this->actingAs($outsider)->postJson(route('restaurants.archive', $restaurant))->assertForbidden();
        $this->actingAs($outsider)->postJson(route('restaurants.restore', $restaurant))->assertForbidden();
    }

    public function test_restaurant_without_visits_can_be_physically_deleted_and_cleans_up_cover_photo_ct_010(): void
    {
        Storage::fake('photos');
        $this->seed(CategorySeeder::class);

        $user = User::factory()->create();
        $group = $this->groupService->createPersonalGroup($user);
        $category = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('restaurants.store'), [
                'name' => 'Lugar Sem Visitas',
                'category_id' => $category->id,
                'cover_photo' => $this->fakeWebp('capa.webp'),
            ])
            ->assertCreated();

        $restaurant = Restaurant::query()->where('group_id', $group->id)->firstOrFail();
        $photoPath = $restaurant->cover_photo_path;
        Storage::disk('photos')->assertExists($photoPath);

        // Sem visitas: não deve arquivar (RN-024)
        $this->actingAs($user)
            ->postJson(route('restaurants.archive', $restaurant))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        // Sem visitas: exclusão física permitida e remove arquivo do storage pós-commit
        $this->actingAs($user)
            ->deleteJson(route('restaurants.destroy', $restaurant))
            ->assertOk();

        $this->assertDatabaseMissing('restaurants', ['id' => $restaurant->id]);
        Storage::disk('photos')->assertMissing($photoPath);
    }

    public function test_restaurant_with_visits_cannot_be_deleted_and_can_be_archived_and_restored_ct_010(): void
    {
        Storage::fake('photos');
        $this->seed(CategorySeeder::class);

        $user = User::factory()->create();
        $outsider = User::factory()->create();
        $group = $this->groupService->createPersonalGroup($user);
        $this->groupService->createPersonalGroup($outsider);
        $category = Category::query()->where('type', CategoryType::DEFAULT)->firstOrFail();

        $this->actingAs($user)
            ->postJson(route('restaurants.store'), [
                'name' => 'Trattoria Com Histórico',
                'category_id' => $category->id,
                'cover_photo' => $this->fakePng('historico.png'),
            ])
            ->assertCreated();

        $restaurant = Restaurant::query()->where('group_id', $group->id)->firstOrFail();
        $photoPath = $restaurant->cover_photo_path;

        $visit = Visit::create([
            'restaurant_id' => $restaurant->id,
            'created_by_user_id' => $user->id,
            'visit_date' => '2026-05-10',
        ]);
        $restaurant->update(['status' => RestaurantStatus::VISITED]);

        // Na TEL-05 com visitas, o botão exibido passa a ser "Arquivar"
        $this->actingAs($user)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('Arquivar')
            ->assertSee('10/05/2026');

        // Com visita: tentativa de exclusão física é bloqueada (RN-024 / CT-010)
        $this->actingAs($user)
            ->deleteJson(route('restaurants.destroy', $restaurant))
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseHas('restaurants', ['id' => $restaurant->id]);
        $this->assertDatabaseHas('visits', ['id' => $visit->id]);
        Storage::disk('photos')->assertExists($photoPath);

        // Arquivamento funciona e lista o restaurante na TEL-13 (Perfil > Restaurantes arquivados)
        $this->actingAs($user)
            ->postJson(route('restaurants.archive', $restaurant))
            ->assertOk();

        $restaurant->refresh();
        $this->assertNotNull($restaurant->archived_at);

        $this->actingAs($user)
            ->get(route('restaurants.archived'))
            ->assertOk()
            ->assertSee('Trattoria Com Histórico')
            ->assertSee('Restaurar');

        // Outro grupo não vê os arquivados deste grupo
        $this->actingAs($outsider)
            ->get(route('restaurants.archived'))
            ->assertOk()
            ->assertDontSee('Trattoria Com Histórico');

        // Restauração reativa o restaurante mantendo todo o histórico intacto (RF-RES-011)
        $this->actingAs($user)
            ->postJson(route('restaurants.restore', $restaurant))
            ->assertOk();

        $restaurant->refresh();
        $this->assertNull($restaurant->archived_at);
        $this->assertDatabaseHas('visits', ['id' => $visit->id]);
    }

    public function test_home_to_visit_list_shows_group_restaurants_and_supports_search_category_and_sort_ct_013(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $groupA = $this->groupService->createPersonalGroup($userA);
        $groupB = $this->groupService->createPersonalGroup($userB);

        $catItaliana = Category::query()->where('name', 'Italiana')->firstOrFail();
        $catJaponesa = Category::query()->where('name', 'Japonesa')->firstOrFail();

        $older = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Casa Toscana',
            'address' => 'Endereço oculto no card inicial',
            'status' => RestaurantStatus::TO_VISIT,
        ]);
        $older->forceFill(['created_at' => now()->subDays(5)])->save();

        $newer = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catJaponesa->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Izakaya Nori',
            'status' => RestaurantStatus::TO_VISIT,
        ]);
        $newer->forceFill(['created_at' => now()->subDay()])->save();

        // Restaurante já visitado e restaurante de outro grupo não devem aparecer em Quero conhecer
        Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Já Visitado',
            'status' => RestaurantStatus::VISITED,
        ]);

        Restaurant::create([
            'group_id' => $groupB->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userB->id,
            'name' => 'Segredo Outro Casal',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        // Listagem padrão (mais recentes primeiro) e card enxuto sem endereço (RF-NAV-004)
        $this->actingAs($userA)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Izakaya Nori', 'Casa Toscana'])
            ->assertDontSee('Endereço oculto no card inicial')
            ->assertDontSee('Já Visitado')
            ->assertDontSee('Segredo Outro Casal');

        // Ordenação mais antigos primeiro
        $this->actingAs($userA)
            ->get(route('home', ['sort' => 'oldest']))
            ->assertOk()
            ->assertSeeInOrder(['Casa Toscana', 'Izakaya Nori']);

        // Busca por nome case-insensitive
        $this->actingAs($userA)
            ->get(route('home', ['q' => 'toscana']))
            ->assertOk()
            ->assertSee('Casa Toscana')
            ->assertDontSee('Izakaya Nori');

        // Filtro por categoria
        $this->actingAs($userA)
            ->get(route('home', ['category' => $catJaponesa->id]))
            ->assertOk()
            ->assertSee('Izakaya Nori')
            ->assertDontSee('Casa Toscana');
    }
}
