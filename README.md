# Articles App

Laravel app in `api/`. It runs locally on SQLite. The database, sessions, cache, and queue use that file. Mail goes to the log.

## Requirements

- PHP 8.3 or newer, with the extensions `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pcntl`, `pdo_sqlite`, `posix`, `tokenizer`, `xml`, and `zip`
- Composer 2
- Node.js 22.13 or newer, and npm. `php artisan dev` uses `@laravel/multiplex` on macOS and Linux, which requires this version
- GNU Make

`make setup` checks these runtimes and stops when something is missing. Install them before running setup.

On Fedora:

```bash
sudo dnf install git make php-cli php-mbstring php-xml php-curl php-zip php-bcmath php-sqlite3 php-process composer
```

Install Node.js 22.13 or newer with nvm or fnm.

On macOS, the Command Line Tools provide `git` and `make`:

```bash
xcode-select --install
brew install php composer node
```

Homebrew PHP includes the required extensions. If `brew install node` installs a version older than 22.13, install Node.js with nvm or fnm.

## Running

```bash
git clone https://github.com/FlorianSDV/Articles-App.git
cd Articles-App
make
```

`make` and `make dev` do the same thing. Setup runs first, then the command stays in the terminal. The UI is at http://localhost:5173. The API is at http://localhost:8000. The queue and the log tail (`pail`, when `pcntl` is loaded) run alongside the server.

`make setup` prepares the app without starting it:

- checks PHP, Composer, Node.js, npm, and the PHP extensions
- installs the PHP dependencies in `api/`
- installs the npm dependencies in `web/`
- copies `api/.env.example` to `api/.env` when that file does not exist yet
- generates `APP_KEY` when it is empty
- creates `api/database/database.sqlite` when it does not exist yet and runs the migrations

A second run keeps the existing `.env` and `APP_KEY`.

## Ports (Optional, useful if using multiple worktrees)

The API uses port 8000 and the UI uses port 5173 by default. Set `API_PORT` and `WEB_PORT` in `api/.env` to change them. Uncomment the example in `api/.env.example`, or add:

```
API_PORT=8001
WEB_PORT=5174
```

Run `make` again. The UI is then at http://localhost:5174 and the API at http://localhost:8001. The app rewrites the port in `APP_URL` and adds both ports to the Sanctum stateful domains, so those lines can stay as they are.

Each checkout has its own `api/.env`. `make setup` copies it from the example once, and the file is not committed. Give every worktree a free pair and both can run at the same time. The dev server stays on the ports you set.

A shell variable overrides `api/.env` for that run:

```bash
API_PORT=8001 WEB_PORT=5174 make
```

## Other commands

`make fresh` empties the database, runs the migrations again, and creates the test user `test@example.com` (with password `password`) with three articles to get you started. You can also register a new user of course.

`make test` runs the tests.

`make playwright` installs Chromium when needed and clicks through the site. It resets `api/database/e2e.sqlite`, then serves the API and the UI. It starts at ports 8000 and 5173. If either port is taken, it tries the next pair, and stops after ten attempts.
