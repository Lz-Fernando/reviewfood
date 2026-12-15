# HANDOFF — ReviewFood (MVP)

> **Última atualização:** 15/12/2026  
> **Documento de referência (baseline):** `docs/EFT-RR-MVP-001_v1.1.md`  
> **Stack:** Laravel 13, PHP 8.3+, PostgreSQL, Blade, Tailwind CSS v4, Alpine.js, PHPUnit

---

## 1. Modo de Trabalho Atual

* O assistente atua como **desenvolvedor**, implementando cada etapa diretamente (código + testes), e entrega ao final de cada etapa um **relatório técnico didático** explicando tudo o que foi construído, como cada peça funciona e por que cada decisão foi tomada.

---

## 2. O que já foi concluído

### 2.1 Fundação e Dados (Fase 0 — completa para a Fase 1)
* **PostgreSQL local:** bancos `reviewfood` e `reviewfood_test` criados com o usuário do `.env` como `OWNER`.
* **Timezone (`RN-035`, `RNF-PER-008`):** `config/app.php` com `env('APP_TIMEZONE', 'America/Sao_Paulo')`.
* **Testes em PostgreSQL real:** `phpunit.xml` apontando para `pgsql` / `reviewfood_test`.
* **16 migrations validadas** (`migrate` / `migrate:rollback` / `migrate:fresh`), incluindo trigger `enforce_group_active_member_limit()` com `FOR UPDATE`, índices parciais/case-insensitive e FKs compostas.
* **6 Enums** (`GroupStatus`, `GroupMemberStatus`, `GroupInvitationStatus`, `CategoryType`, `RestaurantStatus`, `ReviewStatus`) e **13 Models** com `HasUuids`, `#[Fillable]`, `#[Hidden]`, `casts()` e relacionamentos.
* **Seeder idempotente:** `CategorySeeder` com as 15 categorias globais do Apêndice B, chamado em `DatabaseSeeder`.

### 2.2 Fase 1 — Identidade, Grupo, Vínculo e Telas (100% concluída)
* **Regras de Grupo (`GroupService` + Policies):**
  * `app/Services/GroupService.php`: `createPersonalGroup`, `invite`, `acceptInvitation` (`lockForUpdate`), `declineInvitation`, `unlinkCouple`.
  * `User::activeGroup()`, `GroupPolicy` (`view`, `invite`, `unlink`) e `GroupInvitationPolicy` (`respond`).
* **Autenticação Local (Laravel Fortify) + Google OAuth (Socialite):**
  * `config/fortify.php` (sem Passkeys/2FA, `'home' => '/'`, `'lowercase_usernames' => true`), `FortifyServiceProvider` registrando todas as 5 views de auth.
  * `CreateNewUser` (normalização de e-mail, `max:120`, transação atômica com `GroupService::createPersonalGroup`).
  * `UpdateUserProfileInformation` (normalização de e-mail, `max:120`).
  * `Auth/GoogleAuthController` + `config/services.php` com proteção *pre-account takeover* (`RF-AUT-004`, `RNF-SEG-011`, `CT-017`).
* **Fluxo Web de Perfil, Parceiro e Convites:**
  * `GroupInvitationMail` + `resources/views/emails/group-invitation.blade.php`.
  * `StoreGroupInvitationRequest`, `ProfileController`, `PartnerController` (suportando aceite/recusa tanto via link com `{token}` quanto diretamente na tela `TEL-11` via UUID protegido por `GroupInvitationPolicy`).
* **Design System Tailwind v4 + Telas Blade da Fase 1:**
  * `resources/css/app.css` com `@theme` completo de `DESIGN.md` (`Playfair Display`, `DM Sans`, paleta terracota/creme).
  * Layouts `<x-layouts.guest>` e `<x-layouts.app>` (TopAppBar + Barra Inferior mobile `RF-NAV-002`/`RF-NAV-003`).
  * Telas: `auth/login` (`TEL-01`), `auth/register` (`TEL-02`), `auth/forgot-password` e `auth/reset-password` (`TEL-14`), `auth/verify-email`, `home`, `profile/index` (`TEL-10`), `partner/index` (`TEL-11`), `invitations/show`.
* **Suíte de Testes Feature (60 testes):**
  * `GroupServiceTest` (25), `GroupPolicyTest` (6), `AuthTest` (6), `GoogleAuthTest` (6), `PartnerControllerTest` (8), `Phase1ViewsTest` (7), `ExampleTest` (2).

---

## 3. Decisões Tomadas

1. **Status de encerramento:** `GroupStatus::INACTIVE` e `GroupMemberStatus::LEFT` (em vez de `ENDED`), já refletidos nas migrations e constraints.
2. **Padrão Laravel 13:** `#[Fillable]` / `#[Hidden]`, `HasUuids`, `GroupMember` e `VisitParticipant` como Models próprios (`HasMany`).
3. **Autenticação:** Laravel Fortify + Laravel Socialite.
4. **Aceite de convite sem expor `plainToken` no banco:** link por e-mail valida `token_hash = hash('sha256', $token)`, enquanto a tela `TEL-11` aceita/recusa convites recebidos por UUID (`GroupInvitation`) protegido por `GroupInvitationPolicy::respond`.

---

## 4. Próximos Passos

### Fase 2 — Categorias, Restaurantes, Preferências e Listas
1. **Categorias customizadas + validação *cross-group* (`RN-033`, `CT-015`):** Query Scope `Category::availableForGroup()`, `CategoryController` (`TEL-12`), regra de validação garantindo categoria `DEFAULT` ou `CUSTOM` do mesmo grupo.
2. **Storage de imagens (capa/avatar):** instalar `league/flysystem-aws-s3-v3`, criar `StorageService` (`disk` + `path` + URLs temporárias assinadas `RN-030` / `RNF-SEG-005`).
3. **Restaurantes (`RF-RES-001` a `012`):** `RestaurantPolicy` (`CT-003`), `RestaurantService`, `RestaurantController` (`TEL-03` Quero conhecer, `TEL-04` Cadastro/edição rápida com endereço opcional, `TEL-05` Detalhes), `RestaurantArchiveController` (`TEL-13`, `CT-010`), `RestaurantPreferenceController` (`CT-009`).
4. **Listas, busca e ordenação (`RF-NAV-001` a `009`, Seção 7.3):** abas *Quero conhecer*, *Visitados* (`TEL-08`) e *Favoritos* (`TEL-09`) com busca por nome case-insensitive e filtros.

### Fases Seguintes
* **Fase 3 — Visitas:** `VisitService`, `VisitController`, `VisitPolicy`, Alpine.js + `fetch()`/CSRF na `TEL-06`, itens/totais, tags cross-group, compressão client-side `<canvas>` e exclusão de visita com `DB::afterCommit` (`CT-004`, `CT-005`, `CT-011`, `CT-014`, `CT-016`).
* **Fase 4 — Avaliações Secretas:** `ReviewService`, `ReviewController`, `ReviewPolicy`, sigilo estrito server-side, revelação simultânea e médias (`CT-006`, `CT-007`, `CT-008`).
* **Fase 5 — Indicadores, Filtros Avançados e Histórico Anterior (`TEL-15`):** agregações derivadas e `PastHistoryController` somente leitura (`CT-012`, `CT-013`).
* **Fase 6 — Hardening e Deploy:** `CT-001` a `CT-017`, keep-alive Supabase Free no GitHub Actions, backup/restore e deploy Render Free.
