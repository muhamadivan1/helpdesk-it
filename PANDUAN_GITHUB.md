# Panduan Upload ke GitHub

Panduan ini berisi **97 commit kecil** (umumnya 1–4 file per commit) dengan format [Conventional Commits](https://www.conventionalcommits.org/id/v1.0.0/), disusun berurutan seperti riwayat proyek nyata: fondasi Laravel, database, domain, controller, tes, frontend, mode demo, CI/Docker, lalu dokumentasi. Semuanya ada dalam **satu blok** yang bisa disalin sekaligus, dari `git init` sampai push dan tag rilis `v1.0.0`.

## 1. Persiapan (sekali saja)

1. Pastikan Git sudah terpasang: `git --version`.
2. Atur identitas Git bila belum pernah:

    ```bash
    git config --global user.name "Muhamad Ivan Fadilah"
    git config --global user.email "email-anda@contoh.com"
    ```

3. Buat repository **kosong** di GitHub bernama `helpdesk-it` (akun `muhamadivan1`). **Jangan** centang opsi menambah README, .gitignore, atau license karena semuanya sudah ada di proyek.
4. Ekstrak ZIP, lalu buka terminal **di dalam folder `helpdesk-it`**. Di Windows disarankan memakai **Git Bash** (klik kanan di folder → _Open Git Bash here_).
5. Pastikan **tidak ada** folder `.git` di dalamnya (ZIP ini memang tidak menyertakannya). Bila Anda sudah menjalankan `composer install`, `npm ci`, atau membuat `.env`, tidak masalah: `vendor/`, `node_modules/`, `.env`, dan hasil build sudah diabaikan oleh `.gitignore`.

## 2. Salin dan Jalankan Blok Ini

```bash
git init
git branch -M main

git add artisan public/index.php public/.htaccess public/robots.txt bootstrap/app.php bootstrap/providers.php bootstrap/cache/.gitignore app/Http/Controllers/Controller.php
git commit -m "chore: bootstrap laravel 13 application" -m "Fresh Laravel skeleton: artisan entry point, front controller, service providers and default configuration."

git add composer.json composer.lock
git commit -m "chore: add composer dependencies" -m "Laravel 13, Inertia Laravel v3 and Ziggy. Pest 4, Pint and Faker for development."

git add .editorconfig .gitattributes .gitignore .env.example
git commit -m "chore: add editor, git and environment settings"

git add storage/app/.gitignore storage/app/private/.gitignore storage/app/public/.gitignore storage/framework/.gitignore storage/framework/cache/.gitignore storage/framework/cache/data/.gitignore storage/framework/cache/locks/.gitignore storage/framework/sessions/.gitignore storage/framework/testing/.gitignore storage/framework/views/.gitignore storage/logs/.gitignore database/.gitignore
git commit -m "chore: add storage directory placeholders"

git add config/app.php
git commit -m "chore(config): set Asia/Jakarta timezone and Indonesian locale"

git add config/auth.php config/cache.php config/database.php config/filesystems.php config/logging.php config/mail.php config/queue.php config/services.php config/session.php
git commit -m "chore(config): add framework configuration files"

git add config/helpdesk.php
git commit -m "feat(config): add helpdesk settings for business hours and sla defaults" -m "Working hours, holidays, auto-close days, at-risk threshold, attachment limits and default SLA targets, overridable from .env."

git add lang/id/validation.php lang/id/auth.php lang/id/pagination.php
git commit -m "feat(i18n): add Indonesian validation, auth and pagination messages"

git add database/migrations/0001_01_01_000000_create_users_table.php
git commit -m "feat(db): extend users table with role, department and active flag"

git add database/migrations/0001_01_01_000001_create_cache_table.php database/migrations/0001_01_01_000002_create_jobs_table.php
git commit -m "chore(db): add cache and jobs tables"

git add database/migrations/2026_12_20_000001_create_notifications_table.php
git commit -m "feat(db): add notifications table"

git add database/migrations/2026_12_20_000010_create_helpdesk_tables.php
git commit -m "feat(db): add helpdesk schema" -m "Categories, SLA policies, tickets with SLA timestamps, comments, private attachments, append-only activities and articles with a FULLTEXT index."

git add app/Enums/Role.php
git commit -m "feat: add role enum"

git add app/Enums/TicketPriority.php
git commit -m "feat: add ticket priority enum"

git add app/Enums/TicketStatus.php
git commit -m "feat: model ticket status as a state machine" -m "Allowed transitions live in the enum so invalid jumps are rejected everywhere."

git add app/Support/BusinessHours.php
git commit -m "feat: add business hours calculator" -m "Pure class that adds working minutes and measures working time between two moments, skipping nights, weekends and holidays."

git add app/Models/User.php
git commit -m "feat(models): add user model with role helpers"

git add app/Models/Category.php app/Models/SlaPolicy.php
git commit -m "feat(models): add category and sla policy models"

git add app/Models/Ticket.php
git commit -m "feat(models): add ticket model with visibility and search scopes"

git add app/Models/TicketComment.php app/Models/TicketAttachment.php app/Models/TicketActivity.php
git commit -m "feat(models): add ticket comment, attachment and activity models"

git add app/Models/Article.php
git commit -m "feat(models): add knowledge base article model" -m "Automatic slug and MySQL full-text search with a LIKE fallback."

git add app/Services/SlaService.php
git commit -m "feat: add sla service" -m "Computes due dates, pauses the resolution clock while waiting for the requester and extends the deadline on resume."

git add app/Services/AssignmentService.php
git commit -m "feat: add workload based auto assignment" -m "Category default agent first, then the active agent with the fewest open tickets, then round-robin on ties."

git add app/Notifications/TicketNotification.php
git commit -m "feat: add ticket notification"

git add app/Services/TicketService.php
git commit -m "feat: add ticket service for the full ticket lifecycle" -m "Creating, assigning, status changes, priority changes, replies, internal notes, private attachments, ratings and auto-close, each recorded in the activity log."

git add app/Policies/TicketPolicy.php
git commit -m "feat(auth): add ticket policy"

git add app/Http/Middleware/EnsureRole.php
git commit -m "feat(auth): add role middleware"

git add app/Http/Middleware/HandleInertiaRequests.php
git commit -m "feat: share user, notifications and flash messages with inertia"

git add app/Providers/AppServiceProvider.php
git commit -m "feat: register services and enable strict eloquent mode"

git add app/Http/Requests/StoreTicketRequest.php app/Http/Requests/StoreCommentRequest.php app/Http/Requests/ArticleRequest.php app/Http/Requests/UserRequest.php
git commit -m "feat: add form requests for tickets, comments, articles and users"

git add app/Http/Resources/TicketResource.php
git commit -m "feat: add ticket api resource with sla state"

git add app/Http/Controllers/Auth/LoginController.php
git commit -m "feat(auth): add rate limited login and logout"

git add app/Http/Controllers/ProfileController.php
git commit -m "feat: add profile and password change"

git add app/Http/Controllers/TicketController.php
git commit -m "feat(tickets): add ticket list, create and detail pages"

git add app/Http/Controllers/TicketActionController.php
git commit -m "feat(tickets): add reply, status, assignment, priority, rating and download actions"

git add app/Http/Controllers/DashboardController.php
git commit -m "feat: add role based dashboard"

git add app/Http/Controllers/ArticleController.php
git commit -m "feat(kb): add knowledge base controller"

git add app/Http/Controllers/NotificationController.php
git commit -m "feat: add notification inbox"

git add app/Http/Controllers/ReportController.php
git commit -m "feat(reports): add sla compliance report and csv export" -m "CSV is streamed with a UTF-8 BOM and cells are guarded against formula injection."

git add app/Http/Controllers/Admin/UserController.php app/Http/Controllers/Admin/CategoryController.php app/Http/Controllers/Admin/SlaPolicyController.php
git commit -m "feat(admin): add user, category and sla policy management"

git add routes/web.php
git commit -m "feat: add web routes"

git add app/Console/Commands/AutoCloseResolvedTickets.php routes/console.php
git commit -m "feat: schedule daily auto-close of resolved tickets"

git add database/factories/UserFactory.php database/factories/CategoryFactory.php database/factories/TicketFactory.php database/factories/ArticleFactory.php
git commit -m "feat(db): add model factories"

git add database/seeders/DatabaseSeeder.php
git commit -m "feat(db): add realistic demo seeder" -m "Accounts for every role, categories, knowledge base articles and about 60 tickets over 30 days created through TicketService."

git add phpunit.xml tests/Pest.php tests/TestCase.php
git commit -m "test: configure pest with mysql and shared helpers"

git add tests/Unit/BusinessHoursTest.php tests/Unit/TicketStatusTest.php
git commit -m "test: cover business hours and ticket status rules"

git add tests/Feature/AuthTest.php
git commit -m "test: cover login, lockout and password change"

git add tests/Feature/TicketLifecycleTest.php
git commit -m "test: cover the ticket lifecycle, sla and auto assignment"

git add tests/Feature/AccessControlTest.php
git commit -m "test: cover access control rules"

git add tests/Feature/AdminTest.php
git commit -m "test: cover admin features"

git add tests/Feature/DashboardAndReportTest.php
git commit -m "test: cover dashboards, reports and notifications"

git add tests/Integration/KnowledgeBaseTest.php
git commit -m "test: cover knowledge base search with committed data" -m "FULLTEXT indexes ignore uncommitted rows, so this suite uses DatabaseTruncation instead of transactions."

git add package.json package-lock.json .npmrc vite.config.ts tsconfig.json
git commit -m "chore(frontend): add vite, typescript and npm dependencies"

git add eslint.config.js .prettierrc.json .prettierignore
git commit -m "chore(frontend): configure eslint and prettier"

git add resources/css/app.css resources/views/app.blade.php public/favicon.svg
git commit -m "feat(ui): add tailwind theme and inertia root view"

git add resources/js/app.ts resources/js/ziggy.d.ts
git commit -m "feat(ui): bootstrap inertia vue app with ziggy"

git add resources/js/types/index.ts resources/js/lib/format.ts
git commit -m "feat(ui): add shared types and formatting helpers"

git add resources/js/components/StatusBadge.vue resources/js/components/PriorityBadge.vue resources/js/components/SlaBadge.vue
git commit -m "feat(ui): add status, priority and sla badges"

git add resources/js/components/Card.vue resources/js/components/StatCard.vue resources/js/components/Avatar.vue resources/js/components/EmptyState.vue
git commit -m "feat(ui): add card, stat card, avatar and empty state components"

git add resources/js/components/FormField.vue resources/js/components/FileInput.vue resources/js/components/Modal.vue resources/js/components/Pagination.vue
git commit -m "feat(ui): add form field, file input, modal and pagination components"

git add resources/js/components/TicketTable.vue
git commit -m "feat(ui): add ticket table component"

git add resources/js/layouts/AppLayout.vue
git commit -m "feat(ui): add app layout with sidebar and notifications"

git add resources/js/pages/Auth/Login.vue
git commit -m "feat(ui): add login page"

git add resources/js/pages/Error.vue
git commit -m "feat(ui): add error page"

git add resources/js/pages/Dashboard.vue
git commit -m "feat(ui): add dashboard page with charts"

git add resources/js/pages/Tickets/Index.vue
git commit -m "feat(ui): add ticket list page with filters"

git add resources/js/pages/Tickets/Create.vue
git commit -m "feat(ui): add create ticket page with article suggestions"

git add resources/js/pages/Tickets/Show.vue
git commit -m "feat(ui): add ticket detail page"

git add resources/js/pages/Knowledge/Index.vue resources/js/pages/Knowledge/Show.vue resources/js/pages/Knowledge/Form.vue
git commit -m "feat(ui): add knowledge base pages"

git add resources/js/pages/Notifications/Index.vue resources/js/pages/Profile/Edit.vue
git commit -m "feat(ui): add notifications and profile pages"

git add resources/js/pages/Reports/Index.vue
git commit -m "feat(ui): add reports page"

git add resources/js/pages/Admin/Users.vue resources/js/pages/Admin/Categories.vue resources/js/pages/Admin/Sla.vue
git commit -m "feat(ui): add admin pages for users, categories and sla"

git add vitest.config.ts resources/js/__tests__/format.test.ts resources/js/__tests__/badges.test.ts
git commit -m "test(ui): add vitest component tests"

git add playwright.config.ts e2e/global-setup.ts e2e/helpers.ts e2e/ticket-flow.spec.ts e2e/access.spec.ts
git commit -m "test(e2e): add playwright end-to-end scenarios"

git add app/Console/Commands/ExportDemoSnapshot.php
git commit -m "feat(demo): add snapshot export command"

git add resources/js/demo/types.ts resources/js/demo/businessHours.ts resources/js/demo/domain.ts
git commit -m "feat(demo): port business hours and helpdesk rules to typescript"

git add resources/js/demo/server.ts
git commit -m "feat(demo): add in-browser server that mirrors the laravel controllers"

git add resources/js/demo/snapshot.json resources/js/demo/ziggy.js resources/js/demo/ziggy.d.ts
git commit -m "feat(demo): add demo data snapshot and route list"

git add resources/js/demo/install.ts resources/js/demo/main.ts resources/js/demo/DemoBar.vue
git commit -m "feat(demo): plug the demo server into inertia as its http client"

git add vite.demo.config.ts demo/index.html demo/fix-encoding.mjs
git commit -m "build(demo): bundle the demo into a single html file"

git add resources/js/__tests__/demo-business-hours.test.ts
git commit -m "test(demo): check the typescript port against the php rules"

git add .github/workflows/ci.yml
git commit -m "ci: add lint and test pipeline with mysql"

git add .github/workflows/demo-pages.yml
git commit -m "ci: publish the demo to github pages"

git add .github/dependabot.yml .github/pull_request_template.md .github/ISSUE_TEMPLATE/bug_report.md .github/ISSUE_TEMPLATE/feature_request.md
git commit -m "ci: add dependabot and contribution templates"

git add Dockerfile .dockerignore docker/nginx.conf docker/supervisord.conf docker/entrypoint.sh
git commit -m "build: add docker image with nginx, php-fpm and scheduler"

git add docker-compose.yml
git commit -m "build: add docker compose with mysql"

git add docs/PRD.md
git commit -m "docs: add product requirements document"

git add docs/ARCHITECTURE.md
git commit -m "docs: add architecture overview"

git add docs/adr/0001-monolith-laravel-inertia.md docs/adr/0002-sla-dalam-jam-kerja.md docs/adr/0003-pencarian-fulltext-mysql.md docs/adr/0004-mode-demo-tanpa-server.md
git commit -m "docs: add architecture decision records"

git add docs/DATABASE.md docs/API.md
git commit -m "docs: add database and route reference"

git add docs/UML.md
git commit -m "docs: add uml diagrams"

git add docs/BPMN.md docs/bpmn/penanganan-tiket-to-be.bpmn docs/bpmn/penanganan-tiket-to-be.png
git commit -m "docs: add bpmn process models"

git add docs/TESTING.md docs/SECURITY.md docs/DEPLOYMENT.md
git commit -m "docs: add testing, security and deployment guides"

git add docs/USER_GUIDE.md docs/INTERVIEW_GUIDE.md
git commit -m "docs: add user and interview guides"

git add docs/screenshots/01-login.png docs/screenshots/02-dashboard-admin.png docs/screenshots/03-daftar-tiket.png docs/screenshots/04-detail-tiket.png docs/screenshots/05-buat-tiket-saran-kb.png docs/screenshots/06-basis-pengetahuan.png docs/screenshots/07-laporan.png docs/screenshots/08-kebijakan-sla.png docs/screenshots/09-mobile-teknisi.png
git commit -m "docs: add screenshots"

git add README.md CHANGELOG.md CONTRIBUTING.md LICENSE
git commit -m "docs: add readme, changelog, contributing guide and license"

git add PANDUAN_GITHUB.md
git commit -m "docs: add github commit guide"

git remote add origin https://github.com/muhamadivan1/helpdesk-it.git
git push -u origin main
git tag -a v1.0.0 -m "Helpdesk IT v1.0.0"
git push origin v1.0.0
```

Saat `git push` pertama, GitHub akan meminta login. Gunakan login lewat browser yang muncul atau Personal Access Token sebagai password.

## 3. Setelah Push

1. **Aktifkan demo online**: buka **Settings → Pages → Build and deployment → Source: GitHub Actions**. Lalu buka tab **Actions**, pilih workflow **Demo (GitHub Pages)**, klik **Run workflow**. Setelah selesai, demo tersedia di `https://muhamadivan1.github.io/helpdesk-it/`.
2. Tab **Actions** juga menjalankan workflow **CI** (Pint, ESLint, Prettier, vue-tsc, Pest di MySQL, Vitest, Playwright). Pastikan hijau.
3. Isi bagian **About** repository: deskripsi singkat, tautan demo di atas, dan _topics_ seperti `laravel`, `vue`, `inertiajs`, `mysql`, `tailwindcss`, `helpdesk`, `ticketing-system`, `pest`, `playwright`.
4. Buat **Release** dari tag `v1.0.0` dan salin isi `CHANGELOG.md` sebagai catatan rilis.
5. _Pin_ repository ini di profil GitHub agar mudah dilihat perekrut.

## 4. Ringkasan Commit

| No  | Pesan commit                                                                          | Jumlah file |
| --- | ------------------------------------------------------------------------------------- | ----------- |
| 1   | `chore: bootstrap laravel 13 application`                                             | 8           |
| 2   | `chore: add composer dependencies`                                                    | 2           |
| 3   | `chore: add editor, git and environment settings`                                     | 4           |
| 4   | `chore: add storage directory placeholders`                                           | 12          |
| 5   | `chore(config): set Asia/Jakarta timezone and Indonesian locale`                      | 1           |
| 6   | `chore(config): add framework configuration files`                                    | 9           |
| 7   | `feat(config): add helpdesk settings for business hours and sla defaults`             | 1           |
| 8   | `feat(i18n): add Indonesian validation, auth and pagination messages`                 | 3           |
| 9   | `feat(db): extend users table with role, department and active flag`                  | 1           |
| 10  | `chore(db): add cache and jobs tables`                                                | 2           |
| 11  | `feat(db): add notifications table`                                                   | 1           |
| 12  | `feat(db): add helpdesk schema`                                                       | 1           |
| 13  | `feat: add role enum`                                                                 | 1           |
| 14  | `feat: add ticket priority enum`                                                      | 1           |
| 15  | `feat: model ticket status as a state machine`                                        | 1           |
| 16  | `feat: add business hours calculator`                                                 | 1           |
| 17  | `feat(models): add user model with role helpers`                                      | 1           |
| 18  | `feat(models): add category and sla policy models`                                    | 2           |
| 19  | `feat(models): add ticket model with visibility and search scopes`                    | 1           |
| 20  | `feat(models): add ticket comment, attachment and activity models`                    | 3           |
| 21  | `feat(models): add knowledge base article model`                                      | 1           |
| 22  | `feat: add sla service`                                                               | 1           |
| 23  | `feat: add workload based auto assignment`                                            | 1           |
| 24  | `feat: add ticket notification`                                                       | 1           |
| 25  | `feat: add ticket service for the full ticket lifecycle`                              | 1           |
| 26  | `feat(auth): add ticket policy`                                                       | 1           |
| 27  | `feat(auth): add role middleware`                                                     | 1           |
| 28  | `feat: share user, notifications and flash messages with inertia`                     | 1           |
| 29  | `feat: register services and enable strict eloquent mode`                             | 1           |
| 30  | `feat: add form requests for tickets, comments, articles and users`                   | 4           |
| 31  | `feat: add ticket api resource with sla state`                                        | 1           |
| 32  | `feat(auth): add rate limited login and logout`                                       | 1           |
| 33  | `feat: add profile and password change`                                               | 1           |
| 34  | `feat(tickets): add ticket list, create and detail pages`                             | 1           |
| 35  | `feat(tickets): add reply, status, assignment, priority, rating and download actions` | 1           |
| 36  | `feat: add role based dashboard`                                                      | 1           |
| 37  | `feat(kb): add knowledge base controller`                                             | 1           |
| 38  | `feat: add notification inbox`                                                        | 1           |
| 39  | `feat(reports): add sla compliance report and csv export`                             | 1           |
| 40  | `feat(admin): add user, category and sla policy management`                           | 3           |
| 41  | `feat: add web routes`                                                                | 1           |
| 42  | `feat: schedule daily auto-close of resolved tickets`                                 | 2           |
| 43  | `feat(db): add model factories`                                                       | 4           |
| 44  | `feat(db): add realistic demo seeder`                                                 | 1           |
| 45  | `test: configure pest with mysql and shared helpers`                                  | 3           |
| 46  | `test: cover business hours and ticket status rules`                                  | 2           |
| 47  | `test: cover login, lockout and password change`                                      | 1           |
| 48  | `test: cover the ticket lifecycle, sla and auto assignment`                           | 1           |
| 49  | `test: cover access control rules`                                                    | 1           |
| 50  | `test: cover admin features`                                                          | 1           |
| 51  | `test: cover dashboards, reports and notifications`                                   | 1           |
| 52  | `test: cover knowledge base search with committed data`                               | 1           |
| 53  | `chore(frontend): add vite, typescript and npm dependencies`                          | 5           |
| 54  | `chore(frontend): configure eslint and prettier`                                      | 3           |
| 55  | `feat(ui): add tailwind theme and inertia root view`                                  | 3           |
| 56  | `feat(ui): bootstrap inertia vue app with ziggy`                                      | 2           |
| 57  | `feat(ui): add shared types and formatting helpers`                                   | 2           |
| 58  | `feat(ui): add status, priority and sla badges`                                       | 3           |
| 59  | `feat(ui): add card, stat card, avatar and empty state components`                    | 4           |
| 60  | `feat(ui): add form field, file input, modal and pagination components`               | 4           |
| 61  | `feat(ui): add ticket table component`                                                | 1           |
| 62  | `feat(ui): add app layout with sidebar and notifications`                             | 1           |
| 63  | `feat(ui): add login page`                                                            | 1           |
| 64  | `feat(ui): add error page`                                                            | 1           |
| 65  | `feat(ui): add dashboard page with charts`                                            | 1           |
| 66  | `feat(ui): add ticket list page with filters`                                         | 1           |
| 67  | `feat(ui): add create ticket page with article suggestions`                           | 1           |
| 68  | `feat(ui): add ticket detail page`                                                    | 1           |
| 69  | `feat(ui): add knowledge base pages`                                                  | 3           |
| 70  | `feat(ui): add notifications and profile pages`                                       | 2           |
| 71  | `feat(ui): add reports page`                                                          | 1           |
| 72  | `feat(ui): add admin pages for users, categories and sla`                             | 3           |
| 73  | `test(ui): add vitest component tests`                                                | 3           |
| 74  | `test(e2e): add playwright end-to-end scenarios`                                      | 5           |
| 75  | `feat(demo): add snapshot export command`                                             | 1           |
| 76  | `feat(demo): port business hours and helpdesk rules to typescript`                    | 3           |
| 77  | `feat(demo): add in-browser server that mirrors the laravel controllers`              | 1           |
| 78  | `feat(demo): add demo data snapshot and route list`                                   | 3           |
| 79  | `feat(demo): plug the demo server into inertia as its http client`                    | 3           |
| 80  | `build(demo): bundle the demo into a single html file`                                | 3           |
| 81  | `test(demo): check the typescript port against the php rules`                         | 1           |
| 82  | `ci: add lint and test pipeline with mysql`                                           | 1           |
| 83  | `ci: publish the demo to github pages`                                                | 1           |
| 84  | `ci: add dependabot and contribution templates`                                       | 4           |
| 85  | `build: add docker image with nginx, php-fpm and scheduler`                           | 5           |
| 86  | `build: add docker compose with mysql`                                                | 1           |
| 87  | `docs: add product requirements document`                                             | 1           |
| 88  | `docs: add architecture overview`                                                     | 1           |
| 89  | `docs: add architecture decision records`                                             | 4           |
| 90  | `docs: add database and route reference`                                              | 2           |
| 91  | `docs: add uml diagrams`                                                              | 1           |
| 92  | `docs: add bpmn process models`                                                       | 3           |
| 93  | `docs: add testing, security and deployment guides`                                   | 3           |
| 94  | `docs: add user and interview guides`                                                 | 2           |
| 95  | `docs: add screenshots`                                                               | 9           |
| 96  | `docs: add readme, changelog, contributing guide and license`                         | 4           |
| 97  | `docs: add github commit guide`                                                       | 1           |

## 5. Bila Terjadi Masalah

| Pesan                                                 | Solusi                                                                                       |
| ----------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| `remote origin already exists`                        | `git remote set-url origin https://github.com/muhamadivan1/helpdesk-it.git`                  |
| `failed to push some refs` (repo GitHub tidak kosong) | Hapus repo lalu buat ulang tanpa README, atau `git pull --rebase origin main` lalu push lagi |
| `pathspec ... did not match any files`                | Terminal tidak berada di folder root proyek. Jalankan `cd helpdesk-it` dulu                  |
| `Author identity unknown`                             | Jalankan langkah 1.2 lalu ulangi blok mulai dari baris `git add` yang gagal                  |
| Halaman Pages 404                                     | Pastikan langkah 3.1 sudah dilakukan dan workflow **Demo (GitHub Pages)** sudah hijau        |

## 6. Alur Kerja Selanjutnya (fitur baru)

```bash
git switch -c feat/notifikasi-email
# ... ubah kode, lalu jalankan pemeriksaan:
vendor/bin/pint && npm run format && npm run lint && npm run typecheck
vendor/bin/pest && npm test
git add .
git commit -m "feat(tickets): kirim email saat status tiket berubah"
git push -u origin feat/notifikasi-email
# buka Pull Request di GitHub, tunggu CI hijau, lalu merge
```
