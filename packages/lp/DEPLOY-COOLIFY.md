# Deploying VAIF LP on Coolify

The landing page (`packages/lp`) is a plain **PHP 8.2 + Nginx** app (no framework).
This folder contains a `Dockerfile` and `deploy/` assets for a single-container
deployment. Configure the app in Coolify as a **Dockerfile** build.

---

## 1. Coolify Application Settings

| Setting | Value |
|---|---|
| Build Type | **Dockerfile** |
| Base Directory | `/packages/lp` |
| Ports Exposes | `80` |
| Build Pack | Dockerfile (leave Dockerfile path default: `Dockerfile`) |

> Because this is a monorepo, the **Base Directory must be `/packages/lp`**.
> The Dockerfile copies everything from that directory into the image.

Connect the app to the repo `g-dias-maciel/vaif` (branch `main`).

---

## 2. Environment Variables

Set these in the Coolify **Environment Variables** tab. Secrets are read at
runtime via `getenv()` in the PHP API files.

| Variable | Description | Required |
|---|---|---|
| `DB_HOST` | MySQL host (Coolify DB internal hostname) | ✅ |
| `DB_NAME` | Database name | ✅ |
| `DB_USER` | Database user | ✅ |
| `DB_PASSWORD` | Database password | ✅ |
| `N8N_LEAD_WEBHOOK_URL` | n8n webhook for new leads | optional |
| `N8N_CALENDAR_WEBHOOK_URL` | n8n webhook for calendar bookings | optional |
| `N8N_AGENDA_WEBHOOK_URL` | n8n webhook for artist agenda availability + block/unblock (webhook path `calendar`) | optional |
| `N8N_ONBOARD_WEBHOOK_URL` | n8n webhook for artist onboarding — validate/status/consume QR connect (webhook path `onboard-api`). Set to `https://n8n.vaif.com.br/webhook/onboard-api`. Without it `/onboard/*` shows "Em manutenção" | required for `/onboard/*` |
| `N8N_DIAGNOSTICO_WEBHOOK_URL` | n8n webhook for the free diagnostic form (`/api/leads/diagnostico.php`) — leads are sent to Telegram approval then emailed. Set to `https://n8n.vaif.com.br/webhook/diagnostico` | optional |
| `CRM_INGEST_URL` | Internal CRM ingest endpoint: `https://crm.vaif.com.br/api/sales/prospects` | required for the sales CRM |
| `CRM_INGEST_TOKEN` | Bearer token for the CRM ingest endpoint; must match `SALES_INGEST_TOKEN` in the CRM | required for the sales CRM |
| `API_CREATE_KEY` | Shared secret for the authenticated artist-creation endpoint (`POST /api/artists/create.php`) and legacy fallback for the review panel | required for automation |
| `LP_ARTIST_API_KEY` | Shared secret the CRM sends as `X-Api-Key` to `GET /api/artists/profile.php`. Leave empty only in local development. | required for the CRM content workflow |
| `LP_INTAKE_API_KEY` | Shared secret the CRM sends as `X-Api-Key` to `POST /api/artists/intake-token.php` when generating a landing-page intake link. | required for the CRM intake link |
| `LP_BASE_URL` | Public base URL used by dynamic `llms.txt`, `sitemap.xml` and the profile API. Defaults to `https://vaif.com.br`. | optional |
| `ARTISTS_ADMIN_TOKEN` | Secret token that unlocks the artist review panel at `/artistas-admin/<token>`. Falls back to `API_CREATE_KEY` if unset. Generate something long and random. | required for the review panel |

Use Coolify's **`@` secret/database linking** if you attach a Coolify-managed
MySQL database so credentials are injected automatically.

---

## 3. Routing

Routing for `/blog`, `/artists`, `/onboard`, `/agenda`, `/novo-artista` and
`/artistas-admin` is handled by the bundled `deploy/nginx.conf` **inside the
container** — no Custom Nginx Config is needed for the Docker deployment.

The same file also routes the dynamic discovery endpoints:

| URL | Handler |
|---|---|
| `/sitemap.xml` | `sitemap.php` (blog posts + artist pages) |
| `/llms.txt` | `llms.php` (artists + published posts, generated at request time) |
| `/blog/feed.xml` | `blog/index.php` (RSS 2.0) |
| `/vaif-blog-indexnow-2026.txt` | static IndexNow key file |
| `/api/artists/profile.php` | public artist profile feed used by the CRM |

> The legacy `nginx-routing.conf` file is only for the old manual
> (non-Docker) Coolify setup. It is not used by this Docker build.

---

## 4. Database

The app expects a `leads` table. If you haven't already, create it on your MySQL
database:

```sql
CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255),
    whatsapp VARCHAR(20),
    instagram VARCHAR(255),
    email VARCHAR(255),
    studio VARCHAR(255),
    origem VARCHAR(50),
    faturamento DECIMAL(12,2),
    ticket DECIMAL(12,2),
    sessoes INT,
    horas_admin DECIMAL(6,2),
    valor_hora DECIMAL(12,2),
    horas_secretario DECIMAL(8,2),
    prejuizo_mensal DECIMAL(12,2),
    potencial_lucro DECIMAL(12,2),
    data_agendamento DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

If the `leads` table already exists (it does for the calculadora), run this
migration instead of recreating it — the diagnostic form
(`api/leads/diagnostico.php`) now inserts into the same table and needs these
three extra columns:

```sql
ALTER TABLE leads ADD COLUMN email  VARCHAR(255) NULL AFTER instagram;
ALTER TABLE leads ADD COLUMN studio VARCHAR(255) NULL AFTER email;
ALTER TABLE leads ADD COLUMN origem VARCHAR(50)  NULL AFTER studio;
```

The artist intake workflow uses a separate `artists` table, which the app
auto-creates on first use (`CREATE TABLE IF NOT EXISTS` in
`lib/artists/store.php`). A copy of the schema lives in
`migrations/001_artists.sql` if you prefer to run it manually.

Artist photo uploads need a raised request-size limit. The image already ships
`deploy/php.ini` (`upload_max_filesize = 20M`, `post_max_size = 64M`) and
`deploy/nginx.conf` (`client_max_body_size 64M`). If you override the image's
PHP config on Coolify, keep those values in sync or 15 MB uploads will be
rejected before the application can validate them.


---

## 5. Local Verification

Build and run the image locally before deploying:

```bash
cd packages/lp
docker build -t vaif-lp .
docker run --rm -p 8080:80 -e DB_HOST=... -e DB_NAME=... -e DB_USER=... -e DB_PASSWORD=... vaif-lp
```

Then check:
- `curl -I http://localhost:8080/` → 200
- `curl -I http://localhost:8080/blog` → 200
- `curl -I http://localhost:8080/artists/adriano-santos` → 200
- `curl -I http://localhost:8080/css/style.css` → 200
