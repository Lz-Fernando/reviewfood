# Guia de Publicação em Produção (PRD), Keep-Alive e Backup — Diário Gastronômico (ReviewFood)

> **Topologia oficial (`ADR-012`):** GitHub + GitHub Actions → Render Free (Docker Stateless 512 MB) + Supabase Free (PostgreSQL + Storage S3 Privado).

---

## 1. Pré-requisito Local antes do Primeiro Push de Produção

Para fixar o driver S3 no `composer.lock` do repositório (o `Dockerfile` já possui *fallback* automático, mas versionar no `composer.lock` garante builds determinísticos), rode uma única vez no terminal local:

```powershell
composer require league/flysystem-aws-s3-v3
```

---

## 2. Configuração do Supabase Free (Banco + Storage Privado)

1. Crie um projeto no **Supabase** (Free Tier).
2. **PostgreSQL (`Database > Connect`):**
   * Copie os dados do **Session Pooler** (IPv4 compatível com Render e GitHub Actions, porta `5432` ou `6543`):
     * `DB_HOST`, `DB_PORT`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`.
   * Guarde também a URI completa (`postgresql://...`) para o secret `SUPABASE_KEEPALIVE_DB_URL` no GitHub.
3. **Storage Privado (`Storage > Buckets`):**
   * Crie um bucket chamado `photos` com a opção **Public bucket DESMARCADA (Privado)** (`RNF-SEG-005`).
   * Em **Project Settings > Storage > S3 Connection**:
     * Copie o **Endpoint** (`AWS_ENDPOINT`) e a **Region** (`AWS_DEFAULT_REGION`).
     * Gere um par **S3 Access Key** (`AWS_ACCESS_KEY_ID` e `AWS_SECRET_ACCESS_KEY`).
     * Defina `AWS_BUCKET=photos`, `AWS_USE_PATH_STYLE_ENDPOINT=true` e `PHOTOS_DISK_DRIVER=s3`.

---

## 3. Configuração do Google OAuth e E-mail Transacional via API HTTPS (Brevo Free)

1. No **Google Cloud Console > APIs & Services > Credentials**:
   * Adicione em *Authorized redirect URIs* a URL HTTPS final do Render:
     `https://<seu-servico>.onrender.com/auth/google/callback`
2. **E-mail Transacional via HTTPS (porta `443`) — Brevo Free (300 e-mails/dia grátis):**
   * *Por que API HTTPS e não SMTP?* O plano gratuito do Render bloqueia portas de saída SMTP (`25`, `465` e `587`). O driver nativo `MAIL_MAILER=brevo` envia via `https://api.brevo.com/v3/smtp/email` na porta `443`.
   * Crie uma conta gratuita em https://www.brevo.com.
   * Em **Senders, Domains & Dedicated IPs > Senders**, confirme o seu endereço de e-mail remetente (`MAIL_FROM_ADDRESS`).
   * Em **SMTP & API > API Keys**, gere uma chave de API (`xkeysib-...`) e configure no Render:
     * `MAIL_MAILER=brevo`
     * `BREVO_API_KEY=xkeysib-...`
     * `MAIL_FROM_ADDRESS=seuemail@verificado.com`

---

## 4. Deploy no Render Free

1. Faça push do repositório para o **GitHub**.
2. No **Render**, escolha **New > Blueprint** (que lerá automaticamente o arquivo `render.yaml`) ou **New > Web Service (Docker)**.
3. Preencha as variáveis secretas (`sync: false` no `render.yaml`), incluindo:
   * `APP_KEY`: gere localmente com `php artisan key:generate --show`
   * `APP_URL`: `https://<seu-servico>.onrender.com`
   * `GOOGLE_REDIRECT_URI`: `https://<seu-servico>.onrender.com/auth/google/callback`
   * `HEALTH_CHECK_TOKEN`: gere um token aleatório longo (ex.: 64 caracteres hexadecimais)
4. A cada deploy, o `docker/entrypoint.sh` executará automaticamente:
   * `php artisan config:cache`, `route:cache`, `view:cache`
   * `php artisan migrate --force`
   * `php artisan db:seed --class=CategorySeeder --force` (idempotente)

---

## 5. Ativação do Keep-Alive do Supabase no GitHub Actions (`Seção 12.2`)

Para impedir que o projeto **Supabase Free** seja pausado caso o casal passe mais de 7 dias sem abrir o aplicativo:

1. No repositório do GitHub, abra **Settings > Secrets and variables > Actions**.
2. Cadastre os seguintes *Repository Secrets*:
   * `SUPABASE_KEEPALIVE_DB_URL`: URI PostgreSQL do Supabase (`postgresql://usuario:senha@host:5432/postgres?sslmode=require`).
   * *(Opcional complementar)* `APP_HEALTH_CHECK_URL`: `https://<seu-servico>.onrender.com/health/db` e `HEALTH_CHECK_TOKEN`: mesmo valor configurado no Render.
