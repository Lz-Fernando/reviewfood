# HANDOFF — ReviewFood (MVP)

> **Última atualização:** 22/12/2026  
> **Documento de referência (baseline):** `docs/EFT-RR-MVP-001_v1.1.md`  
> **Stack:** Laravel 13, PHP 8.3+, PostgreSQL, Blade, Tailwind CSS v4, Vite 8, PHPUnit

---

## 1. Modo de Trabalho Atual

* O assistente atua como **desenvolvedor**, implementando cada etapa diretamente (código + views + testes), e entrega ao final de cada etapa um **relatório técnico didático** explicando tudo o que foi construído, como cada peça funciona e por que cada decisão foi tomada.

---

## 2. O que já foi concluído

### 2.1 Fundação e Dados (Fase 0 — 100% concluída)
* **PostgreSQL local:** `diario_gastronomico` (aplicação) e `reviewfood_test` (testes).
* **Timezone & Locale:** `America/Sao_Paulo` e `pt_BR` (`lang/pt_BR/*.php` + `lang/pt_BR.json`).
* **16 migrations validadas**, **6 Enums**, **13 Models** (`HasUuids`, `#[Fillable]`, `#[Hidden]`, `casts()`, relacionamentos) e `CategorySeeder` idempotente (15 categorias padrão).

### 2.2 Fase 1 — Identidade, Grupo, Vínculo, Google OAuth e Telas (100% concluída e validada)
* `GroupService` completo (`createPersonalGroup`, `invite`, `acceptInvitation` com `lockForUpdate`, `declineInvitation`, `unlinkCouple`).
* `User::activeGroup()`, `GroupPolicy`, `GroupInvitationPolicy`.
* Laravel Fortify (com regra de senha forte `Password::min(8)->mixedCase()->numbers()->symbols()`) + Google OAuth (`Socialite`) com proteção *pre-account takeover* (`CT-017`) e credenciais validadas.
* Design System Tailwind v4 (`DESIGN.md`), layouts `<x-layouts.guest>` e `<x-layouts.app>`, modal global personalizado `<x-confirm-modal />`, componente `<x-custom-select />`, motor JS unificado sem recarregamento de página (`data-ajax-form` + validação em tempo real em `resources/js/app.js`), telas `TEL-01`, `TEL-02`, `TEL-10`, `TEL-11`, `TEL-14`, `verify-email` e `invitations/show`.

### 2.3 Fase 2 — Catálogo Compartilhado de Restaurantes, Storage Privado, Preferências e Listas (100% concluída)
* **Etapa 2A — Taxonomias do Grupo (`TEL-12`) e Isolamento *Cross-Group* (`RN-033` / `CT-015`):**
  * `Category::scopeAvailableForGroup()`, `ValidGroupCategory`, `ValidGroupTag`, `CategoryPolicy`, `TagPolicy`, `CategoryController`, `TagController`, view `taxonomies/index.blade.php` e `TaxonomyTest` (8 testes).
* **Etapa 2B — Cadastro Rápido, Storage Privado com URLs Assinadas, Detalhes e Arquivamento (`TEL-04`, `TEL-05`, `TEL-13`):**
  * Disco privado `photos` dual (`local` / `s3`) + `StorageService` (inspeção real de *magic bytes* via `finfo`, nomes UUID aleatórios, URLs temporárias assinadas de 15 min vinculadas ao `uid`, limpeza pós-commit via `DB::afterCommit`) + `MediaController`.
  * Compressão *client-side* `<canvas>` (`<= 1600px`, WebP/JPEG, alvo `< 500 KB`) em `resources/js/app.js` (`RNF-PER-003`).
  * Componente `<x-custom-select>` do Design System com busca integrada e categorias unificadas em ordem alfabética.
  * `RestaurantPolicy` (`CT-003`), `Store/UpdateRestaurantRequest`, `RestaurantService` (`RN-024`, `CT-010`), `RestaurantController`, `RestaurantArchiveController` e views `restaurants/create`, `edit`, `show` e `archived`.
  * `RestaurantTest` (9 testes incluindo `CT-003`, `CT-010`, `CT-011`, `CT-013` em `Quero conhecer` e `CT-015`).
* **Etapa 2C — Preferências Individuais e Abas Principais (`TEL-03`, `TEL-08`, `TEL-09`):**
  * `UpdateRestaurantPreferenceRequest`, `RestaurantPreferenceController` e `RestaurantService::updatePreference()` garantindo exclusividade mútua (`Favorito` vs `Não voltaria`) por usuário sem afetar o parceiro (`RN-011`, `CT-009`), com atualização instantânea via `fetch()` na `TEL-05`.
  * Subconsultas SQL derivadas em `Restaurant::scopeWithDerivedMetrics()` calculando `last_visit_date`, `consolidated_score` (somente visitas reveladas `RN-018`) e `average_ticket_per_person` (somente visitas com itens financeiros `RN-023`), preservando `NULL` como `"Não informado"` sem falso zero.
  * Telas vivas **Quero conhecer** (`TEL-03` em `home.blade.php`), **Visitados** (`TEL-08` em `restaurants/visited.blade.php`) e **Favoritos** (`TEL-09` em `restaurants/favorites.blade.php`) com todos os filtros e ordenações da Seção 7.3 e navegação inferior/superior 100% ativa.
  * `RestaurantPreferenceAndListTest` (3 cenários densos cobrindo `CT-009`, `RF-NAV-008` e `CT-013` completo). Total da suíte: **84 testes**.

---

## 3. Próximos Passos

### Fase 3 — Visitas Dinâmicas (`TEL-06`), Itens, Fotos e Tags (`UC-04`, `UC-09`, `CT-004`, `CT-005`, `CT-014`, `CT-016`)
1. `VisitPolicy` (exigindo grupo ativo com 2 membros para criação/edição e preparando leitura histórica via `VisitParticipant` para a Fase 5).
2. `VisitService` transacional:
   * Criar visita validando `visit_date <= hoje` no fuso `America/Sao_Paulo` (`RN-035`), adicionando automaticamente os 2 membros ativos em `visit_participants` (`RN-012`) e promovendo o restaurante para `VISITED` (`RN-010`, `CT-004`).
   * Excluir visita com confirmação (`UC-09`, `RN-034`, `CT-016`): remover registros em transação, recalcular `status` do restaurante para `TO_VISIT` caso volte a zero visitas e remover fotos físicas do storage via `DB::afterCommit`.
3. Controllers e rotas web (sessão + CSRF) consumidos dinamicamente sem reload na tela única `TEL-06`:
   * `VisitController` (`store`, `show`, `update`, `destroy`), `VisitItemController` (`store`, `update`, `destroy` com subtotais, total e valor por pessoa `CT-005`), `VisitPhotoController` (`store` com compressão `<canvas>` múltipla + URL assinada e `destroy`), `VisitTagController` (`sync` + criação rápida validada com `ValidGroupTag` `CT-015`).
4. Ativar o botão destacado **Registrar visita** na `TEL-05` e os links das visitas na linha do tempo do restaurante.

### Fases 4 a 6
* **Fase 4:** Avaliações secretas (`ReviewService`, sigilo estrito server-side, revelação simultânea `CT-006`..`008`).
* **Fase 5:** Refinamento de indicadores/histórico e tela `TEL-15` (*Perfil > Histórico anterior* somente leitura `CT-012`).
* **Fase 6:** Hardening final, keep-alive Supabase Free no GitHub Actions, backup/restore e deploy Render Free.
