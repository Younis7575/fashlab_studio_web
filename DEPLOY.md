# CI/CD — GitHub → Hostinger (fashlabstudio.com)

Every push to `main` runs the tests, then rsyncs the site over SSH to
Hostinger: `~/domains/fashlabstudio.com/public_html/`.

Workflow: [`.github/workflows/deploy.yml`](.github/workflows/deploy.yml)

## GitHub secrets (already set)
| Secret | Purpose |
|---|---|
| `HOSTINGER_SSH_KEY` | private deploy key (public half is in hPanel → Advanced → SSH Access as `fashlab-github-actions`) |
| `HOSTINGER_HOST` / `HOSTINGER_PORT` / `HOSTINGER_USER` | SSH target |
| `HOSTINGER_KNOWN_HOSTS` | pinned server host keys |

## Never touched by deploys
- `config/config.php` — production config (DB name/user; password lives in `~/domains/fashlabstudio.com/private/db.secret`, outside the web root)
- `uploads/` — admin-uploaded images

## Manual run
GitHub → Actions → *Deploy to Hostinger* → **Run workflow**.
