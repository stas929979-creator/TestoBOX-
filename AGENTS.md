# AGENTS.md

## Cursor Cloud specific instructions

This is a PHP + MariaDB + vanilla JS/CSS game ("Счастливый фермер"). There is no
build step and no package manager — PHP files are served directly.

### Services

- **MariaDB** must be running before the app works. In this container there is no
  systemd, so start it manually (once per VM):
  `sudo install -d -o mysql -g mysql /run/mysqld && sudo mariadbd-safe --datadir=/var/lib/mysql &`
  (a tmux session is a good place for it). The data directory `/var/lib/mysql` is
  already initialised by the `mariadb-server` package.
- **App / dev server:** `php -S 127.0.0.1:8080 -t .` from the repo root, then open
  `http://127.0.0.1:8080/`.

### Database setup (non-obvious)

- App connects as MySQL user `farmer` / `farmer_pass` to DB `happy_farmer`
  (overridable via `DB_*` env vars, see `config.php`). Create that DB+user once:
  see the "Запуск" section in `README.md`.
- Apply / refresh schema with `php init_db.php`. `schema.sql` is idempotent
  (`CREATE TABLE IF NOT EXISTS`, `INSERT IGNORE` for the crop catalogue), so it is
  safe to re-run; it will NOT wipe existing players.

### Testing

- No automated test suite exists. Verify changes by driving the JSON API with
  `curl` (endpoints in `api/`, all accept/return JSON, auth via PHP session cookie)
  or by playing through the UI: register → pick a seed in the shop → click an empty
  plot → wait for the timer → click the ripe plot to harvest → sell from the barn.
- Grow times are short (8–60s, defined in `schema.sql`) specifically so the full
  loop can be tested quickly.
