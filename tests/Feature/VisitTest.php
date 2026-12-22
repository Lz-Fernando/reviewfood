<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Group;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitPhoto;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitTest extends TestCase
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

    private function fakePng(string $name = 'prato.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_PNG_BASE64, true));
    }

    private function fakeWebp(string $name = 'ambiente.webp'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_WEBP_BASE64, true));
    }

    /**
     * @return array{0: User, 1: User, 2: Group, 3: Restaurant}
     */
    private function createCoupleWithRestaurant(string $restaurantName = 'Casa Toscana'): array
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $userB = User::factory()->create(['name' => 'Maria Souza', 'email' => 'maria@example.com']);

        $group = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);

        $invite = $this->groupService->invite($group, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $userB);

        $category = Category::query()->where('name', 'Italiana')->firstOrFail();

        $restaurant = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $category->id,
            'created_by_user_id' => $userA->id,
            'name' => $restaurantName,
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        return [$userA, $userB, $group, $restaurant];
    }

    public function test_first_visit_promotes_restaurant_to_visited_adds_two_participants_uses_app_timezone_and_blocks_future_date_ct_004(): void
    {
        $this->seed(CategorySeeder::class);

        // Congela o relógio às 22:30 BRT (01:30 UTC do dia seguinte!) para validar R-08 e RN-035
        Carbon::setTestNow(Carbon::create(2026, 7, 15, 22, 30, 0, 'America/Sao_Paulo'));

        $singleUser = User::factory()->create(['email' => 'solo@example.com']);
        $singleGroup = $this->groupService->createPersonalGroup($singleUser);
        $category = Category::query()->where('name', 'Italiana')->firstOrFail();

        $soloRestaurant = Restaurant::create([
            'group_id' => $singleGroup->id,
            'category_id' => $category->id,
            'created_by_user_id' => $singleUser->id,
            'name' => 'Solo Bistrô',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        // Grupo com apenas 1 membro ativo não pode registrar visita no MVP (RN-012)
        $this->actingAs($singleUser)
            ->postJson(route('restaurants.visits.store', $soloRestaurant), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('visit_date');

        [$userA, $userB, , $restaurant] = $this->createCoupleWithRestaurant();

        // Restaurante arquivado não aceita novas visitas (UC-04)
        $restaurant->update(['archived_at' => now()]);
        $this->actingAs($userA)
            ->postJson(route('restaurants.visits.store', $restaurant), [])
            ->assertStatus(422);
        $restaurant->update(['archived_at' => null]);

        // Data futura no fuso America/Sao_Paulo ('2026-07-16', embora já seja 16/07 em UTC!) deve ser bloqueada (RN-035)
        $this->actingAs($userA)
            ->postJson(route('restaurants.visits.store', $restaurant), [
                'visit_date' => '2026-07-16',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('visit_date');

        // Sem enviar visit_date: preenche automaticamente com hoje em America/Sao_Paulo ('2026-07-15')
        $response = $this->actingAs($userA)
            ->postJson(route('restaurants.visits.store', $restaurant), []);

        $response->assertCreated();

        $visit = Visit::query()->where('restaurant_id', $restaurant->id)->first();
        $this->assertNotNull($visit);
        $this->assertSame('2026-07-15', $visit->visit_date->format('Y-m-d'));

        // Restaurante promovido automaticamente para VISITED (RN-010)
        $restaurant->refresh();
        $this->assertSame(RestaurantStatus::VISITED, $restaurant->status);

        // Os 2 membros ativos foram vinculados automaticamente em visit_participants (RF-VIS-004)
        $participantIds = $visit->participants()->pluck('user_id')->all();
        $this->assertCount(2, $participantIds);
        $this->assertContains($userA->id, $participantIds);
        $this->assertContains($userB->id, $participantIds);

        // TEL-06 renderiza os dois participantes e a data correta
        $this->actingAs($userB)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Casa Toscana')
            ->assertSee('15/07/2026')
            ->assertSee('João e Maria');

        // Permite editar data para o passado e bloqueia data futura
        $this->actingAs($userB)
            ->patchJson(route('visits.update', $visit), ['visit_date' => '2026-07-10'])
            ->assertOk()
            ->assertJson(['visit_date' => '2026-07-10', 'formatted_date' => '10/07/2026']);

        $this->actingAs($userB)
            ->patchJson(route('visits.update', $visit), ['visit_date' => '2026-07-16'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('visit_date');

        Carbon::setTestNow();
    }

    public function test_visit_items_crud_calculates_decimal_subtotals_total_and_per_person_accurately_ct_005(): void
    {
        [$userA, $userB, , $restaurant] = $this->createCoupleWithRestaurant();

        $this->actingAs($userA)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-05-15',
        ])->assertCreated();

        $visit = Visit::query()->where('restaurant_id', $restaurant->id)->firstOrFail();

        // User A adiciona item usando vírgula decimal brasileira: 2 x 89,90 = 179,80 (89,90 por pessoa)
        $res1 = $this->actingAs($userA)
            ->postJson(route('visits.items.store', $visit), [
                'name' => '  Filetto   al Tartufo  ',
                'quantity' => 2,
                'unit_price' => '89,90',
            ])
            ->assertCreated();

        $item1Id = $res1->json('item_id');
        $this->assertSame(179.80, (float) $res1->json('summary.total'));
        $this->assertSame(89.90, (float) $res1->json('summary.per_person'));
        $this->assertSame('R$ 179,80', $res1->json('summary.formatted_total'));
        $this->assertSame('R$ 89,90', $res1->json('summary.formatted_per_person'));

        // Partner B adiciona segundo item: 3 x 42.50 = 127.50 -> Total = 307.30 | Por pessoa = 153.65
        $res2 = $this->actingAs($userB)
            ->postJson(route('visits.items.store', $visit), [
                'name' => 'Taça de Chianti',
                'quantity' => 3,
                'unit_price' => '42.50',
            ])
            ->assertCreated();

        $item2Id = $res2->json('item_id');
        $this->assertSame(307.30, (float) $res2->json('summary.total'));
        $this->assertSame(153.65, (float) $res2->json('summary.per_person'));
        $this->assertSame('R$ 307,30', $res2->json('summary.formatted_total'));
        $this->assertSame('R$ 153,65', $res2->json('summary.formatted_per_person'));

        // Partner B corrige Item 1 para 1 x 95,00 -> Total = 222.50 | Por pessoa = 111.25
        $resUpdate = $this->actingAs($userB)
            ->patchJson(route('visits.items.update', ['visit' => $visit->id, 'item' => $item1Id]), [
                'name' => 'Filetto Especial',
                'quantity' => 1,
                'unit_price' => '95,00',
            ])
            ->assertOk();

        $this->assertSame(222.50, (float) $resUpdate->json('summary.total'));
        $this->assertSame(111.25, (float) $resUpdate->json('summary.per_person'));

        // Remover ambos os itens retorna o resumo para "Não informado" (RN-023)
        $this->actingAs($userA)
            ->deleteJson(route('visits.items.destroy', ['visit' => $visit->id, 'item' => $item1Id]))
            ->assertOk();

        $resEmpty = $this->actingAs($userB)
            ->deleteJson(route('visits.items.destroy', ['visit' => $visit->id, 'item' => $item2Id]))
            ->assertOk();

        $this->assertFalse((bool) $resEmpty->json('summary.has_items'));
        $this->assertNull($resEmpty->json('summary.total'));
        $this->assertSame('Não informado', $resEmpty->json('summary.formatted_total'));
        $this->assertSame('Não informado', $resEmpty->json('summary.formatted_per_person'));
    }

    public function test_visit_photos_support_multiple_private_uploads_authorship_signed_urls_and_deletion_ct_011(): void
    {
        Storage::fake('photos');

        [$userA, $userB, $group, $restaurant] = $this->createCoupleWithRestaurant();
        $outsider = User::factory()->create();
        $this->groupService->createPersonalGroup($outsider);

        $this->actingAs($userA)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-06-01',
        ])->assertCreated();

        $visit = Visit::query()->where('restaurant_id', $restaurant->id)->firstOrFail();

        // Bloqueia arquivo disfarçado com extensão de imagem (magic bytes reais via finfo)
        $disguised = UploadedFile::fake()->createWithContent('falso.webp', '<?php system("whoami");');
        $this->actingAs($userA)
            ->postJson(route('visits.photos.store', $visit), [
                'photos' => [$disguised],
            ])
            ->assertStatus(422);

        // Upload múltiplo de 2 fotos válidas registrando autoria e metadados (RF-VIS-009 / RF-VIS-010)
        $uploadRes = $this->actingAs($userA)
            ->postJson(route('visits.photos.store', $visit), [
                'photos' => [
                    $this->fakePng('entrada.png'),
                    $this->fakeWebp('sobremesa.webp'),
                ],
            ])
            ->assertCreated();

        $this->assertSame(2, $uploadRes->json('photos_count'));
        $photos = VisitPhoto::query()->where('visit_id', $visit->id)->get();
        $this->assertCount(2, $photos);

        foreach ($photos as $photo) {
            $this->assertSame($userA->id, $photo->uploaded_by_user_id);
            $this->assertSame('photos', $photo->disk);
            $this->assertStringStartsWith("groups/{$group->id}/visits/{$visit->id}/", $photo->path);
            $this->assertGreaterThan(0, $photo->size_bytes);
            Storage::disk('photos')->assertExists($photo->path);
        }

        // Parceiro B acessa TEL-06 e obtém URL assinada funcional para seu uid; outsider é bloqueado
        $firstPhoto = $photos->first();
        $this->actingAs($userB);
        $signedForPartnerB = $firstPhoto->photoUrl();
        $this->assertNotNull($signedForPartnerB);

        $this->actingAs($userB)->get($signedForPartnerB)->assertOk();
        $this->actingAs($outsider)->get($signedForPartnerB)->assertForbidden();

        // Parceiro B pode excluir uma foto da visita compartilhada (RN-003), limpando o storage pós-commit
        $this->actingAs($userB)
            ->deleteJson(route('visits.photos.destroy', ['visit' => $visit->id, 'photo' => $firstPhoto->id]))
            ->assertOk()
            ->assertJson(['photos_count' => 1]);

        $this->assertDatabaseMissing('visit_photos', ['id' => $firstPhoto->id]);
        Storage::disk('photos')->assertMissing($firstPhoto->path);
        Storage::disk('photos')->assertExists($photos->last()->path);
    }

    public function test_visit_tags_sync_allows_own_tags_inline_creation_and_rejects_foreign_group_tags_ct_015(): void
    {
        [$userA, $userB, $groupA, $restaurant] = $this->createCoupleWithRestaurant();

        $outsider = User::factory()->create();
        $groupB = $this->groupService->createPersonalGroup($outsider);

        $ownTag = $groupA->tags()->create(['created_by_user_id' => $userA->id, 'name' => 'Vinho']);
        $foreignTag = $groupB->tags()->create(['created_by_user_id' => $outsider->id, 'name' => 'Tag De Outro Casal']);

        $this->actingAs($userA)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-06-05',
        ])->assertCreated();

        $visit = Visit::query()->where('restaurant_id', $restaurant->id)->firstOrFail();

        // Tentativa de anexar tag de outro grupo é bloqueada com 422 (RN-033 / CT-015)
        $this->actingAs($userA)
            ->putJson(route('visits.tags.sync', $visit), [
                'tag_ids' => [$ownTag->id, $foreignTag->id],
            ])
            ->assertStatus(422);

        $this->assertCount(0, $visit->tags()->get());

        // Marca tag existente + cria nova tag inline normalizada em uma única ação
        $syncRes = $this->actingAs($userB)
            ->putJson(route('visits.tags.sync', $visit), [
                'tag_ids' => [$ownTag->id],
                'new_tag_name' => '  Jantar   de Aniversário  ',
            ])
            ->assertOk();

        $this->assertCount(2, $syncRes->json('selected_tag_ids'));
        $this->assertDatabaseHas('tags', [
            'group_id' => $groupA->id,
            'name' => 'Jantar de Aniversário',
        ]);

        // Reenviar o mesmo nome em caixa alta reaproveita a tag existente sem duplicar (RN-008)
        $this->actingAs($userA)
            ->putJson(route('visits.tags.sync', $visit), [
                'tag_ids' => [],
                'new_tag_name' => 'JANTAR DE ANIVERSÁRIO',
            ])
            ->assertOk();

        $this->assertSame(2, $groupA->tags()->count());
        $this->assertSame(1, $visit->tags()->count());
    }

    public function test_outsider_gets_403_on_all_visit_endpoints_and_unlinked_ex_partner_has_read_only_access_ct_003(): void
    {
        [$userA, $userB, $groupA, $restaurant] = $this->createCoupleWithRestaurant();

        $outsider = User::factory()->create();
        $this->groupService->createPersonalGroup($outsider);

        $this->actingAs($userA)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-06-10',
        ])->assertCreated();

        $visit = Visit::query()->where('restaurant_id', $restaurant->id)->firstOrFail();

        // Intruso de outro grupo recebe 403 em todas as rotas (CT-003)
        $this->actingAs($outsider)->postJson(route('restaurants.visits.store', $restaurant), [])->assertForbidden();
        $this->actingAs($outsider)->get(route('visits.show', $visit))->assertForbidden();
        $this->actingAs($outsider)->patchJson(route('visits.update', $visit), ['visit_date' => '2026-06-01'])->assertForbidden();
        $this->actingAs($outsider)->deleteJson(route('visits.destroy', $visit))->assertForbidden();
        $this->actingAs($outsider)->postJson(route('visits.items.store', $visit), [
            'name' => 'Hack',
            'quantity' => 1,
            'unit_price' => 10,
        ])->assertForbidden();
        $this->actingAs($outsider)->putJson(route('visits.tags.sync', $visit), ['tag_ids' => []])->assertForbidden();

        // Após desvinculação do casal, ex-participante mantém leitura mas é bloqueado em qualquer escrita (Seção 10.4 / RNF-SEG-010)
        $this->groupService->unlinkCouple($groupA, $userA);

        $this->actingAs($userB)->get(route('visits.show', $visit))->assertOk();
        $this->actingAs($userB)->patchJson(route('visits.update', $visit), ['visit_date' => '2026-06-01'])->assertForbidden();
        $this->actingAs($userB)->deleteJson(route('visits.destroy', $visit))->assertForbidden();
        $this->actingAs($userB)->postJson(route('visits.items.store', $visit), [
            'name' => 'Bloqueado',
            'quantity' => 1,
            'unit_price' => 10,
        ])->assertForbidden();
        $this->actingAs($userB)->putJson(route('visits.tags.sync', $visit), ['tag_ids' => []])->assertForbidden();
    }

    public function test_deleting_visit_removes_children_cleans_up_storage_post_commit_and_reverts_restaurant_to_to_visit_when_last_visit_ct_016(): void
    {
        Storage::fake('photos');

        [$userA, $userB, $group, $restaurant] = $this->createCoupleWithRestaurant();

        // Registra Visita 1 e Visita 2 -> restaurante está VISITED
        $this->actingAs($userA)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-05-01',
        ])->assertCreated();

        $visit1 = Visit::query()->where('restaurant_id', $restaurant->id)->firstOrFail();

        $this->actingAs($userB)->postJson(route('restaurants.visits.store', $restaurant), [
            'visit_date' => '2026-06-01',
        ])->assertCreated();

        $visit2 = Visit::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('id', '!=', $visit1->id)
            ->firstOrFail();

        // Adiciona item, tag, foto e avaliação na Visita 1
        $tag = $group->tags()->create(['created_by_user_id' => $userA->id, 'name' => 'Inverno']);
        $visit1->tags()->attach($tag->id);

        $this->actingAs($userA)->postJson(route('visits.items.store', $visit1), [
            'name' => 'Nhoque',
            'quantity' => 2,
            'unit_price' => '64.00',
        ])->assertCreated();

        $this->actingAs($userA)->postJson(route('visits.photos.store', $visit1), [
            'photos' => [$this->fakeWebp('nhoque.webp')],
        ])->assertCreated();

        $photo1 = VisitPhoto::query()->where('visit_id', $visit1->id)->firstOrFail();
        Storage::disk('photos')->assertExists($photo1->path);

        $review1 = Review::create([
            'visit_id' => $visit1->id,
            'user_id' => $userA->id,
            'food' => 9,
            'environment' => 8,
            'service' => 9,
            'value_for_money' => 8,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);

        // Exclui Visita 1: limpa filhos no banco, remove foto física pós-commit e mantém restaurante VISITED (pois Visita 2 ainda existe)
        $this->actingAs($userB)
            ->deleteJson(route('visits.destroy', $visit1))
            ->assertOk();

        $this->assertDatabaseMissing('visits', ['id' => $visit1->id]);
        $this->assertDatabaseMissing('visit_items', ['visit_id' => $visit1->id]);
        $this->assertDatabaseMissing('visit_participants', ['visit_id' => $visit1->id]);
        $this->assertDatabaseMissing('visit_photos', ['id' => $photo1->id]);
        $this->assertDatabaseMissing('reviews', ['id' => $review1->id]);
        Storage::disk('photos')->assertMissing($photo1->path);

        $restaurant->refresh();
        $this->assertSame(RestaurantStatus::VISITED, $restaurant->status);

        // Exclui Visita 2 (última visita restante): restaurante retorna automaticamente para TO_VISIT (RN-010 / UC-09 / CT-016)
        $this->actingAs($userA)
            ->deleteJson(route('visits.destroy', $visit2))
            ->assertOk();

        $this->assertDatabaseMissing('visits', ['id' => $visit2->id]);
        $restaurant->refresh();
        $this->assertSame(RestaurantStatus::TO_VISIT, $restaurant->status);
    }
}
