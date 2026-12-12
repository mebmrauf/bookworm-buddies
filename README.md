# Bookworm Buddies

**A free book-sharing community for readers in Bangladesh.**

[![CI](https://github.com/mebmrauf/bookworm-buddies/actions/workflows/ci.yml/badge.svg)](https://github.com/mebmrauf/bookworm-buddies/actions/workflows/ci.yml) · PHP 8.1+ · MIT License

Bookworm Buddies helps readers find books nearby and pass along the ones they have finished. Anyone can browse without an account; readers can join to lend, swap, or give away physical books. The goal is simple: make local shelves visible so a good book can find its next reader.

## How it works

1. **Find a book** — Browse by city, search by title or author, and filter by availability or listing type.
2. **Make a request** — Ask to borrow a book, swap for it, or take it as a giveaway. The owner chooses whether to accept.
3. **Arrange the handover** — Accepted requests open a private chat. Readers can agree to meet in a public place or use a courier.
4. **Close the loop** — Track loan return dates, confirm completed exchanges, and leave ratings for the community.

## What readers can do

- List books to lend, give away, or swap, with meet-up or courier handover options.
- Browse books by city and sort by newest, most requested, or top rated.
- Manage requests, private exchange chats, return reminders, and reader ratings.
- Share book reviews on the community blog and discover daily book quotes.
- Use the installable web app on a phone or desktop.

## Built with

- **PHP 8.1+** with no application framework or front-end build step.
- **TiDB Serverless** for the database, using its MySQL-compatible connection protocol.
- **Cloudinary** for book-cover and profile-image uploads.
- **Resend** for verification, account recovery, and reminder emails.
- **Vercel** support for serverless deployment, as well as traditional PHP hosting.

The search implementation uses TiDB's `fts_match_word()` function, so a plain MySQL server is not a complete drop-in replacement.

## Project structure

| Path | Purpose |
|---|---|
| `public/` | Web entry points and static assets; configure this as the document root |
| `public/actions/` | Form handlers for account, book, request, and moderation actions |
| `src/` | Shared database, authentication, validation, search, chat, and service code |
| `templates/` | Shared layouts and reusable page components |
| `database/` | Database schema and performance indexes |
| `tools/` | CLI utilities, demo data, and end-to-end tests |
| `api/` | Vercel serverless entry point |

## Run locally

### Requirements

- PHP 8.1+ with `mysqli`, `mbstring`, and `curl`; `gd` is needed for image uploads.
- A TiDB database and its CA certificate.
- Cloudinary and Resend credentials for image uploads and email features. They can be left blank during basic local development.

### Setup

1. Clone the repository and create local configuration:

   ```bash
   git clone https://github.com/mebmrauf/bookworm-buddies.git
   cd bookworm-buddies
   cp .env.example .env
   cp config.example.php config.php
   ```

2. Set `MYSQL_URL` in `.env` to your TiDB connection URL. Save the database CA certificate as `ca.pem` and set `MYSQL_SSL_CA=ca.pem`.
3. Load `database/schema.sql`, then `database/scale.sql`, into the configured database.
4. Optionally add demo data to an empty database. The generated logins are saved to `demo-accounts.txt`:

   ```bash
   php tools/seed.php
   php tools/seed-covers.php
   ```

5. Start the local PHP server:

   ```bash
   php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8000 -t public
   ```

Then open `http://localhost:8000`.

## Admin and scheduled reminders

The admin area is available at `/admin` after configuration. Create a password hash of at least 12 characters with:

```bash
php tools/hash-password.php
```

Set `ADMIN_EMAIL` and `ADMIN_PASSWORD_HASH` in `.env`.

To send loan reminders automatically, set a long random `CRON_TOKEN` (for example, `openssl rand -hex 32`) and configure a daily scheduler to call `https://your-site/cron.php?token=YOUR_TOKEN`. The admin dashboard can also send reminders manually.

## Deploy

### Vercel

The production Vercel project is connected to the GitLab mirror. The GitHub **Mirror to GitLab** workflow syncs repository refs, and Vercel's Git integration deploys from the configured production branch (`main`). Configure the environment variables from `.env` (`MYSQL_URL`, `MYSQL_SSL_CA`, `CLOUDINARY_*`, `ADMIN_*`, `APP_URL`, `CRON_TOKEN`, and `EMAIL_*`). `vercel.json` routes requests to the PHP serverless entry point and serves static assets from the CDN. Use a Resend sender on a verified domain.

### Other PHP hosts

Set the web server's document root to `public/` so configuration and source files are not web-accessible. Set `APP_URL` to the public site URL, use HTTPS and a verified Resend sender, and configure `upload_max_filesize=10M` and `post_max_size=12M`. GD is required for image uploads.

## Checks and Git workflow

Run the PHPUnit unit tests with:

```bash
cd tests
composer install
composer test
```

Run the end-to-end suite locally with:

```bash
php tools/test.php
```

The end-to-end suite uses a separate `bookworm_test` database created from `database/schema.sql` and `database/scale.sql`; never point it at production data. It does not send email or upload images by default. `--real-services` contacts Resend and Cloudinary and may use your service quotas.

GitHub Actions checks PHP syntax and runs the PHPUnit unit tests on pull requests to `main` and pushes to `main`. The end-to-end suite is not run in CI because it requires a dedicated TiDB-compatible test database. `main` is protected, and GitHub deletes merged PR branches automatically.

The **Mirror to GitLab** workflow mirrors branches and tags to [the GitLab repository](https://gitlab.com/mebmrauf/bookworm-buddies). It requires a `GITLAB_TOKEN` repository secret with `write_repository` access. Matching refs are force-updated, and refs deleted on GitHub are pruned on GitLab; use the GitLab project only as a mirror.

## License

[MIT](LICENSE)
