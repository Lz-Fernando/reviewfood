<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitItem;
use App\Models\VisitParticipant;
use App\Services\GroupService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantPreferenceAndListTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    public function test_favorite_and_would_not_return_are_mutually_exclusive_per_user_without_affecting_partner_ct_009(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $partnerB = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create(['email' => 'intruso@example.com']);

        $group = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($partnerB);
        $this->groupService->createPersonalGroup($outsider);

        $invite = $this->groupService->invite($group, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $partnerB);

        $category = Category::query()->where('name', 'Italiana')->firstOrFail();
        $restaurant = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $category->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Casa Toscana',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        // Intruso de outro grupo recebe 403
        $this->actingAs($outsider)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'favorite'])
            ->assertForbidden();

        // Enviar explicitamente favorite=true e would_not_return=true ao mesmo tempo é rejeitado (422)
        $this->actingAs($userA)
            ->putJson(route('restaurants.preference.update', $restaurant), [
                'favorite' => true,
                'would_not_return' => true,
            ])
            ->assertStatus(422);

        // User A marca como Favorito
        $this->actingAs($userA)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'favorite'])
            ->assertOk()
            ->assertJson([
                'favorite' => true,
                'would_not_return' => false,
            ]);

        // User A alterna para Não voltaria -> remove automaticamente Favorito (RF-RES-007)
        $this->actingAs($userA)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'would_not_return'])
            ->assertOk()
            ->assertJson([
                'favorite' => false,
                'would_not_return' => true,
            ]);

        // User A volta a marcar Favorito e Partner B marca Não voltaria no mesmo restaurante:
        // as preferências permanecem independentes por usuário (RN-011 / CT-009)
        $this->actingAs($userA)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'favorite'])
            ->assertOk()
            ->assertJson(['favorite' => true, 'would_not_return' => false]);

        $this->actingAs($partnerB)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'would_not_return'])
            ->assertOk()
            ->assertJson(['favorite' => false, 'would_not_return' => true]);

        $this->assertDatabaseHas('restaurant_preferences', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $userA->id,
            'favorite' => true,
            'would_not_return' => false,
        ]);

        $this->assertDatabaseHas('restaurant_preferences', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $partnerB->id,
            'favorite' => false,
            'would_not_return' => true,
        ]);

        // Clicar novamente na mesma preferência ativa desmarca tudo
        $this->actingAs($partnerB)
            ->putJson(route('restaurants.preference.update', $restaurant), ['preference' => 'would_not_return'])
            ->assertOk()
            ->assertJson(['favorite' => false, 'would_not_return' => false]);
    }

    public function test_favorites_tab_shows_only_authenticated_user_favorites_and_supports_filters(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $partnerB = User::factory()->create(['email' => 'maria@example.com']);

        $group = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($partnerB);
        $invite = $this->groupService->invite($group, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $partnerB);

        $catItaliana = Category::query()->where('name', 'Italiana')->firstOrFail();
        $catJaponesa = Category::query()->where('name', 'Japonesa')->firstOrFail();

        $favToVisit = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Osteria Favorita',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $favVisited = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $catJaponesa->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Omakase Favorito',
            'status' => RestaurantStatus::VISITED,
        ]);

        $partnerOnlyFav = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $partnerB->id,
            'name' => 'Favorito Exclusivo da Maria',
            'status' => RestaurantStatus::TO_VISIT,
        ]);

        $archivedFav = Restaurant::create([
            'group_id' => $group->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Favorito Arquivado',
            'status' => RestaurantStatus::VISITED,
            'archived_at' => now(),
        ]);

        $this->actingAs($userA)->putJson(route('restaurants.preference.update', $favToVisit), ['preference' => 'favorite']);
        $this->actingAs($userA)->putJson(route('restaurants.preference.update', $favVisited), ['preference' => 'favorite']);
        $this->actingAs($userA)->putJson(route('restaurants.preference.update', $archivedFav), ['preference' => 'favorite']);
        $this->actingAs($partnerB)->putJson(route('restaurants.preference.update', $partnerOnlyFav), ['preference' => 'favorite']);

        // Aba Favoritos de userA lista apenas os favoritos ativos de userA (RF-NAV-008 e RN-025)
        $this->actingAs($userA)
            ->get(route('restaurants.favorites'))
            ->assertOk()
            ->assertSee('Osteria Favorita')
            ->assertSee('Omakase Favorito')
            ->assertDontSee('Favorito Exclusivo da Maria')
            ->assertDontSee('Favorito Arquivado');

        // Filtro por status TO_VISIT
        $this->actingAs($userA)
            ->get(route('restaurants.favorites', ['status' => RestaurantStatus::TO_VISIT->value]))
            ->assertOk()
            ->assertSee('Osteria Favorita')
            ->assertDontSee('Omakase Favorito');

        // Filtro por categoria Japonesa + busca textual
        $this->actingAs($userA)
            ->get(route('restaurants.favorites', ['category' => $catJaponesa->id, 'q' => 'omakase']))
            ->assertOk()
            ->assertSee('Omakase Favorito')
            ->assertDontSee('Osteria Favorita');
    }

    public function test_visited_tab_calculates_derived_metrics_respects_uninformed_and_applies_combined_filters_ct_013(): void
    {
        $this->seed(CategorySeeder::class);

        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $partnerB = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create(['email' => 'outro@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($partnerB);
        $groupB = $this->groupService->createPersonalGroup($outsider);

        $invite = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $partnerB);

        $catItaliana = Category::query()->where('name', 'Italiana')->firstOrFail();
        $catJaponesa = Category::query()->where('name', 'Japonesa')->firstOrFail();
        $catCafeteria = Category::query()->where('name', 'Cafeteria')->firstOrFail();

        $tagRomantico = $groupA->tags()->create(['created_by_user_id' => $userA->id, 'name' => 'Romântico']);
        $tagCasual = $groupA->tags()->create(['created_by_user_id' => $userA->id, 'name' => 'Casual']);

        // 1) Mamma Mia: visita revelada (média 9.0), gasto R$ 240 para 2 pessoas (ticket R$ 120/pessoa), Favorito
        $mammaMia = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Mamma Mia Trattoria',
            'status' => RestaurantStatus::VISITED,
        ]);
        $visit1 = Visit::create([
            'restaurant_id' => $mammaMia->id,
            'created_by_user_id' => $userA->id,
            'visit_date' => '2026-05-15',
        ]);
        $visit1->tags()->attach($tagRomantico->id);
        VisitParticipant::create(['visit_id' => $visit1->id, 'user_id' => $userA->id, 'added_at' => now()]);
        VisitParticipant::create(['visit_id' => $visit1->id, 'user_id' => $partnerB->id, 'added_at' => now()]);
        VisitItem::create([
            'visit_id' => $visit1->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Jantar Completo',
            'quantity' => 2,
            'unit_price' => 120.00,
        ]);
        Review::create([
            'visit_id' => $visit1->id,
            'user_id' => $userA->id,
            'food' => 9,
            'environment' => 9,
            'service' => 9,
            'value_for_money' => 9,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);
        Review::create([
            'visit_id' => $visit1->id,
            'user_id' => $partnerB->id,
            'food' => 9,
            'environment' => 9,
            'service' => 9,
            'value_for_money' => 9,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);
        $this->actingAs($userA)->putJson(route('restaurants.preference.update', $mammaMia), ['preference' => 'favorite']);

        // 2) Sakura Sushi: visita revelada (média 7.5), gasto R$ 120 para 2 pessoas (ticket R$ 60/pessoa), Não voltaria
        $sakura = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catJaponesa->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Sakura Sushi Bar',
            'status' => RestaurantStatus::VISITED,
        ]);
        $visit2 = Visit::create([
            'restaurant_id' => $sakura->id,
            'created_by_user_id' => $userA->id,
            'visit_date' => '2026-04-10',
        ]);
        $visit2->tags()->attach($tagCasual->id);
        VisitParticipant::create(['visit_id' => $visit2->id, 'user_id' => $userA->id, 'added_at' => now()]);
        VisitParticipant::create(['visit_id' => $visit2->id, 'user_id' => $partnerB->id, 'added_at' => now()]);
        VisitItem::create([
            'visit_id' => $visit2->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Combinado',
            'quantity' => 1,
            'unit_price' => 120.00,
        ]);
        Review::create([
            'visit_id' => $visit2->id,
            'user_id' => $userA->id,
            'food' => 8,
            'environment' => 8,
            'service' => 7,
            'value_for_money' => 7,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);
        Review::create([
            'visit_id' => $visit2->id,
            'user_id' => $partnerB->id,
            'food' => 8,
            'environment' => 8,
            'service' => 7,
            'value_for_money' => 7,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);
        $this->actingAs($userA)->putJson(route('restaurants.preference.update', $sakura), ['preference' => 'would_not_return']);

        // 3) Café Sem Dados: visita NÃO revelada (apenas 1 avaliou nota 10) e SEM itens financeiros -> Não informado!
        $cafeUninformed = Restaurant::create([
            'group_id' => $groupA->id,
            'category_id' => $catCafeteria->id,
            'created_by_user_id' => $userA->id,
            'name' => 'Café Sem Itens',
            'status' => RestaurantStatus::VISITED,
        ]);
        $visit3 = Visit::create([
            'restaurant_id' => $cafeUninformed->id,
            'created_by_user_id' => $userA->id,
            'visit_date' => '2026-05-20',
        ]);
        VisitParticipant::create(['visit_id' => $visit3->id, 'user_id' => $userA->id, 'added_at' => now()]);
        VisitParticipant::create(['visit_id' => $visit3->id, 'user_id' => $partnerB->id, 'added_at' => now()]);
        Review::create([
            'visit_id' => $visit3->id,
            'user_id' => $userA->id,
            'food' => 10,
            'environment' => 10,
            'service' => 10,
            'value_for_money' => 10,
            'status' => ReviewStatus::COMPLETED,
            'completed_at' => now(),
        ]);

        // 4) Restaurante visitado de outro grupo (não pode vazar)
        Restaurant::create([
            'group_id' => $groupB->id,
            'category_id' => $catItaliana->id,
            'created_by_user_id' => $outsider->id,
            'name' => 'Visitado Outro Casal',
            'status' => RestaurantStatus::VISITED,
        ]);

        // Listagem padrão (mais recente pela última visita) e exibição de "Não informado"
        $this->actingAs($userA)
            ->get(route('restaurants.visited'))
            ->assertOk()
            ->assertSeeInOrder(['Café Sem Itens', 'Mamma Mia Trattoria', 'Sakura Sushi Bar'])
            ->assertSee('9,0')
            ->assertSee('R$ 120,00/pessoa')
            ->assertSee('Ticket não informado')
            ->assertDontSee('Visitado Outro Casal');

        // Ordenação por Melhor nota: 9,0 -> 7,5 -> Não informado (NULLS LAST)
        $this->actingAs($userA)
            ->get(route('restaurants.visited', ['sort' => 'best_rated']))
            ->assertOk()
            ->assertSeeInOrder(['Mamma Mia Trattoria', 'Sakura Sushi Bar', 'Café Sem Itens']);

        // Filtro por Nota mínima 8+ ignora visita não revelada (RN-018) e notas menores
        $this->actingAs($userA)
            ->get(route('restaurants.visited', ['min_score' => '8']))
            ->assertOk()
            ->assertSee('Mamma Mia Trattoria')
            ->assertDontSee('Sakura Sushi Bar')
            ->assertDontSee('Café Sem Itens');

        // Filtro por Ticket médio até R$ 80/pessoa respeita "Não informado" (nunca trata NULL como R$ 0 — RN-023 / CT-013)
        $this->actingAs($userA)
            ->get(route('restaurants.visited', ['ticket' => 'up_to_80']))
            ->assertOk()
            ->assertSee('Sakura Sushi Bar')
            ->assertDontSee('Mamma Mia Trattoria')
            ->assertDontSee('Café Sem Itens');

        // Filtro combinado por Tag + Preferência
        $this->actingAs($userA)
            ->get(route('restaurants.visited', ['tag' => $tagRomantico->id, 'preference' => 'favorite']))
            ->assertOk()
            ->assertSee('Mamma Mia Trattoria')
            ->assertDontSee('Sakura Sushi Bar');
    }
}
