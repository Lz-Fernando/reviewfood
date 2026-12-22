# HANDOFF — ReviewFood (MVP)

> **Última atualização:** 22/12/2026  
> **Documento de referência (baseline):** `docs/EFT-RR-MVP-001_v1.1.md`  
> **Guia de deploy e operação PRD:** `docs/DEPLOY_AND_OPERATIONS.md`  
> **Stack:** Laravel 13, PHP 8.3+, PostgreSQL, Blade, Tailwind CSS v4, Vite 8, PHPUnit

---

## 1. Status Geral do Projeto

**MVP 100% CONCLUÍDO (Fases 0 a 6)** — todas as 15 telas (`TEL-01` a `TEL-15`), todas as regras de negócio (`RN-001` a `RN-035`), todos os cenários críticos (`CT-001` a `CT-017`, cobertos por **101 testes automatizados**) e todos os artefatos de publicação em Produção (Render Free + Supabase Free + GitHub Actions Keep-Alive & CI) estão implementados.

---

## 2. Resumo Consolidado por Fase

### 2.1 Fase 0 — Fundação e Dados (100% concluída)
* PostgreSQL (`diario_gastronomico` e `reviewfood_test`), `APP_TIMEZONE=America/Sao_Paulo`, `APP_LOCALE=pt_BR` (`lang/pt_BR/*.php` + `lang/pt_BR.json`).
* **16 migrations** (com trigger `enforce_group_active_member_limit()` usando `FOR UPDATE` e FKs compostas), **6 Enums**, **13 Models** UUID e `CategorySeeder` idempotente (15 categorias padrão).

### 2.2 Fase 1 — Identidade, Grupo, Vínculo, Google OAuth e Perfil (100% concluída)
* `GroupService` (`createPersonalGroup`, `invite`, `acceptInvitation` com `lockForUpdate`, `declineInvitation`, `unlinkCouple`).
* `GroupPolicy`, `GroupInvitationPolicy`, Laravel Fortify (política de senha forte) e Google OAuth (`Socialite`) com blindagem *pre-account takeover* (`CT-017`).
* Design System Tailwind v4 (`DESIGN.md`), layouts `<x-layouts.guest>` e `<x-layouts.app>`, `<x-confirm-modal />`, `<x-custom-select />`, motor JS sem reload (`data-ajax-form` + validação em tempo real), avatar privado com URL assinada no Perfil (`RF-AUT-007`) e telas `TEL-01`, `TEL-02`, `TEL-10`, `TEL-11`, `TEL-14`, `verify-email` e `invitations/show`.

### 2.3 Fase 2 — Catálogo Compartilhado de Restaurantes, Storage Privado, Preferências e Listas (100% concluída)
* Disco privado `photos` dual (`local`/`s3`) + `StorageService` (inspeção real de *magic bytes* via `finfo`, nomes UUID, URLs temporárias assinadas de 15 min vinculadas ao `uid` na rota local `MediaController` ou *presigned URL* S3 em produção, e limpeza pós-commit `DB::afterCommit`).
* Compressão *client-side* `<canvas>` (`<= 1600px`, WebP/JPEG, alvo `< 500 KB` — `RNF-PER-003`).
* Taxonomias do grupo (`TEL-12`), regras *cross-group* `ValidGroupCategory` e `ValidGroupTag` (`CT-015`).
* Cadastro/edição rápida (`TEL-04`), detalhes (`TEL-05`), arquivamento/restauração vs exclusão física (`TEL-13`, `CT-010`), preferências individuais exclusivas (`Favorito` / `Não voltaria` `CT-009`) e listas principais **Quero conhecer** (`TEL-03`), **Visitados** (`TEL-08`) e **Favoritos** (`TEL-09`) com métricas SQL derivadas respeitando *Não informado* (`CT-013`).

### 2.4 Fase 3 — Visitas Dinâmicas (`TEL-06`), Itens, Fotos e Tags (100% concluída)
* `VisitPolicy` e `VisitService` transacional (2 participantes automáticos `RN-012`, data local sem futuro em `America/Sao_Paulo` `CT-004`, cálculo decimal exato `bcmath` `CT-005`, upload múltiplo privado com autoria `CT-011`, tags `CT-015` e exclusão de visita com limpeza pós-commit e reversão automática para `TO_VISIT` `CT-016`).
* Tela única dinâmica `TEL-06` (`visits/show.blade.php` + `resources/js/visit-workspace.js`) via `fetch()` + CSRF sem recarregar a página.

### 2.5 Fase 4 — Avaliações Secretas e Revelação Simultânea (`TEL-07`) (100% concluída)
* `ReviewService` com salvamento de rascunho (`DRAFT`), conclusão serializada (`lockForUpdate`), **sigilo estrito no servidor (`CT-006`)**, revelação simultânea (`CT-007`) e edição antes/após revelação sem reativar sigilo (`RN-019`, `CT-008`).

### 2.6 Fase 5 — Histórico Anterior Pós-Desvinculação (`TEL-15`) (100% concluída)
* `VisitPolicy::viewPastHistory` e `PastHistoryController` entregando listagem (com busca por nome e filtro de categoria) e detalhe **estritamente somente leitura** das visitas de grupos encerrados via `VisitParticipant` (`CT-012`, `RNF-SEG-010`).

### 2.7 Fase 6 — Hardening, Automação e Preparação para Produção (PRD) (100% concluída)
* **Hardening Laravel:** `trustProxies(at: '*')` e `SecurityHeadersMiddleware` (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`) em `bootstrap/app.php`; `URL::forceScheme('https')` em produção (`AppServiceProvider`); cookie `Secure` automático em produção (`config/session.php`).
* **Avatar privado (`RF-AUT-007`):** upload comprimido no cliente, substituição/remoção pós-commit e entrega por URL assinada em `ProfileController` + `User::avatarUrl()`.
* **Monitoramento e Keep-Alive Supabase (`Seção 12.2`):** `HealthCheckController` (`GET /health/db` autenticado via `hash_equals` no header `X-Health-Token`) + workflow agendado `.github/workflows/supabase-keepalive.yml` (`0 12 */3 * *`) + pipeline `.github/workflows/ci.yml` (PostgreSQL 16 + PHP 8.4 + Node 22).
* **Container Stateless Render Free:** `Dockerfile` multi-stage (com limites de RAM/OPcache para 512 MB e garantia do pacote `league/flysystem-aws-s3-v3`), `docker/entrypoint.sh`, `.dockerignore`, `render.yaml` e runbook operacional `docs/DEPLOY_AND_OPERATIONS.md` (incluindo rotina `pg_dump`/`pg_restore` e matriz `CT-001..017`).
* **Testes:** `Phase6HardeningTest` (3 cenários). Total final da suíte: **101 testes**.
