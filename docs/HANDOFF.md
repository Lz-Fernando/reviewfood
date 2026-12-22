# HANDOFF — ReviewFood (MVP)

> **Última atualização:** 22/12/2026  
> **Documento de referência (baseline):** `docs/EFT-RR-MVP-001_v1.1.md`  
> **Stack:** Laravel 13, PHP 8.3+, PostgreSQL, Blade, Tailwind CSS v4, Alpine.js, PHPUnit

---

## 1. Modo de Trabalho Atual

* O assistente atua como **desenvolvedor**, implementando cada etapa diretamente (código + views + testes), e entrega ao final de cada etapa um **relatório técnico didático** explicando tudo o que foi construído, como cada peça funciona e por que cada decisão foi tomada.

---

## 2. O que já foi concluído

### 2.1 Fundação e Dados (Fase 0 — completa)
* **PostgreSQL local:** `diario_gastronomico` (aplicação) e `reviewfood_test` (testes).
* **Timezone & Locale:** `America/Sao_Paulo` e `pt_BR` (`lang/pt_BR/*.php` + `lang/pt_BR.json`).
* **16 migrations validadas**, **6 Enums**, **13 Models** (`HasUuids`, `#[Fillable]`, `#[Hidden]`, `casts()`, relacionamentos) e `CategorySeeder` idempotente (15 categorias padrão).

### 2.2 Fase 1 — Identidade, Grupo, Vínculo, Google OAuth e Telas (100% concluída e validada)
* `GroupService` completo (`createPersonalGroup`, `invite`, `acceptInvitation` com `lockForUpdate`, `declineInvitation`, `unlinkCouple`).
* `User::activeGroup()`, `GroupPolicy`, `GroupInvitationPolicy`.
* Laravel Fortify (com regra de senha forte `Password::min(8)->mixedCase()->numbers()->symbols()`) + Google OAuth (`Socialite`) com proteção *pre-account takeover* (`CT-017`) e credenciais validadas.
* Design System Tailwind v4 (`DESIGN.md`), layouts `<x-layouts.guest>` e `<x-layouts.app>`, motor JS unificado sem recarregamento de página (`data-ajax-form` + validação em tempo real de senha/confirmação em `resources/js/app.js`), telas `TEL-01`, `TEL-02`, `TEL-10`, `TEL-11`, `TEL-14`, `verify-email` e `invitations/show`.

### 2.3 Fase 2A — Taxonomias do Grupo (`TEL-12`) e Isolamento *Cross-Group* (`RN-033` / `CT-015`) (concluída)
* **Query Scope:** `Category::scopeAvailableForGroup()` retornando categorias `DEFAULT` + `CUSTOM` do grupo com agrupamento seguro de parênteses no `OR`.
* **Regras reutilizáveis *cross-group*:** `App\Rules\ValidGroupCategory` e `App\Rules\ValidGroupTag` prontas para uso nos formulários de Restaurantes e Visitas (`CT-015`).
* **Policies:** `CategoryPolicy` (bloqueia `DEFAULT` somente leitura e grupos alheios/inativos) e `TagPolicy` (bloqueia grupos alheios/inativos).
* **Form Requests:** `StoreCategoryRequest`, `UpdateCategoryRequest`, `StoreTagRequest`, `UpdateTagRequest` com normalização de espaços e unicidade case-insensitive por escopo (`RN-008`).
* **Controllers e Tela `TEL-12`:** `CategoryController` (protege exclusão de categoria vinculada a restaurantes), `TagController`, view `resources/views/taxonomies/index.blade.php` integrada ao menu de `Perfil` (`TEL-10`).
* **Testes:** `TaxonomyTest` (8 testes cobrindo escopo, CRUD pelo casal `RN-003`, unicidade case-insensitive, proteção de `DEFAULT`/IDOR, bloqueio de categoria em uso e `CT-015`). Total da suíte: **72 testes**.

---

## 3. Próximos Passos

### Etapa 2B — Cadastro, Detalhes, Capa Privada e Arquivamento de Restaurantes (`TEL-04`, `TEL-05`, `TEL-13`)
1. Instalar `league/flysystem-aws-s3-v3` (compatível com Supabase Storage S3) e implementar `StorageService` (`disk` + `path`, validação de MIME/tamanho, URLs temporárias assinadas / rota privada local, remoção pós-commit — `RN-030`, `RNF-SEG-005`, `RNF-SEG-006`) + compressão *client-side* `<canvas>` (`RNF-PER-003`).
2. `RestaurantPolicy` (`CT-003`), `StoreRestaurantRequest` / `UpdateRestaurantRequest` (usando `ValidGroupCategory` e `address` opcional).
3. `RestaurantController` (`TEL-04` cadastro/edição rápida pelo botão global `+` e `TEL-05` página de detalhes) + `RestaurantArchiveController` (`TEL-13` arquivar/restaurar com visitas, excluir fisicamente sem visitas — `CT-010`).

### Etapa 2C — Preferências (`Favorito` / `Não voltaria`) e Listas Principais (`TEL-03`, `TEL-08`, `TEL-09`)
* `RestaurantPreferenceController` (`RN-011`, `CT-009`).
* Telas vivas **Quero conhecer** (`TEL-03`), **Visitados** (`TEL-08`) e **Favoritos** (`TEL-09`) com busca por nome case-insensitive, filtro de categoria e ordenação (`CT-013`).

### Fases 3 a 6
* **Fase 3:** Visitas (`TEL-06` dinâmica Alpine + `fetch()`/CSRF, itens, fotos, tags com `ValidGroupTag`, exclusão de visita `UC-09` / `CT-016`).
* **Fase 4:** Avaliações secretas (`ReviewService`, sigilo server-side, revelação simultânea `CT-006`..`008`).
* **Fase 5:** Indicadores consolidados, filtros completos e `TEL-15` (*Histórico anterior* somente leitura `CT-012`).
* **Fase 6:** Hardening, keep-alive Supabase Free no GitHub Actions, backup/restore e deploy Render Free.
