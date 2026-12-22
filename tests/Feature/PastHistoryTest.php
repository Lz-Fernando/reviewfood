<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Enums\RestaurantStatus;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\VisitPhoto;
use App\Services\GroupService;
use App\Services\ReviewService;
use App\Services\VisitService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PastHistoryTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_WEBP_BASE64 = 'UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoBAAEAAwA0JaQAA3AA/vuUAAA=';

    private GroupService $groupService;

    private VisitService $visitService;

    private ReviewService $reviewService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
        $this->visitService = app(VisitService::class);
        $this->reviewService = app(ReviewService::class);
    }

    private function fakeWebp(string $name = 'memoria.webp'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::VALID_WEBP_BASE64, true));
    }

    public function test_unlinked_ex_partners_receive_empty_active_groups_and_browse_past_visits_read_only_with_filters_ct_012(): void
    {
        Storage::fake('photos');
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $userB = User::factory()->create(['name' => 'Maria Souza', 'email' => 'maria@example.com']);

        $coupleGroup = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);
        $invite = $this->groupService->invite($coupleGroup, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $userB);

        $catItaliana = Category::query()->where('name', 'Italiana')->firstOrFail();
        $catCustomCoreana = $coupleGroup->categories()->create([
            'created_by_user_id' => $userA->id,
            'name' => 'Coreana Especial',
            'type' => CategoryType::CUSTOM,
        ]);

        // 1) Restaurante visitado com avaliação revelada, item, foto e tag
        $casaToscana = Restaurant::create([
            'group_id' => $coupleGroup->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Casa Toscana',
            'address' => 'Jardins, São Paulo',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $visitRevealed = $this->visitService->create($casaToscana, $userA, '2026-05-10');
        $this->visitService->addItem($visitRevealed, $userA, [
            'name' => 'Menu Degustação',
            'quantity' => 2,
            'unit_price' => 100.00,
        ]);
        $this->visitService->syncTags($visitRevealed, $userA, [], 'Aniversário');
        $this->visitService->addPhotos($visitRevealed, $userA, [$this->fakeWebp()]);
        $this->reviewService->complete($visitRevealed, $userA, [
            'food' => 9,
            'environment' => 9,
            'service' => 9,
            'value_for_money' => 9,
            'comment' => 'Noite inesquecível!',
        ]);
        $this->reviewService->complete($visitRevealed, $userB, [
            'food' => 8,
            'environment' => 8,
            'service' => 8,
            'value_for_money' => 8,
            'comment' => 'Massa perfeita!',
        ]);

        // 2) Restaurante com categoria personalizada e visita NÃO revelada (apenas João concluiu antes de desvincular)
        $seoulBbq = Restaurant::create([
            'group_id' => $coupleGroup->id,
            'category_id' => $catCustomCoreana->id,
            'created_by_user_id' => $userB->id,
            'name' => 'Seoul BBQ',
            'status' => RestaurantStatus::TO_VISIT,
        ]);
        $visitUnrevealed = $this->visitService->create($seoulBbq, $userB, '2026-06-01');
        $secretBeforeUnlink = 'SegredoNaoReveladoAntesDaDesvinculacao999';
        $this->reviewService->complete($visitUnrevealed, $userA, [
            'food' => 4,
            'environment' => 5,
            'service' => 4,
            'value_for_money' => 5,
            'comment' => $secretBeforeUnlink,
        ]);

        // 3) Restaurante NÃO visitado (TO_VISIT) do grupo antigo -> deve ficar fora do MVP pós-desvinculação (RN-027)
        $unvisitedPlace = Restaurant::create([
            'group_id' => $coupleGroup->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Lugar Nunca Visitado',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        // Desvincula o casal via rota HTTP (UC-08)
        $this->actingAs($userA)
            ->post(route('partner.unlink'))
            ->assertRedirect('/');

        $newGroupA = $userA->fresh()->activeGroup();
        $newGroupB = $userB->fresh()->activeGroup();
        $this->assertNotNull($newGroupA);
        $this->assertNotNull($newGroupB);
        $this->assertNotSame($coupleGroup->id, $newGroupA->id);
        $this->assertNotSame($coupleGroup->id, $newGroupB->id);
        $this->assertNotSame($newGroupA->id, $newGroupB->id);

        // Listas ativas do novo grupo individual estão limpas
        $this->actingAs($userA)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Casa Toscana')
            ->assertDontSee('Lugar Nunca Visitado');

        $this->actingAs($userA)
            ->get(route('restaurants.visited'))
            ->assertOk()
            ->assertDontSee('Casa Toscana')
            ->assertDontSee('Seoul BBQ');

        // Restaurante do grupo encerrado não pode ser acessado nem editado diretamente (CT-012 / RN-027)
        $this->actingAs($userA)->get(route('restaurants.show', $unvisitedPlace))->assertForbidden();
        $this->actingAs($userA)->get(route('restaurants.show', $casaToscana))->assertForbidden();
        $this->actingAs($userA)->patchJson(route('restaurants.update', $casaToscana), [
            'name' => 'Tentativa Edição',
            'category_id' => $catItaliana->id,
        ])->assertForbidden();

        // Perfil exibe o contador correto de visitas no Histórico anterior
        $this->actingAs($userB)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Histórico anterior')
            ->assertSee('2 visita(s) de grupo(s) encerrado(s)');

        // TEL-15 (listagem): ordena da mais recente para a mais antiga e não lista restaurantes sem visita
        $this->actingAs($userB)
            ->get(route('profile.history.index'))
            ->assertOk()
            ->assertSeeInOrder(['Seoul BBQ', 'Casa Toscana'])
            ->assertDontSee('Lugar Nunca Visitado');

        // Busca textual case-insensitive em TEL-15
        $this->actingAs($userB)
            ->get(route('profile.history.index', ['q' => 'toscana']))
            ->assertOk()
            ->assertSee('Casa Toscana')
            ->assertDontSee('Seoul BBQ');

        // Filtro por categoria (incluindo categoria personalizada do grupo encerrado!)
        $this->actingAs($userB)
            ->get(route('profile.history.index', ['category' => $catCustomCoreana->id]))
            ->assertOk()
            ->assertSee('Seoul BBQ')
            ->assertDontSee('Casa Toscana');

        // Detalhe somente leitura de visita revelada (itens, tags, foto assinada e avaliações reveladas)
        $this->actingAs($userB)
            ->get(route('profile.history.show', $visitRevealed))
            ->assertOk()
            ->assertSee('Memória arquivada · Somente leitura')
            ->assertSee('Casa Toscana')
            ->assertSee('Aniversário')
            ->assertSee('Menu Degustação')
            ->assertSee('R$ 200,00')
            ->assertSee('Noite inesquecível!')
            ->assertSee('Massa perfeita!')
            ->assertSee('8,5');

        $photo = VisitPhoto::query()->where('visit_id', $visitRevealed->id)->firstOrFail();
        $this->actingAs($userB);
        $signedPhotoUrl = $photo->photoUrl();
        $this->actingAs($userB)->get($signedPhotoUrl)->assertOk();

        // Detalhe somente leitura de visita NÃO revelada mantém sigilo absoluto mesmo após desvinculação!
        $this->actingAs($userB)
            ->get(route('profile.history.show', $visitUnrevealed))
            ->assertOk()
            ->assertSee('Avaliações não reveladas')
            ->assertDontSee($secretBeforeUnlink);

        // Qualquer tentativa de mutação na visita do grupo encerrado retorna 403 (CT-012)
        $this->actingAs($userA)->deleteJson(route('visits.destroy', $visitRevealed))->assertForbidden();
        $this->actingAs($userA)->postJson(route('visits.items.store', $visitRevealed), [
            'name' => 'Bloqueado',
            'quantity' => 1,
            'unit_price' => 10,
        ])->assertForbidden();
        $this->actingAs($userB)->postJson(route('visits.review.complete', $visitUnrevealed), [
            'food' => 8,
            'environment' => 8,
            'service' => 8,
            'value_for_money' => 8,
        ])->assertForbidden();
    }

    public function test_new_partner_in_subsequent_couple_cannot_access_previous_relationship_history_rnf_seg_010(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $exPartnerB = User::factory()->create(['name' => 'Maria Ex', 'email' => 'maria@example.com']);
        $newPartnerC = User::factory()->create(['name' => 'Clara Nova', 'email' => 'clara@example.com']);

        $firstGroup = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($exPartnerB);
        $this->groupService->createPersonalGroup($newPartnerC);

        $invite1 = $this->groupService->invite($firstGroup, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite1['invitation'], $exPartnerB);

        $category = Category::query()->where('name', 'Italiana')->firstOrFail();
        $pastRestaurant = Restaurant::create([
            'group_id' => $firstGroup->id,
            'category_id' => $category->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Trattoria do Passado',
            'status' => RestaurantStatus::TO_VISIT,
        ]);
        $pastVisit = $this->visitService->create($pastRestaurant, $userA, '2026-03-10');

        // Encerra vínculo 1 e forma novo casal entre João (userA) e Clara (newPartnerC)
        $this->groupService->unlinkCouple($firstGroup, $userA);

        $secondGroup = $userA->fresh()->activeGroup();
        $invite2 = $this->groupService->invite($secondGroup, $userA, 'clara@example.com');
        $this->groupService->acceptInvitation($invite2['invitation'], $newPartnerC);

        $currentRestaurant = Restaurant::create([
            'group_id' => $secondGroup->id,
            'category_id' => $category->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Bistrô Atual',
            'status' => RestaurantStatus::TO_VISIT,
        ]);
        $currentVisit = $this->visitService->create($currentRestaurant, $userA, '2026-07-01');

        // João vê sua visita do vínculo anterior em Histórico anterior, mas NÃO a visita do grupo atual ativo
        $this->actingAs($userA)
            ->get(route('profile.history.index'))
            ->assertOk()
            ->assertSee('Trattoria do Passado')
            ->assertDontSee('Bistrô Atual');

        // Visita do grupo ativo atual não é servida pela rota de histórico encerrado
        $this->actingAs($userA)
            ->get(route('profile.history.show', $currentVisit))
            ->assertForbidden();

        // Clara (nova parceira) NÃO participou da visita do relacionamento anterior de João -> isolamento total (RNF-SEG-010)
        $this->actingAs($newPartnerC)
            ->get(route('profile.history.index'))
            ->assertOk()
            ->assertDontSee('Trattoria do Passado');

        $this->actingAs($newPartnerC)
            ->get(route('profile.history.show', $pastVisit))
            ->assertForbidden();
    }
}
