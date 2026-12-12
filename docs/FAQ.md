# FAQ

Maintained by Platform team. Add a question every time a team gets stuck on something another team could hit too.

## Setup

**Composer or Laravel fails with a PHP version error (XAMPP defaults to PHP 8.2)**
Laravel 13 requires PHP 8.3+. Install PHP 8.3+ (e.g. via `winget install PHP.PHP.8.3` or Laravel Herd), put it ahead of `C:\xampp\php` in your `PATH`, and enable `pdo_sqlite`, `sqlite3`, `openssl`, `mbstring`, `curl`, `fileinfo`, and `zip` in `php.ini`.

**What is the fresh-clone setup sequence?**
From the repo root, run:
`composer install && cp .env.example .env && php artisan key:generate && php artisan migrate:fresh --seed`
Then run `php artisan test` to verify everything passes.

**Uploaded product images are broken or return 404**
Run `php artisan storage:link` once so `public/storage` points to `storage/app/public`.

**`could not find driver` when migrating**
Enable `pdo_sqlite` (or `pdo_mysql`) in `php.ini`. In XAMPP: open `php.ini`, remove the `;` before `extension=pdo_sqlite`, restart.

**`No application encryption key has been specified`**
Run `php artisan key:generate`.

**My new route returns 404**
Check that it is in your module's `routes.php`, then run `php artisan route:clear` and `php artisan route:list --path=<your-uri>`.

## Git

**I committed to `develop` by mistake**
Don't push. Run `git branch feature/<module>-<task>` (saves your work), then `git reset --hard origin/develop`, then `git checkout feature/<module>-<task>`.

**My PR has conflicts**
`git checkout develop && git pull && git checkout <your-branch> && git merge develop`, fix the marked files, then commit and push. Ask Platform team if the conflict is in another team's files.

**I accidentally staged or committed `composer.lock`, `.env`, or `database/database.sqlite`**
Never commit these files. Unstage them with `git reset HEAD composer.lock .env database/database.sqlite` (or remove from the last commit with `git rm --cached <file> && git commit --amend --no-edit`) before pushing.

**Why does CI show `action_required` on my fork PR?**
GitHub holds workflow runs from first-time fork contributors until a maintainer clicks **Approve and run** on the PR's Checks tab. While waiting, make sure your module `README.md` checklist and `Closes #<issue>` in the PR description are up to date.

## Modules

**How do I call another team's code?**
Type-hint its interface from `app/Contracts` in your constructor or controller method. Laravel passes in the implementation.

**I need another team's method that isn't built yet**
Code against the interface anyway; the starter returns safe placeholder data. Tell that team directly or through their liaison.