3. Abra a aba **Actions > Supabase Free Keep-Alive** e clique em **Run workflow** uma vez para validar o sinal verde. A partir daí, ele rodará sozinho a cada 3 dias (`0 12 */3 * *`) e enviará alerta por e-mail caso falhe.

---

## 6. Rotina de Backup e Restauração (`Seção 12.4`)

### 6.1 Backup completo do PostgreSQL (`pg_dump`)
Execute antes de migrations estruturais relevantes e mensalmente enquanto operar no Free Tier:

```powershell
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
pg_dump "postgresql://<USER>:<PASSWORD>@<HOST>:5432/postgres?sslmode=require" `
  --format=custom `
  --no-owner `
  --no-privileges `
  --file="backup_reviewfood_$timestamp.dump"
```

### 6.2 Teste e procedimento de restauração (`pg_restore`)
Para validar a restauração em um banco local/homologação limpo:

```powershell
createdb -U postgres reviewfood_restore_check
pg_restore `
  --dbname="postgresql://postgres:<SENHA_LOCAL>@localhost:5432/reviewfood_restore_check" `
  --no-owner `
  --no-privileges `
  --clean `
  --if-exists `
  "backup_reviewfood_<TIMESTAMP>.dump"
```

### 6.3 Backup das fotos privadas
Exporte periodicamente os objetos do bucket privado `photos` usando a CLI compatível com S3 (`aws s3 sync s3://photos ./backup_photos --endpoint-url <AWS_ENDPOINT>`).

---

## 7. Matriz Final de Rastreabilidade dos Cenários Críticos (`CT-001` a `CT-017`)

| ID | Cenário Oficial | Cobertura Automatizada |
| :--- | :--- | :--- |
| `CT-001` | Convite, aceite encerrando grupo individual vazio e compartilhamento a dois | `GroupServiceTest`, `PartnerControllerTest`, `Phase1ViewsTest` |
| `CT-002` | Bloqueio de 3º membro sob concorrência (`FOR UPDATE` + trigger PostgreSQL) | `GroupServiceTest` |
| `CT-003` | Bloqueio `403` contra acesso cruzado por UUID (restaurante, visita, avaliação) | `RestaurantTest`, `VisitTest`, `ReviewTest` |
| `CT-004` | 1ª visita promove para `VISITED`, adiciona 2 participantes, usa `APP_TIMEZONE` e bloqueia futuro | `VisitTest` |
| `CT-005` | Cálculo decimal exato de subtotais, total da visita e valor por pessoa | `VisitTest` |
| `CT-006` | Avaliação A concluída permanece 100% ausente do HTML e JSON entregues a B | `ReviewTest` |
| `CT-007` | Conclusão de B revela simultaneamente ambas e calcula médias da visita e do restaurante | `ReviewTest` |
| `CT-008` | Editar avaliação após revelação recalcula médias sem reativar o sigilo | `ReviewTest` |
| `CT-009` | `Favorito` e `Não voltaria` mutuamente exclusivos por usuário sem afetar parceiro | `RestaurantPreferenceAndListTest` |
| `CT-010` | Restaurante sem visitas é excluído fisicamente; com visitas é arquivado e restaurado | `RestaurantTest` |
| `CT-011` | Fotos privadas (`disk` + `path`) servidas apenas via URL temporária assinada autorizada | `RestaurantTest`, `VisitTest`, `Phase6HardeningTest` |
| `CT-012` | Desvinculação cria novos grupos individuais vazios e libera *Histórico anterior* somente leitura | `GroupServiceTest`, `PastHistoryTest` |
| `CT-013` | Busca por nome e filtros combinados por aba isolam grupo ativo e respeitam *Não informado* | `RestaurantTest`, `RestaurantPreferenceAndListTest` |
| `CT-014` | Interface mobile `360px` sem rolagem horizontal e `TEL-06` dinâmica via `fetch()` + CSRF | Views `TEL-01..15` + `visit-workspace.js` |
| `CT-015` | Bloqueio *cross-group* de categoria personalizada ou tag de outro grupo | `TaxonomyTest`, `RestaurantTest`, `VisitTest` |
| `CT-016` | Exclusão de visita remove filhos + fotos no storage pós-commit e reverte para `TO_VISIT` | `VisitTest` |
| `CT-017` | Login Google em e-mail local não verificado zera senha não verificada (*pre-account takeover*) | `GoogleAuthTest` |
