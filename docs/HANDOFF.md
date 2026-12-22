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
* `ReviewService` com rascunho (`DRAFT`), conclusão serializada (`lockForUpdate`), **sigilo estrito no servidor (`CT-006`)**, revelação simultânea (`CT-007`) e edição antes/após revelação sem reativar sigilo (`RN-019`, `CT-008`).
* `SaveReviewRequest`, `CompleteReviewRequest`, `ReviewController`, bloco interativo `TEL-07` sem reload em `TEL-06` + badges seguros na linha do tempo de `TEL-05` e `ReviewTest` (6 testes).

### 2.6 Fase 5 — Indicadores, Filtros e Histórico Anterior Pós-Desvinculação (`TEL-15`, `CT-012`) (100% concluída)
* **Autorização histórica (`VisitPolicy::viewPastHistory` — `RN-026`, `RNF-SEG-010`):**
  * Garante acesso estritamente **somente leitura** apenas para visitas pertencentes a grupos encerrados (`GroupStatus::INACTIVE`) nas quais o usuário consta em `visit_participants` (impedindo inclusive que um(a) novo(a) parceiro(a) de um relacionamento futuro acesse memórias de relacionamentos anteriores).
* **Controller e Views `TEL-15` (`PastHistoryController` + `profile/history/index` & `show`):**
  * `GET /profile/history` (`profile.history.index`): lista visitas históricas paginadas da mais recente para a mais antiga, com busca *case-insensitive* por nome do restaurante e filtro unificado pelas categorias presentes nas visitas históricas do usuário (incluindo eventuais categorias personalizadas do grupo encerrado), omitindo restaurantes não visitados (`RN-027`) e removendo `reviews` brutas antes da renderização.
  * `GET /profile/history/{visit}` (`profile.history.show`): detalhe editorial 100% somente leitura (sem formulários ou ações de mutação) exibindo restaurante, data, participantes, tags, itens/totais, galeria de fotos com URLs temporárias assinadas e avaliações reveladas (mantendo ocultas avaliações nunca reveladas antes do encerramento do grupo).
  * Item **Histórico anterior** ativado com contador dinâmico em `ProfileController` e `resources/views/profile/index.blade.php` (`TEL-10`).
* **Testes:** `PastHistoryTest` (2 cenários completos validando `CT-012`, `RN-026`, `RN-027`, `RNF-SEG-010` e isolamento contra novo parceiro). Total da suíte: **98 testes**.

---

## 3. Próximos Passos

### Fase 6 — Hardening Final, Keep-Alive Supabase, Backup/Restore e Deploy Render Free
1. Instalar/verificar `league/flysystem-aws-s3-v3` (para driver `PHOTOS_DISK_DRIVER=s3` em produção no Supabase Storage) e validar cabeçalhos de segurança / `TrustProxies` HTTPS no Render.
2. Criar endpoint opcional `/health/db` protegido por header secreto `X-Health-Token` + workflow agendado `.github/workflows/supabase-keepalive.yml` (`0 12 */3 * *` — a cada 3 dias, mitigando a pausa de 7 dias do Supabase Free conforme Seção 12.2 / `R-03`).
3. Criar configuração de container stateless para o **Render Free** (`Dockerfile` / script de entrypoint + `.github/workflows/ci.yml` com PostgreSQL) e guia operacional de backup/restore (`pg_dump` — Seção 12.4).
4. Revisão final da matriz `CT-001` a `CT-017`.
