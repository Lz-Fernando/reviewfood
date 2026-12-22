<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Group;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Visit;
use App\Services\GroupService;
use App\Services\VisitService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $groupService;

    private VisitService $visitService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
        $this->visitService = app(VisitService::class);
    }

    /**
     * @return array{0: User, 1: User, 2: Group, 3: Restaurant, 4: Visit}
     */
    private function createCoupleWithVisit(string $visitDate = '2026-06-15'): array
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
            'name' => 'Casa Toscana',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $visit = $this->visitService->create($restaurant, $userA, $visitDate);

        return [$userA, $userB, $group, $restaurant, $visit];
    }

    public function test_participant_can_save_partial_draft_and_validation_enforces_integer_0_to_10_bounds(): void
    {
        [$userA, , , , $visit] = $this->createCoupleWithVisit();

        // Notas fora do intervalo 0..10 ou decimais são rejeitadas (RN-015)
        $this->actingAs($userA)
            ->putJson(route('visits.review.save', $visit), [
                'food' => 11,
                'environment' => -1,
                'service' => 8.5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['food', 'environment', 'service']);

        // Salva rascunho parcial apenas com Comida e Comentário (RF-AVA-004)
        $draftRes = $this->actingAs($userA)
            ->putJson(route('visits.review.save', $visit), [
                'food' => 9,
                'comment' => '  Massa fresca impecável!  ',
            ])
            ->assertOk();

        $this->assertSame('PENDING', $draftRes->json('review_state.state'));
        $this->assertSame('DRAFT', $draftRes->json('review_state.my_review.status'));
        $this->assertSame(9, $draftRes->json('review_state.my_review.food'));
        $this->assertNull($draftRes->json('review_state.my_review.environment'));
        $this->assertSame('Massa fresca impecável!', $draftRes->json('review_state.my_review.comment'));

        // Tentar concluir sem ter preenchido todas as 4 notas retorna 422 nos critérios faltantes
        $this->actingAs($userA)
            ->postJson(route('visits.review.complete', $visit), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['environment', 'service', 'value_for_money']);
    }

    public function test_completed_review_by_partner_a_is_strictly_absent_from_html_and_json_returned_to_partner_b_ct_006(): void
    {
        [$userA, $userB, , $restaurant, $visit] = $this->createCoupleWithVisit();

        $secretComment = 'SegredoUltraConfidencialDoJoao98765';

        // João conclui sua avaliação primeiro
        $resA = $this->actingAs($userA)
            ->postJson(route('visits.review.complete', $visit), [
                'food' => 3,
                'environment' => 4,
                'service' => 2,
                'value_for_money' => 5,
                'comment' => $secretComment,
            ])
            ->assertOk();

        $this->assertSame('WAITING_PARTNER', $resA->json('review_state.state'));
        $this->assertFalse((bool) $resA->json('review_state.is_revealed'));

        // 1) Maria abre a página HTML da visita (TEL-06): comentário e notas de João NÃO podem existir no HTML!
        $htmlVisitB = $this->actingAs($userB)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertDontSee($secretComment);

        // Confirma também inspecionando o JSON inicial embutido no HTML retornado para Maria
        $content = $htmlVisitB->getContent();
        $this->assertStringNotContainsString($secretComment, (string) $content);
        $this->assertStringNotContainsString('"formatted_average":"3,5"', (string) $content);

        // 2) Maria salva um rascunho via JSON: o payload JSON retornado a Maria exibe apenas has_completed=true, sem notas/comentário
        $jsonB = $this->actingAs($userB)
            ->putJson(route('visits.review.save', $visit), [
                'food' => 10,
            ])
            ->assertOk();

        $partnerPayload = $jsonB->json('review_state.partner');
        $this->assertTrue((bool) $partnerPayload['has_completed']);
        $this->assertArrayNotHasKey('food', $partnerPayload);
        $this->assertArrayNotHasKey('environment', $partnerPayload);
        $this->assertArrayNotHasKey('service', $partnerPayload);
        $this->assertArrayNotHasKey('value_for_money', $partnerPayload);
        $this->assertArrayNotHasKey('comment', $partnerPayload);
        $this->assertArrayNotHasKey('individual_average', $partnerPayload);
        $this->assertNull($jsonB->json('review_state.averages'));

        // 3) Na página do restaurante (TEL-05), visita não revelada NÃO alimenta a nota consolidada (RN-018)
        $this->actingAs($userB)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertDontSee($secretComment)
            ->assertDontSee('3,5');
    }

    public function test_partner_who_completed_first_can_edit_review_before_revelation_without_revealing(): void
    {
        [$userA, $userB, , , $visit] = $this->createCoupleWithVisit();

        $this->actingAs($userA)
            ->postJson(route('visits.review.complete', $visit), [
                'food' => 6,
                'environment' => 6,
                'service' => 6,
                'value_for_money' => 6,
                'comment' => 'Primeira impressão',
            ])
            ->assertOk();

        // João altera sua avaliação enquanto Maria ainda não concluiu (RF-AVA-007)
        $editedRes = $this->actingAs($userA)
            ->postJson(route('visits.review.complete', $visit), [
                'food' => 8,
                'environment' => 8,
                'service' => 8,
                'value_for_money' => 8,
                'comment' => 'Impressão revisada em segredo',
            ])
            ->assertOk();

        $this->assertSame('WAITING_PARTNER', $editedRes->json('review_state.state'));
        $this->assertFalse((bool) $editedRes->json('review_state.is_revealed'));
        $this->assertSame('8,0', $editedRes->json('review_state.my_review.formatted_average'));

        // Continua oculto para Maria
        $this->actingAs($userB)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertDontSee('Impressão revisada em segredo');
    }

    public function test_when_partner_b_completes_both_reviews_reveal_simultaneously_and_calculate_averages_ct_007(): void
    {
        [$userA, $userB, , $restaurant, $visit1] = $this->createCoupleWithVisit('2026-05-10');

        // João conclui na Visita 1: (10 + 8 + 9 + 9) / 4 = 9.0
        $this->actingAs($userA)
            ->postJson(route('visits.review.complete', $visit1), [
                'food' => 10,
                'environment' => 8,
                'service' => 9,
                'value_for_money' => 9,
                'comment' => 'Risoto memorável!',
            ])
            ->assertOk();

        // Maria salva rascunho completo e em seguida aciona /complete sem precisar reenviar os campos
        $this->actingAs($userB)
            ->putJson(route('visits.review.save', $visit1), [
                'food' => 8,
                'environment' => 8,
                'service' => 7,
                'value_for_money' => 9,
                'comment' => 'Carta de vinhos excelente!',
            ])
            ->assertOk();

        // Maria conclui: (8 + 8 + 7 + 9) / 4 = 8.0 -> Revelação simultânea! Média da visita = (9.0 + 8.0) / 2 = 8.5
        $revealRes = $this->actingAs($userB)
            ->postJson(route('visits.review.complete', $visit1), [])
            ->assertOk();

        $this->assertTrue((bool) $revealRes->json('review_state.is_revealed'));
        $this->assertSame('REVEALED', $revealRes->json('review_state.state'));
        $this->assertSame('8,0', $revealRes->json('review_state.my_review.formatted_average'));
        $this->assertSame('9,0', $revealRes->json('review_state.partner.formatted_average'));
        $this->assertSame('Risoto memorável!', $revealRes->json('review_state.partner.comment'));
        $this->assertSame('8,5', $revealRes->json('review_state.averages.formatted_overall'));
        $this->assertSame('9,0', $revealRes->json('review_state.averages.criteria.food.formatted'));
        $this->assertSame('8,0', $revealRes->json('review_state.averages.criteria.environment.formatted'));
        $this->assertSame('8,0', $revealRes->json('review_state.averages.criteria.service.formatted'));
        $this->assertSame('9,0', $revealRes->json('review_state.averages.criteria.value_for_money.formatted'));

        // João também passa a ver imediatamente a avaliação de Maria na TEL-06
        $this->actingAs($userA)
            ->get(route('visits.show', $visit1))
            ->assertOk()
            ->assertSee('Carta de vinhos excelente!')
            ->assertSee('8,5');

        // Registra Visita 2 revelada com média 6.0 -> Média histórica do restaurante = (8.5 + 6.0) / 2 = 7.25 -> exibida "7,3" (RN-028)
        $visit2 = $this->visitService->create($restaurant, $userA, '2026-06-10');
        $this->actingAs($userA)->postJson(route('visits.review.complete', $visit2), [
            'food' => 6,
            'environment' => 6,
            'service' => 6,
            'value_for_money' => 6,
        ])->assertOk();
        $this->actingAs($userB)->postJson(route('visits.review.complete', $visit2), [
            'food' => 6,
            'environment' => 6,
            'service' => 6,
            'value_for_money' => 6,
        ])->assertOk();

        $this->actingAs($userA)
            ->get(route('restaurants.show', $restaurant))
            ->assertOk()
            ->assertSee('7,3');

        $this->actingAs($userA)
            ->get(route('restaurants.visited'))
            ->assertOk()
            ->assertSee('7,3');
    }

    public function test_editing_review_after_revelation_recalculates_averages_without_rehiding_ct_008(): void
    {
        [$userA, $userB, , , $visit] = $this->createCoupleWithVisit();

        // Ambos concluem: João = 8.0, Maria = 8.0 -> Média da visita = 8.0
        $this->actingAs($userA)->postJson(route('visits.review.complete', $visit), [
            'food' => 8,
            'environment' => 8,
            'service' => 8,
            'value_for_money' => 8,
            'comment' => 'Muito bom',
        ])->assertOk();

        $this->actingAs($userB)->postJson(route('visits.review.complete', $visit), [
            'food' => 8,
            'environment' => 8,
            'service' => 8,
            'value_for_money' => 8,
            'comment' => 'Adorei',
        ])->assertOk();

        // Após revelada, João edita suas notas para 10 em tudo (tanto via /complete quanto via PUT /review):
        // O status permanece COMPLETED, NÃO reoculta a visita e recalcula a média para (10.0 + 8.0) / 2 = 9.0 (RN-019 / CT-008)
        $updatedViaPut = $this->actingAs($userA)
            ->putJson(route('visits.review.save', $visit), [
                'food' => 10,
                'environment' => 10,
                'service' => 10,
                'value_for_money' => 10,
                'comment' => 'Perfeito após refletir melhor!',
            ])
            ->assertOk();

        $this->assertTrue((bool) $updatedViaPut->json('review_state.is_revealed'));
        $this->assertSame('REVEALED', $updatedViaPut->json('review_state.state'));
        $this->assertSame(ReviewStatus::COMPLETED->value, $updatedViaPut->json('review_state.my_review.status'));
        $this->assertSame('10,0', $updatedViaPut->json('review_state.my_review.formatted_average'));
        $this->assertSame('9,0', $updatedViaPut->json('review_state.averages.formatted_overall'));

        // Maria continua vendo tudo revelado com a nova média 9,0 e o novo comentário
        $this->actingAs($userB)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Perfeito após refletir melhor!')
            ->assertSee('9,0');
    }

    public function test_outsider_and_unlinked_ex_partner_cannot_modify_reviews_ct_003(): void
    {
        [$userA, $userB, $group, , $visit] = $this->createCoupleWithVisit();

        $outsider = User::factory()->create();
        $this->groupService->createPersonalGroup($outsider);

        // Intruso de outro grupo recebe 403
        $this->actingAs($outsider)
            ->putJson(route('visits.review.save', $visit), ['food' => 5])
            ->assertForbidden();

        $this->actingAs($outsider)
            ->postJson(route('visits.review.complete', $visit), [
                'food' => 5,
                'environment' => 5,
                'service' => 5,
                'value_for_money' => 5,
            ])
            ->assertForbidden();

        // Concluem a avaliação antes de desvincular
        $this->actingAs($userA)->postJson(route('visits.review.complete', $visit), [
            'food' => 9,
            'environment' => 9,
            'service' => 9,
            'value_for_money' => 9,
            'comment' => 'Memória preservada',
        ])->assertOk();

        $this->actingAs($userB)->postJson(route('visits.review.complete', $visit), [
            'food' => 9,
            'environment' => 9,
            'service' => 9,
            'value_for_money' => 9,
        ])->assertOk();

        // Desvincula o casal (UC-08): leitura histórica permanece permitida, escrita bloqueada com 403 (RNF-SEG-010)
        $this->groupService->unlinkCouple($group, $userA);

        $this->actingAs($userB)
            ->get(route('visits.show', $visit))
            ->assertOk()
            ->assertSee('Memória preservada');

        $this->actingAs($userB)
            ->putJson(route('visits.review.save', $visit), [
                'food' => 1,
                'environment' => 1,
                'service' => 1,
                'value_for_money' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($userB)
            ->postJson(route('visits.review.complete', $visit), [
                'food' => 1,
                'environment' => 1,
                'service' => 1,
                'value_for_money' => 1,
            ])
            ->assertForbidden();
    }
}
