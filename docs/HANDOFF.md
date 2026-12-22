# HANDOFF — ReviewFood (MVP)

> **Última atualização:** 22/12/2026  
> **Documento de referência (baseline):** `docs/EFT-RR-MVP-001_v1.1.md`  
> **Stack:** Laravel 13, PHP 8.3+, PostgreSQL, Blade, Tailwind CSS v4, Vite 8, PHPUnit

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
* Design System Tailwind v4 (`DESIGN.md`), layouts `<x-layouts.guest>` e `<x-layouts.app>`, modal global personalizado `<x-confirm-modal />`, motor JS unificado sem recarregamento de página (`data-ajax-form` + validação em tempo real em `resources/js/app.js`), telas `TEL-01`, `TEL-02`, `TEL-10`, `TEL-11`, `TEL-14`, `verify-email` e `invitations/show`.

### 2.3 Fase 2A — Taxonomias do Grupo (`TEL-12`) e Isolamento *Cross-Group* (`RN-033` / `CT-015`) (concluída)
* **Query Scope:** `Category::scopeAvailableForGroup()` retornando categorias `DEFAULT` + `CUSTOM` do grupo com agrupamento seguro de parênteses no `OR`.
* **Regras reutilizáveis *cross-group*:** `App\Rules\ValidGroupCategory` e `App\Rules\ValidGroupTag` prontas para uso nos formulários de Restaurantes e Visitas (`CT-015`).
* **Policies, Form Requests e Controllers:** `CategoryPolicy`, `TagPolicy`, `Store/UpdateCategoryRequest`, `Store/UpdateTagRequest`, `CategoryController` e `TagController`.
* **Tela `TEL-12`:** `resources/views/taxonomies/index.blade.php` com ações por ícone lado a lado (renomear + excluir) e modal personalizado `<x-confirm-modal />`.
* **Testes:** `TaxonomyTest` (8 testes).

### 2.4 Fase 2B — Cadastro de Restaurantes, Storage Privado, Detalhes e Arquivamento (`TEL-04`, `TEL-05`, `TEL-13`) (concluída)
* **Disco privado `photos` e `StorageService` (`RN-030`, `RNF-SEG-005`, `RNF-SEG-006`, `RN-034`):**
  * Configurado disco privado `photos` em `config/filesystems.php` (driver `local` em `storage/app/private/photos` para desenvolvimento/testes e `s3` via `PHOTOS_DISK_DRIVER=s3` para Supabase Storage em produção).
  * `StorageService` valida MIME real por *magic bytes* (`image/jpeg`, `image/png`, `image/webp`) e tamanho (`<= 5 MB`), salva com nome `UUID` aleatório retornando `disk` + `path`, gera URLs temporárias assinadas de 15 min (vinculadas ao `uid` na rota privada `MediaController` local ou *presigned URL* S3 em produção) e remove arquivos órfãos somente após commit (`DB::afterCommit`).
* **Compressão *client-side* `<canvas>` (`RNF-PER-003`):**
  * Implementada em `resources/js/app.js` para `input[type="file"][data-compress-image]`, redimensionando imagens até `1600px` no maior lado e convertendo para WebP (fallback JPEG) com alvo `< 500 KB`, pré-visualização instantânea e sincronização automática com `FormData` sem recarregar a página.
* **Domínio, Autorização e Controllers de Restaurantes:**
  * `Restaurant` enriquecido com scopes `active()` / `archived()` e `coverPhotoUrl()`.
  * `RestaurantPolicy` (`CT-003`), `StoreRestaurantRequest` e `UpdateRestaurantRequest` (ambas com `ValidGroupCategory` — `CT-015`).
  * `RestaurantService` transacional com `lockForUpdate()` para `archive`, `restore` e `delete` (`RN-024`, `CT-010`) e limpeza pós-commit de fotos.
  * `RestaurantController`, `RestaurantArchiveController` e `MediaController` registrados em `routes/web.php`.
* **Telas `TEL-04`, `TEL-05` e `TEL-13`:**
  * Botão global `+` ativado no rodapé mobile e na barra superior desktop (`components/layouts/app.blade.php`).
  * `restaurants/create.blade.php`, `restaurants/edit.blade.php` e `restaurants/_form.blade.php` (`TEL-04`).
  * `restaurants/show.blade.php` (`TEL-05`) fiel ao editorial de `detalhes_casa_toscana`, exibindo `"Não informado"` para métricas ausentes (`UC-06`, `RN-023`) e alternando dinamicamente entre *Excluir* (0 visitas) e *Arquivar* / *Restaurar* ($\ge 1$ visita) com `<x-confirm-modal />`.
  * `restaurants/archived.blade.php` (`TEL-13`) integrada ao menu de `Perfil` (`TEL-10`).
* **Testes:** `RestaurantTest` (8 testes cobrindo cadastro rápido, `CT-011` mídia privada/URL assinada/expiração, substituição e remoção de capa pelo parceiro `RN-003`, `CT-015`, `CT-003` e `CT-010`). Total da suíte: **80 testes**.

---

## 3. Próximos Passos

### Etapa 2C — Preferências Individuais (`Favorito` / `Não voltaria`) e Listas Principais (`TEL-03`, `TEL-08`, `TEL-09`)
1. `RestaurantPreferenceController` + serviço/regra de exclusividade mútua por usuário (`RN-011`, `CT-009`), integrando os botões *Favorito* e *Não voltaria* na `TEL-05` sem recarregamento.
2. Substituir o placeholder de `home` pela lista viva **Quero conhecer** (`TEL-03`: cards enxutos com foto assinada, nome e categoria, busca por nome case-insensitive, filtro de categoria, ordenação *Mais recente / Mais antigo* e paginação).
3. Criar as telas **Visitados** (`TEL-08`) e **Favoritos** (`TEL-09`) com busca, filtros aplicáveis por aba (Seção 7.3) e ativar os links na navegação principal, fechando 100% da **Fase 2** (`CT-009`, `CT-013`).

### Fases 3 a 6
* **Fase 3:** Visitas (`TEL-06` dinâmica Alpine + `fetch()`/CSRF, itens, fotos, tags com `ValidGroupTag`, exclusão de visita `UC-09` / `CT-016`).
* **Fase 4:** Avaliações secretas (`ReviewService`, sigilo server-side, revelação simultânea `CT-006`..`008`).
* **Fase 5:** Indicadores consolidados avançados, filtros completos de notas/ticket e `TEL-15` (*Histórico anterior* somente leitura `CT-012`).
* **Fase 6:** Hardening, keep-alive Supabase Free no GitHub Actions, backup/restore e deploy Render Free.
