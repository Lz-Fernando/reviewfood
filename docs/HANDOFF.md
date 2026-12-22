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
* **Autorização e Domínio (`VisitPolicy` e `VisitService`):**
  * `VisitPolicy` autoriza escrita exclusivamente para membros ativos do grupo ativo e preserva leitura via `VisitParticipant` em grupos encerrados (Seção 10.4 / `RNF-SEG-010`).
  * `VisitService::create()` valida grupo ativo com 2 membros (`RN-012`), restaurante não arquivado, bloqueia datas futuras no fuso `America/Sao_Paulo` (`RN-035`, `R-08`), vincula automaticamente ambos os membros em `visit_participants` e promove o restaurante para `VISITED` (`RN-010`, `CT-004`).
  * `VisitService::delete()` remove a visita e dependentes em transação, retorna o status do restaurante para `TO_VISIT` caso volte a zero visitas e exclui as fotos físicas do storage pós-commit (`UC-09`, `RN-034`, `CT-016`).
  * `VisitService::buildFinancialSummary()` usa aritmética decimal exata (`bcmath`) para subtotais, total e valor por pessoa (`CT-005`), exibindo `"Não informado"` quando não há itens (`RN-023`).
* **Form Requests e Controllers Web (Sessão + CSRF):**
  * `StoreVisitRequest`, `UpdateVisitRequest`, `StoreVisitItemRequest` (com normalização de vírgula decimal brasileira), `UpdateVisitItemRequest`, `StoreVisitPhotoRequest` (upload múltiplo) e `SyncVisitTagsRequest` (com `ValidGroupTag` `CT-015` + criação inline sem duplicidade case-insensitive `RN-008`).
  * `VisitController`, `VisitItemController`, `VisitPhotoController` e `VisitTagController` registrados em `routes/web.php`.
* **Tela Única Dinâmica `TEL-06` (`visits/show.blade.php` + `resources/js/visit-workspace.js`):**
  * CTA **Registrar visita** ativado na `TEL-05` (`restaurants/show.blade.php`) junto aos links clicáveis do histórico cronológico.
  * Edição de data, seleção/criação de tags, adição/edição/remoção de itens com recálculo imediato e upload múltiplo de fotos com compressão `<canvas>` *client-side* + modal personalizado `<x-confirm-modal />`, tudo via `fetch()` + CSRF sem recarregar a página (`ADR-016`, `CT-014`).
* **Testes:** `VisitTest` (6 cenários cobrindo `CT-003`, `CT-004` com fronteira de fuso BRT/UTC, `CT-005`, `CT-011`, `CT-015` e `CT-016`). Total da suíte: **90 testes**.

---

## 3. Próximos Passos

### Fase 4 — Avaliações Secretas e Revelação Simultânea (`TEL-07`, `UC-05`, `CT-006`, `CT-007`, `CT-008`)
1. `ReviewPolicy` e `SaveReviewRequest` / `CompleteReviewRequest` (4 notas inteiras `0..10` com peso igual + comentário individual opcional).
2. `ReviewService`:
   * Salvar rascunho (`DRAFT`) e concluir (`COMPLETED` + `completed_at`).
   * **Sigilo estrito no servidor (`RF-AVA-005`, `RN-017`, `CT-006`):** nunca serializar nem enviar notas ou comentário do parceiro ao HTML/JSON enquanto ambos não concluírem; exibir apenas o status (*Pendente* / *Aguardando parceiro* / *Revelada*).
   * Revelação simultânea automática quando os 2 participantes concluírem (`CT-007`), permitindo edição antes da revelação (sem revelar) e edição após a revelação (recalculando médias sem reocultar — `RN-019`, `CT-008`).
3. `ReviewController` (`PUT /visits/{visit}/review` e `POST /visits/{visit}/review/complete`) integrado dinamicamente ao bloco de avaliação na `TEL-06` (`TEL-07`).

### Fases 5 e 6
* **Fase 5:** Tela `TEL-15` (*Perfil > Histórico anterior* somente leitura `CT-012`) e refinamentos finais de histórico/indicadores.
* **Fase 6:** Hardening final, keep-alive Supabase Free no GitHub Actions, backup/restore e deploy Render Free.
