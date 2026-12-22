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
* **Etapa 2A:** Taxonomias (`TEL-12`), `Category::scopeAvailableForGroup()`, `ValidGroupCategory`, `ValidGroupTag`, `CategoryPolicy`, `TagPolicy`, `CategoryController`, `TagController` e `TaxonomyTest` (8 testes).
* **Etapa 2B:** Disco privado `photos` dual (`local`/`s3`) + `StorageService` (inspeção real de *magic bytes* via `finfo`, nomes UUID aleatórios, URLs temporárias assinadas de 15 min vinculadas ao `uid`, limpeza pós-commit `DB::afterCommit`), compressão `<canvas>` *client-side* (`RNF-PER-003`), `<x-custom-select>`, `RestaurantPolicy`, `RestaurantService`, `RestaurantController`, `RestaurantArchiveController`, telas `TEL-04`, `TEL-05` e `TEL-13` e `RestaurantTest` (9 testes).
* **Etapa 2C:** `RestaurantPreferenceController` (`Favorito` / `Não voltaria` exclusivos por usuário sem reload `CT-009`), `Restaurant::scopeWithDerivedMetrics()`, abas vivas **Quero conhecer** (`TEL-03`), **Visitados** (`TEL-08`) e **Favoritos** (`TEL-09`) com filtros e ordenações da Seção 7.3 e `RestaurantPreferenceAndListTest` (3 testes).

### 2.4 Fase 3 — Visitas Dinâmicas (`TEL-06`), Itens, Fotos e Tags (`UC-04`, `UC-09`) (100% concluída)
* `VisitPolicy` e `VisitService` transacional (data local sem futuro em `America/Sao_Paulo` `RN-035`, 2 participantes automáticos `RN-012`, promoção para `VISITED` `CT-004`, cálculo financeiro exato `bcmath` `CT-005`, upload privado múltiplo com URLs assinadas `CT-011`, tags com `ValidGroupTag` `CT-015` e exclusão com limpeza pós-commit e retorno para `TO_VISIT` `CT-016`).
* `VisitController`, `VisitItemController`, `VisitPhotoController`, `VisitTagController`, tela dinâmica `visits/show.blade.php` + `resources/js/visit-workspace.js` e `VisitTest` (6 testes).

### 2.5 Fase 4 — Avaliações Secretas e Revelação Simultânea (`TEL-07`, `UC-05`) (100% concluída)
* **Autorização e Domínio (`VisitPolicy::review` e `ReviewService`):**
  * `VisitPolicy::review()` exige grupo `ACTIVE`, membro `ACTIVE` e vínculo em `visit_participants` (`RN-013`, `RNF-SEG-010`).
  * `ReviewService::save()` salva rascunho parcial (`DRAFT`, `completed_at = NULL`) e, caso a avaliação já esteja `COMPLETED`, mantém-na `COMPLETED` exigindo as 4 notas inteiras `0..10` para jamais reativar o sigilo após a revelação (`RN-019`, `ck_reviews_completion`).
  * `ReviewService::complete()` serializa a conclusão com `lockForUpdate()` na visita e registra `COMPLETED` + `completed_at`.
  * **Sigilo estrito no servidor (`ReviewService::buildVisitReviewState()` — `RF-AVA-005`, `RN-017`, `CT-006`):** enquanto todos os participantes obrigatórios não estiverem `COMPLETED`, **nenhuma nota, média ou comentário do parceiro é incluído no payload HTML/JSON** (expondo apenas `has_completed`); `VisitController::show` e `RestaurantController::show` também removem relações brutas de `reviews` antes de renderizar as views.
  * Revelação simultânea automática (`REVEALED`) quando ambos concluem (`CT-007`), calculando médias individuais, médias por critério e média geral da visita, que passam a alimentar automaticamente as médias históricas do restaurante (`RN-018`, `RN-028`).
* **Form Requests, Controller e Interface Dinâmica `TEL-07`:**
  * `SaveReviewRequest`, `CompleteReviewRequest` (com *fallback* inteligente para notas já salvas no rascunho) e `ReviewController` (`PUT /visits/{visit}/review` e `POST /visits/{visit}/review/complete`).
  * Bloco interativo `TEL-07` integrado sem reload na `TEL-06` (`visits/show.blade.php` + `resources/js/visit-workspace.js`), com seletores táteis `0–10` acessíveis (`>= 44×44px`, sem scroll horizontal em `360px`), estados *Pendente*, *Aguardando parceiro* e *Revelada* lado a lado, e badges seguros de avaliação na linha do tempo da `TEL-05`.
* **Testes:** `ReviewTest` (6 cenários cobrindo rascunho/limites `0..10`, `CT-006` sigilo estrito em HTML e JSON, `RF-AVA-007` edição antes da revelação, `CT-007` revelação simultânea + médias do restaurante, `CT-008` edição pós-revelação sem reocultar e `CT-003`/`RNF-SEG-010`). Total da suíte: **96 testes**.

---

## 3. Próximos Passos

### Fase 5 — Histórico Anterior Pós-Desvinculação (`TEL-15`, `CT-012`) e Consolidação de Acervo
1. `PastHistoryController` (`GET /profile/history` e `GET /profile/history/{visit}`):
   * Listar em modo **somente leitura** todas as visitas de grupos encerrados (`INACTIVE`) das quais o usuário foi participante (`VisitParticipant`), com busca por nome do restaurante, filtro de categoria e ordenação por data da visita (`Seção 7.3`, `RN-026`, `RN-027`).
   * Exibir detalhes completos somente leitura da visita histórica (restaurante, categoria, data, itens/totais, fotos com URL assinada, tags e avaliações reveladas — mantendo ocultas avaliações de visitas que nunca foram reveladas antes do encerramento do grupo).
2. Ativar o item **Histórico anterior** no menu de `Perfil` (`TEL-10`) com contador de visitas históricas.
3. Suíte completa de testes `PastHistoryTest` validando `CT-012` ponta a ponta.

### Fase 6 — Hardening Final, Keep-Alive Supabase, Documentação de Operação e Deploy Render Free
* Workflow `.github/workflows/supabase-keepalive.yml` (`0 12 */3 * *`), endpoint opcional `/health/db` protegido por `X-Health-Token`, Dockerfile/scripts de deploy Render Free, revisão final `CT-001` a `CT-017` e guia de backup/restore (`pg_dump`).
