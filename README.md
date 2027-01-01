# baralaye.com

PHP website with MySQL content and Less styles compiled to CSS.

## Development and live environments

Both remote environments are hosted on the same DigitalOcean Droplet,
`baralaye-com-2026` (region `nyc3`), with separate website folders, application
settings, and MySQL databases. The sites moved to this server from the previous
droplet on December 12, 2026.

| Environment | Website | Deployment branch | Application folder | Document root | Database |
| --- | --- | --- | --- | --- | --- |
| Development | `https://dev.baralaye.com` | `dev` | `/var/www/dev.baralaye.com` | `/var/www/dev.baralaye.com/www` | `dev_baralaye_com` |
| Live | `https://baralaye.com` | `master` | `/var/www/baralaye.com` | `/var/www/baralaye.com/www` | `baralaye_com` |

### Server

Checked on December 12, 2026:

| Item | Server |
| --- | --- |
| Operating system | Ubuntu 24.04.5 LTS (64-bit) |
| Web server | Apache 2.4 |
| PHP | 8.3 |
| MySQL | 8.0 |
| Disk / memory | 50 GB SSD; 2 GB RAM plus 2 GB swap |
| Firewall | UFW, allowing only SSH (22), HTTP (80), and HTTPS (443) |
| Time zone | `America/New_York`, clock synchronized over the network |
| HTTPS | Let's Encrypt certificates managed by Certbot; see [HTTPS certificates](#https-certificates) |
| Monitoring | DigitalOcean monitoring enabled |
| phpMyAdmin | Intentionally not installed on the server |

Deployed files are owned by `deploy_user`, which is a member of the `www-data`
group.

The server now runs the same PHP 8.3 and MySQL 8.0 major versions as the local
MAMP setup, so local checks are a closer match than before. Still verify changes
on `https://dev.baralaye.com` before promoting them to live, because server
configuration, file permissions, and content differ from local. The local Node
build scripts run on the development computer; the remote PHP runtime does not
execute them.

### Deploying from two Macs

Deployments are made from two Macs. Each has its own checkout at
`/Applications/MAMP/htdocs/baralaye-com` and its own local MAMP setup
(`http://local.baralaye.com`, MySQL 8.0 on port `8889`); see
[Local environment](#local-environment).

| Mac | macOS user | Local databases |
| --- | --- | --- |
| MacBook Pro | `ebaralaye` | `baralaye_com_local` |
| Second Mac | `baralaye` | `baralaye_com_local`, `dev_baralaye_com_local` |

Git keeps the code in sync, but local databases, `settings.php`, images that
have not been committed, and SSH keys do not sync. To keep both checkouts aligned:

1. Run `git fetch` and `git pull` on the branch you are about to work on
   before making changes, and check `git status` for leftover uncommitted work.
2. Commit and push from one Mac at a time. Pull on the other Mac before it
   makes further changes.
3. Apply local database changes to both Macs separately, with a backup first.
   Neither Mac's local database updates the other's.
4. Work and push on `dev`. Merge into `master` only when promoting to live.

### Syncing between two Macs

Unreviewed work is committed on the `wip` branch, which is pushed to the public
GitHub repository so both Macs can share it. `wip` never deploys: the deploy
workflow runs only for pushes to `dev` and `master`. When work on `wip` is
approved, merge it into `dev` (which deploys to the development site). Promote
`dev` to live by merging `dev` into `master` with `--no-ff`.

The MacBook Pro holds the main copy of the local database.

Use `_tools/sync-macs.sh` from the checkout:

1. On the Mac you just worked on, run `_tools/sync-macs.sh push`. It refuses to
   run unless the current branch is `wip`. It commits any changes with a
   `WIP:` message, pushes `origin wip`, and saves the local database
   `baralaye_com_local` to
   `~/Downloads/baralaye-sync/baralaye_com_local-<timestamp>.sql.gz`. Before
   committing, it refuses `settings.php`, `*.sql`, `*.sql.gz`, and changes
   whose new lines contain a login secret or an IP address.
2. Copy that dump to the other Mac, into
   `~/Downloads/baralaye-sync/incoming/`. The assistant does this by copying
   the file through its own computer; you can also use AirDrop or a shared
   folder.
3. On the other Mac, run `_tools/sync-macs.sh pull`, or
   `_tools/sync-macs.sh pull /path/to/dump.sql.gz`. It pulls `wip`, backs up
   the local database to `~/Downloads/baralaye-sync/pre-pull-<timestamp>.sql.gz`,
   and replaces the local database with the newest dump in `incoming/` (or the
   dump you name).

Only the 3 most recent dumps and backups are kept in
`~/Downloads/baralaye-sync`.

Local MySQL portfolio changes must also be made in Airtable, so that Airtable
and the local databases match. Blank Airtable fields get filled from the local
database; overwriting an existing Airtable value is reviewed first.

Never commit `settings.php` or database dumps.

### Git and GitHub credentials

Set these up the same way on **both** Macs. The remote uses HTTPS
(`https://github.com/ebaralaye/baralaye-com.git`), and pushes authenticate as
GitHub user `ebaralaye` with a personal access token, not the account password.

```sh
git config --global user.name "Ebi Baralaye"
git config --global user.email "tech@baralaye.com"
git config --global credential.helper osxkeychain
git remote -v   # should show the https:// URL
```

1. Create a token on GitHub (**Settings → Developer settings → Personal access
   tokens**). Use either a classic token with the `repo` scope, or a
   fine-grained token for `ebaralaye/baralaye-com` with **Contents: Read and
   write** access. Give it an expiry date and note when it expires.
2. On the first `git push`, enter `ebaralaye` as the username and paste the
   token when Git asks for a password. The macOS Keychain stores it under
   `github.com`, so later pushes do not prompt.
3. To replace an expired or wrong token, remove the stored entry and push again:

   ```sh
   printf "protocol=https\nhost=github.com\n\n" | git credential-osxkeychain erase
   ```

   Alternatively, delete the `github.com` internet password in Keychain Access.
4. Alternatively, run `gh auth login` with the GitHub CLI and then
   `gh auth setup-git`. This stores the login in the Keychain as well.

Type tokens into Terminal or Keychain Access yourself. Never paste them into
committed files, chat, or this README. `settings.php` is Git-ignored and must
stay that way.

### Website deployment

GitHub Actions runs the **Deploy website to droplet** workflow on pushes to
`dev` and `master`. A push to `dev` updates development; a push to `master`
updates the live site. The workflow can also be started manually from GitHub
Actions using the intended branch.

The workflow downloads the committed files, transfers them over SSH, then
checks that environment's `https://` `/cv` page for a successful response
containing “Curriculum Vitae” (development included, now that dev serves HTTPS).

The workflow connects over SSH as `deploy_user`. It reads the server address
from the `DROPLET_HOST` repository secret and the trusted host keys from
`DROPLET_KNOWN_HOSTS`, so the workflow file contains no server address. The
deployment key comes from the `DROPLET_DEPLOY_KEY` secret. Check the
workflow result and the affected pages after each deployment; the CV check does
not cover every route, image, or database change.

These paths are excluded from file deployment:

- `settings.php`: preserve each environment's server-specific settings.
- `database/`: SQL exports are not deployed or imported.
- `node_modules/`: installed build dependencies are not deployed.
- `.github/` and `.DS_Store`: workflow configuration and Mac metadata are excluded.

Build Less locally before committing style changes. Deployment transfers the
committed CSS; it does not run `npm ci` or compile Less on the server.

The transfer uses `rsync` without `--delete`. Files that are removed or renamed
in Git stay on the server until someone removes them there by hand.

Release flow:

1. Commit on `dev` locally. Commit only intended files, never `settings.php`,
   database exports, or backup folders.
2. Push `dev` and watch the workflow in
   [GitHub Actions](https://github.com/ebaralaye/baralaye-com/actions).
3. Verify the affected pages and images on `https://dev.baralaye.com`.
4. Merge `dev` into `master` and push `master` to update the live site, then
   verify it the same way.
5. Pull on the other Mac.

### Database updates and promotion

Code deployment does **not** synchronize MySQL content. Local, development,
and live databases must be updated separately.

1. Compare the local database with development and identify the intended record
   changes. Account for timestamp timezone differences when comparing exports.
2. Back up the development database before applying updates. Keep backups outside
   the public website folders and outside Git.
3. Apply the selected changes to `dev_baralaye_com`, verify the records, and review
   the affected pages on the development website.
4. After approval, compare against live and create a fresh live backup. Apply only
   the approved changes to `baralaye_com`; preserve unrelated live records.
5. Verify the live pages and retain the backup for recovery. Promote reviewed code
   to `master` separately when the update also requires code or image changes.

There is no automated database deployment. The procedure that has been used:

- Before changing a remote database, back it up twice: on the server in a
  private backup directory outside the web folders, and as a copy on the Mac
  in `~/Downloads/baralaye-db-backups/`. Back up local databases to the same
  Mac folder before local changes.
- Export with `mysqldump --single-transaction`. The database user cannot
  `LOCK TABLES`.
- Apply changes as SQL inside a transaction, so a failed statement does not
  leave a partial update. The server runs MySQL 8.0 with strict SQL mode
  (`ONLY_FULL_GROUP_BY`, `STRICT_TRANS_TABLES`, and others) and the
  `utf8mb4_0900_*` default collation, so test SQL on dev before applying it to
  live.
- The development and live databases are `dev_baralaye_com` and `baralaye_com`.
  `settings.php` chooses the database by hostname, so state the intended
  database explicitly in command-line work.
- Never print database passwords in terminals, logs, or notes. Read them from
  the server's settings files instead of typing them on the command line.

Prefer focused record updates over replacing an entire database. Do not import a
local dump directly into live without checking for newer or environment-specific
content. Database backups made during administration are kept in a private server
backup directory; confirm the specific backup path before each update.

### QA and deployment checklists

These checklists add to the release flow and database procedure above.

**1. Pre-deploy (on `dev`)**

- [ ] `git status` is clean apart from the intended changes.
- [ ] `php -l` passes on every changed PHP file.
- [ ] Files that use CRLF line endings keep them (check with `cat -e`).
- [ ] Nothing private is staged: no `settings.php`, database dumps, backup
      folders, or `*.bak` files.

**2. Back up first, in every environment**

- [ ] Database: `mysqldump --single-transaction --skip-lock-tables` into a
      dated private folder on the server, such as
      `<private-backup-dir>/<env>-<timestamp>/`, plus a copy in
      `~/Downloads/baralaye-db-backups/` on the Mac.
- [ ] Code: create a Git tag before each merge or push, for example
      `backup/dev-pre-push-<timestamp>` or `backup/master-pre-push-<timestamp>`.

**3. Database change log**

- [ ] Write each change set as a dated `apply_<env>.sql` and keep it with the
      backup.
- [ ] Guard every `UPDATE` with its old values (`WHERE id=... AND col='old'`),
      so it changes nothing if the row is not as expected.
- [ ] Do a dry run first that ends in `ROLLBACK` and reports `ROW_COUNT()` per
      statement. Apply for real only when every count matches what you expect
      (usually 1 per statement).
- [ ] Afterwards, compare `CHECKSUM TABLE` (or per-row hashes) for the touched
      tables across environments.

**4. Promotion order**

Local → `dev` (code and database) → QA on `https://dev.baralaye.com` →
Ebi's sign-off → merge to `master` and update the live database. Never skip
`dev`. Reuse `apply_dev.sql` for live only after a live dry run shows the
same old values.

**5. QA checklist**

- [ ] Key pages return 200 with no PHP errors: home, `/work`, `/design` and its
      submenus, `/sculpture`, `/ceramics`, `/ceramics/vessels`, `/cv`,
      `/social`, `/contact`, `/news`.
- [ ] Several detail pages load (for example `/art/220`) and show the right medium
      and sale status.
- [ ] Retired pages return 404: `/progress`, `/paintings`.
- [ ] `/sitemap.xml` loads, uses `https`, and lists no retired pages.
- [ ] `http://` and `www` requests reach `https://baralaye.com` in one 301
      hop, and trailing slashes 301 to the version without one.
- [ ] Typekit loads over `https`, Flickr images on `/social` load, and the
      Mailchimp form posts to `https`.
- [ ] The GA4 tag appears on live only.
- [ ] Menus and submenus work at phone width.
- [ ] A weekly QA run checks the live site every Friday; fix its findings
      on `dev` first.

**6. Rollback**

- Database: restore the pre-change dump for that environment (`mysql <db> <
  dump.sql`), after taking a fresh backup of the current state.
- Code: reset `master` (or `dev`) to the backup tag and push, or revert the
  merge commit and push. Either way, the Action redeploys. Files that the
  release added stay on the server, because deployment does not delete files.
- Apache redirects: restore the saved copy of the virtual-host or
  `.htaccess` configuration, run a config test, then reload Apache.

**7. Known quirks**

- The server clock uses `America/New_York` and is synchronized, so its file
  and dump times match Eastern time on the Mac.
- The database user cannot `LOCK TABLES`; always use
  `--single-transaction --skip-lock-tables`.
- `portfolio.tags` and `portfolio_catalogs.tags` must be comma-separated with
  no spaces (`design,lighting`). The code does not trim them.
- `news.updated_date` differs between environments because of time zones.
  Ignore it when comparing, and keep it unchanged in updates
  (`updated_date=updated_date`).
- Analytics is turned off on dev and local by `settings.php`, so the GA4 tag
  only shows on live.

**8. Deploy log**

| Date | Commit | Environment | Database SQL |
| --- | --- | --- | --- |
| 2026-11-27 | `8a32644` | dev | `apply_dev.sql` (42 statements) |
| 2026-11-27 | `22eac85` (merge) | live | `apply_prod.sql` (42 statements) |

### Access and private configuration

Server administration uses SSH key authentication. Obtain the server address,
SSH account details, private-key location, and database credentials through a
private channel. These access values are intentionally omitted from this
section. Store private keys outside the repository and protect them with a
passphrase.

Each remote environment has an existing, Git-ignored `settings.php`. It selects
its database using the site's hostname; command-line maintenance must set the
intended hostname explicitly rather than assuming the default connection points
to development. Never print or commit the database credentials.

GitHub Actions uses repository secrets for its deployment key and trusted SSH
host information. Manage these through GitHub's Actions secrets settings;
do not place their values in this README or committed scripts. Verify server
host keys when establishing SSH access.

### Server SSH keys on each Mac

The server's SSH daemon accepts modern key types, including `ed25519`, as well
as ECDSA and RSA keys. Use a separate key for each Mac:

```sh
ssh-keygen -t ed25519 -f ~/.ssh/<key-name>
ssh-add --apple-use-keychain ~/.ssh/<key-name>
```

Send the `.pub` file privately to someone who already has access. They add it
to the server account's `authorized_keys`. Then confirm the login from the new
Mac. Store the passphrase in the Keychain, and never commit or share the
private key.

On the MacBook Pro, the SSH configuration defines the alias `baralaye-new` for
this server, so `ssh baralaye-new` connects with the right account and key.
Keep the server address, account names, and key locations in the private SSH
configuration, not in this README. Code deployment through GitHub Actions works
from either Mac without server SSH access.

### HTTPS certificates

The server runs Apache 2.4. Both `baralaye.com` (with `www`) and
`dev.baralaye.com` have their own `:443` virtual hosts, served by SNI. HTTP
requests are redirected to `https`.

Certificates come from Let's Encrypt and are managed by Certbot, which stores
them under `/etc/letsencrypt/live/<certificate-name>/`. One certificate covers
`baralaye.com` and `www.baralaye.com`; a second covers `dev.baralaye.com`. The
`certbot.timer` systemd timer checks for renewal twice a day, and after a
successful renewal the deploy hook
`/etc/letsencrypt/renewal-hooks/deploy/reload-apache.sh` reloads Apache, so no
manual renewal is needed. Check status and expiry with `certbot certificates`,
and test renewal with `certbot renew --dry-run`.

- Back up `/etc/apache2` before editing it, and run `apache2ctl configtest`
  before any reload.
- After changing certificates or virtual hosts, confirm that `https://baralaye.com`,
  `https://www.baralaye.com`, and `https://dev.baralaye.com` each serve the
  right site with a valid certificate.

## Local environment

The current Mac setup uses MAMP's installed server components directly. The
`start-local.command` and `stop-local.command` files control this custom setup;
they do not use MAMP PRO's Start/Stop buttons.

When you run `start-local.command`, it asks for two passwords. The first is the
local MySQL password. The second is your Mac login password, which Apache needs
to use port 80.

| Setting | Value |
| --- | --- |
| Website | `http://local.baralaye.com` |
| Document root | `<repo>/www` |
| PHP | MAMP PHP 8.3.30 with PDO MySQL |
| MySQL | MAMP MySQL 8.0, port `8889`, bound to `127.0.0.1` |
| Database | `baralaye_com_local` |
| MySQL socket | `/Applications/MAMP/tmp/mysql/mysql.sock` |
| Database files | `/Applications/MAMP/db/baralaye-local` |
| Apache configuration | `/Applications/MAMP/conf/baralaye-local/httpd.conf` |
| Apache PID | `/Applications/MAMP/conf/baralaye-local/httpd.pid` |
| Preview configuration | `/Applications/MAMP/conf/baralaye-local/httpd-preview.conf` (port `8888`) |
| Node | Node 24 LTS; exact version in `.nvmrc` |

The current checkout is at
`/Applications/MAMP/htdocs/baralaye-com`; its document root is
`/Applications/MAMP/htdocs/baralaye-com/www`.
Another Mac may use a different checkout path and username. The database,
`settings.php`, hosts entry, and Apache configuration are separate from Git.
Cloning this repository alone does not recreate them.

### Editor

The preferred editor for this project is Vim, with the
[NERDTree](https://www.vim.org/scripts/script.php?script_id=1658) plugin as the
file explorer. Vim color schemes are set up following the
[Vim color schemes guide](https://www.akamai.com/cloud/guides/vim-color-schemes);
the current scheme is [gruvbox](https://github.com/morhetz/gruvbox), installed
in `~/.vim/colors/gruvbox.vim` and enabled in `~/.vimrc` with
`set background=dark` and `colorscheme gruvbox`.

## Recreate the environment on another Mac

### 1. Install prerequisites and clone

Install MAMP with PHP 8.3 and MySQL 8.0, Node 24 LTS, Git, and Python 3
(the configuration-generation command below uses Python).
MAMP PRO is not required for this custom setup. These instructions expect
MAMP to be installed at `/Applications/MAMP`, including
`/Applications/MAMP/Library/bin/mysql80/bin/`.
If a newer MAMP release changes these paths, update the commands and launchers.

```sh
git clone --branch dev https://github.com/ebaralaye/baralaye-com.git
cd baralaye-com
npm ci
npm run build
```

Run the remaining setup commands from the repository root. Keep any existing
MAMP servers stopped during setup; the custom servers share their socket and
ports. Confirm Node is current with `node -v` and `npm -v`. If an older Node is
selected, correct your shell's PATH before installing or building dependencies.

### 2. Copy the content database

On the source Mac, export `baralaye_com_local` through phpMyAdmin's SQL Export
feature while MySQL is running. Transfer that export privately to the new Mac.
The database contains portfolio, exhibition, CV, news, and page content.
Use a fresh export if you want your latest edits, rather than an older backup.
Keep exports outside the repository (or in the ignored `database/` folder).

### 3. Create a separate local MySQL instance

These initialization commands are for a **new, empty** data directory. If
`/Applications/MAMP/db/baralaye-local` already contains an instance, preserve it
and skip initialization. Do not initialize over an existing database.

```sh
mkdir -p /Applications/MAMP/conf/baralaye-local /Applications/MAMP/db/baralaye-local
mkdir -p /Applications/MAMP/tmp/mysql

/Applications/MAMP/Library/bin/mysql80/bin/mysqld --no-defaults \
  --initialize-insecure \
  --basedir=/Applications/MAMP/Library/bin/mysql80 \
  --datadir=/Applications/MAMP/db/baralaye-local

/Applications/MAMP/Library/bin/mysql80/bin/mysqld --no-defaults \
  --basedir=/Applications/MAMP/Library/bin/mysql80 \
  --datadir=/Applications/MAMP/db/baralaye-local \
  --socket=/Applications/MAMP/tmp/mysql/mysql.sock \
  --port=8889 --bind-address=127.0.0.1 --mysqlx=OFF \
  --pid-file=/Applications/MAMP/conf/baralaye-local/mysql.pid \
  >>/Applications/MAMP/conf/baralaye-local/mysql.log 2>&1 &
```

Wait for the socket to appear. Initialization creates a root account without a
password; set its local password immediately. Open the MySQL prompt:

```sh
/Applications/MAMP/Library/bin/mysql80/bin/mysql --no-defaults \
  --socket=/Applications/MAMP/tmp/mysql/mysql.sock -u root
```

Enter the following SQL, replacing the password placeholder with your chosen
local password. This password is distinct from your Mac administrator password.

```sql
ALTER USER 'root'@'localhost' IDENTIFIED BY 'YOUR_LOCAL_PASSWORD';
CREATE DATABASE baralaye_com_local CHARACTER SET utf8mb4;
EXIT;
```

Import the export, substituting its actual path. `-p` asks for the password in
Terminal rather than including it in command arguments:

```sh
/Applications/MAMP/Library/bin/mysql80/bin/mysql --no-defaults \
  --socket=/Applications/MAMP/tmp/mysql/mysql.sock -u root -p \
  baralaye_com_local < "/absolute/path/to/local-database-export.sql"
```

### 4. Create local application settings

Create `settings.php` in the repository root. This file is ignored by Git.
Replace the password placeholder with the password chosen above:

```php
<?php
chdir(__DIR__);
set_include_path(__DIR__ . PATH_SEPARATOR . get_include_path());
function conf() {
    return array(
        'analytics' => false,
        'database' => array(
            'dsn' => 'mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname=baralaye_com_local;charset=utf8mb4',
            'user' => 'root',
            'password' => 'YOUR_LOCAL_PASSWORD',
        ),
    );
}
```

The launchers prompt for the MySQL password, but PHP also needs the connection
password in this ignored settings file. Do not commit that file or use live
server credentials for the local instance.

### 5. Configure Apache for this checkout

MAMP's base Apache configuration and `/Applications/MAMP/fcgi-bin/php.fcgi`
provide the PHP handler. Check that the latter points to the installed PHP 8.3
runtime. The following generates separate custom configurations without editing
MAMP's original configuration. It uses the current Mac username and checkout
path, enables URL rewriting, and restricts requests to the local computer.

```sh
python3 - <<'PY'
from pathlib import Path
import getpass

repo = Path.cwd()
assert (repo / 'www/index.php').is_file(), 'Run from the repository root'
base = Path('/Applications/MAMP/conf/baralaye-local')
base.mkdir(parents=True, exist_ok=True)
conf = Path('/Applications/MAMP/conf/apache/httpd.conf').read_text()
conf = conf.replace('Listen 8888', 'Listen 127.0.0.1:80')
conf = conf.replace('User mamp', 'User ' + getpass.getuser())
conf = conf.replace('Group #-1', 'Group staff')
conf = conf.replace('#LoadModule rewrite_module', 'LoadModule rewrite_module')
conf = conf.replace('PidFile logs/httpd.pid', 'PidFile "' + str(base / 'httpd.pid') + '"')
conf += '''
<VirtualHost 127.0.0.1:80>
ServerName local.baralaye.com
DocumentRoot "{root}"
<Directory "{root}">
Options FollowSymLinks
AllowOverride All
Require local
</Directory>
</VirtualHost>
'''.format(root=repo / 'www')
(base / 'httpd.conf').write_text(conf)
(base / 'httpd-preview.conf').write_text(conf.replace('127.0.0.1:80', '127.0.0.1:8888'))
PY

/Applications/MAMP/Library/bin/httpd -t \
  -f /Applications/MAMP/conf/baralaye-local/httpd.conf
```

Expect `Syntax OK`. If MAMP's base configuration differs from the expected
version, inspect the generated file: its `Listen`, `User`, PHP handler,
`PidFile`, rewrite module, and virtual host must match this setup.
Moving the checkout later requires regenerating these configurations.

### 6. Add the local domain

Edit `/etc/hosts` with administrator privileges:

```sh
sudo nano /etc/hosts
```

Add this line if it is not already present:

```text
127.0.0.1 local.baralaye.com
```

### 7. Start and verify

Double-click `start-local.command`, or run from the repository root:

```sh
./start-local.command
```

It starts MySQL if needed, prompts for the local MySQL password to verify the
connection, and asks for your Mac administrator password to start Apache on port
80. Open `http://local.baralaye.com`, then check `/design`, `/sculpture`, and
`/cv` to verify database-backed content and styles.

To stop Apache and this custom MySQL instance:

```sh
./stop-local.command
```

The stop launcher requests passwords as needed. Avoid starting the MAMP GUI
servers at the same time as these custom servers.

## Database administration and troubleshooting

With the standard-port setup running, open
`http://local.baralaye.com/phpMyAdmin/` and select `baralaye_com_local`.
Use the local MySQL username and password if prompted.

For a temporary preview without administrator access to port 80:

```sh
/Applications/MAMP/Library/bin/httpd -k start \
  -f /Applications/MAMP/conf/baralaye-local/httpd-preview.conf
```

MySQL must already be running. Open `http://local.baralaye.com:8888/`;
phpMyAdmin is at `http://local.baralaye.com:8888/phpMyAdmin/`.
Stop the current Apache instance before switching between configurations.

Useful logs:

- Apache: `/Applications/MAMP/logs/apache_error.log`
- PHP: `/Applications/MAMP/logs/php_error.log`
- Custom MySQL: `/Applications/MAMP/conf/baralaye-local/mysql.log`

If the homepage reports a database connection error, check MySQL is running,
the socket exists, `settings.php` has the correct password, and the SQL export
was imported into `baralaye_com_local`. If pages show 404 responses, verify the
`www` document root, rewrite module, and `AllowOverride All` configuration.

## Responsive styling

The site uses Bootstrap as the foundation for responsive styling.
`www/libs/less/index.less` imports Bootstrap's Less sources from
`www/libs/vendor/bootstrap/less/bootstrap.less`, followed by the site's custom
Less files. Custom styles use Bootstrap grid mixins such as
`.make-sm-column()` and `.make-sm-column-offset()` for responsive layouts.

Edit the site's styles in `www/libs/less/`; the bundled Bootstrap sources are in
`www/libs/vendor/bootstrap/less/`. Both compile into `www/libs/css/index.css`
through the build commands below.

Swiper 14.6.0 is in `libs/vendor/swiper` for news albums and overlays.

## Build styles locally

```sh
npm ci
npm run build
```

For automatic compilation while editing:

```sh
npm run watch
```

The watcher builds once at startup and rebuilds when Less files anywhere under
`www/libs/` or imported vendor CSS change. Press Control-C to stop it.
Compilation errors are shown in Terminal; save a corrected source file to retry.
A failed compile leaves the last working CSS intact.

Edit `www/libs/less/` and commit both the Less sources and generated
`www/libs/css/index.css` and `index.css.map`. The website serves the compiled CSS;
PHP/MySQL and the deployment server do not need Node installed.

The compiler uses `--math=always` to preserve the arithmetic behavior of the
existing Bootstrap and Less sources. Keep this setting until those expressions
are migrated and their output verified. The compiler reports a deprecation
warning for this compatibility setting; builds still succeed with the pinned
Less 4 version. `package-lock.json` records the dependency versions; use `npm ci`
on other computers for repeatable installs.

Installed `node_modules/` are ignored by Git. Gulp is no longer used.

## Search visibility and SEO

Production uses `https://baralaye.com` as its preferred origin. Apache redirects
production HTTP and `www` requests to that origin. Local and development hosts
are not redirected; they send `noindex,follow` through PHP and, when Apache's
headers module is enabled, for static files too. These directives prevent search
indexing; they do not provide authentication or privacy controls.

Public pages have canonical links. Work URLs use their stored category path and
name (or ID when no name exists); alternate ID routes point to the same canonical
URL. Tracking query parameters are omitted. Missing pages and missing database
records return HTTP 404 and `noindex`.

`/sitemap.xml` is generated from the current content database, using production
URLs, published work and news records, populated catalogs, and content pages.
Its image entries include existing large artwork files. It deliberately omits
invented update dates. The sitemap also receives `noindex` outside production.
`robots.txt` allows artwork crawling and advertises the production sitemap.

Catalog thumbnails use HTML images with descriptive alt text, matching the
previous cover-cropped layout. The first four thumbnails load eagerly; subsequent
thumbnails load lazily. Detail images use artwork titles and materials where
available. Update database titles, descriptions, image information, and categories
accurately; metadata and sitemap entries use that content automatically.

After deployment, verify the production property in Google Search Console,
submit `https://baralaye.com/sitemap.xml`, and use URL Inspection on representative
work and category pages. Monitor indexing, search queries, image-search traffic,
and clicks before judging results. Search Console account setup is separate from
this repository and is not performed by deployment.

Useful editorial follow-ups: original project descriptions, concise category
introductions, current exhibition/news entries, and links between works and their
exhibition pages. Keep collaborator and institution links accurate. Do not invent
project histories, reviews, or keyword-heavy text merely for search engines.

## Routing

Public page requests are rewritten by `www/.htaccess` to `www/index.php`.
That script reads the request path (without the query string), calls
`route()` in `core.php` to choose an action, then runs the matching
function in `actions.php` (`action_home`, `action_catalog`, `action_cv`,
and so on).

### Catalog routes

`route()` treats a request as a catalog page when the first path segment
is in this hardcoded list:

`exhibitions`, `portfolio`, `work`, `textiles`, `art`, `archive`,
`available`, `design`, `ceramics`, `pottery`, `sculpture`, `vessels`,
`drawings`

Those requests go to `action_catalog()` in `actions.php`. That function
has two views:

- **Detail view.** The last path segment is looked up as a work `name`,
  or as an `id` if no name matches, in the `portfolio` table (or
  `exhibitions` when the path starts with `/exhibitions`). The preceding
  segments must all be present in the work's tags. Four base tags are
  always added during this check: `art`, `portfolio`, `work`, and
  `exhibitions`. So a work can be opened at its canonical path, at
  `/art/{id}` or `/art/{name}`, and at other catalog prefixes whose
  segments appear in its tags. Canonical links use the work's stored
  `url` plus `name` (or `id` when `name` is empty).

- **List view.** If no work matches, the full path is looked up exactly
  in `portfolio_catalogs.url`. A matching catalog row is required. The
  row's `tags` value is a comma-separated list (for example
  `sculpture,ceramics` for `/sculpture/ceramics`). Works are included
  when every catalog tag is present in the work's tags. The same four
  base tags are added to each work, plus a conditional tag of `archive`,
  `available`, or `exhibitions` on those special lists. Both sides are
  split with `explode(',', ...)`, and the values are not trimmed. A
  leading or trailing space in a stored tag will prevent a match, so do
  not put spaces after commas.

If the path is not in `portfolio_catalogs`, or the query returns no
works, the page is a 404. An empty category therefore does not render
an empty list.

### Which works appear on a list

The default list query (including `/work`, `/art`, `/design`, and other
ordinary catalogs) is:

```sql
SELECT * FROM portfolio
WHERE status IS NOT NULL AND archive IS NULL
ORDER BY date DESC
```

`/work` and `/art` then include every row from that query, because `work`
and `art` are added as base tags. Other catalogs further filter by the
catalog row's tags, so `/design` shows published, non-archived works
tagged `design`. Design subcategories are `/design/seating` (tags
`design,seating`), `/design/lighting` (tags `design,lighting`), and
`/design/table` (tags `design,table`). The tables list URL stays
singular to match the works' stored `url`; the catalog title and nav
label are plural (`Design / Tables`, "Tables"). Older pottery pieces
that also carry the `design` tag remain on `/design` and are
additionally tagged `decor`.

Special lists replace the default query:

- `/available`: `status = 1`, ordered by `date DESC`. The `available`
  tag is added during matching.
- `/archive`: `status IS NOT NULL AND archive IS NOT NULL`, ordered by
  `date DESC`. The `archive` tag is added during matching.
- `/exhibitions`: rows from the `exhibitions` table with `status = 1`,
  ordered by `period_from DESC`.

`status` and `archive` are existing integer columns. A work is omitted
from ordinary catalogs when `status` is null. It is treated as archived
when `archive` is not null. `/available` shows only `status = 1`.

### Navigation

The main menu is hardcoded in `templates/menus/main.php`. Adding a
`portfolio_catalogs` row does not add a nav link. Edit the menu template
if the new page should appear in the Work dropdown or as a submenu.
Design has a submenu for Seating (`/design/seating`), Lighting
(`/design/lighting`), and Tables (`/design/table`), following the same
pattern as Sculpture. News (`/news`) is listed under About. Social links in the
templates use `https`.

### How to add a new category page

Use the existing routing structure. This is a data change, not a code
change, as long as the first path segment is already in the `route()`
list above.

1. Tag the works in the `portfolio.tags` column, comma-separated, with
   no spaces around the commas (for example `design,lighting`). Set each
   work's `url` to the canonical category path used in links (for
   example `/design/lighting`).
2. Confirm the first path segment is already in the `route()` list. If
   it is not, the routing code would need to be expanded; do not do that
   without reviewing the change.
3. Insert a `portfolio_catalogs` row. `url` is the primary key and must
   match the list path exactly. `tags` should be the category tags the
   listed works must have. `type` is `portfolio` for work lists.
   `description` and `image` are optional and may be null.

```sql
INSERT INTO portfolio_catalogs (title, description, image, url, tags, type)
VALUES (
  'Design / Lighting',
  NULL,
  NULL,
  '/design/lighting',
  'design,lighting',
  'portfolio'
);
```

4. Optionally add a link in `templates/menus/main.php`, following the
   submenu pattern already used for Sculpture and Design.
5. Check the local page. If no published, non-archived works match the
   tags, the URL returns 404 until such works exist.
6. Apply the same SQL on each database that should have the page
   (local, development, and live), with a backup first. Category pages
   are not created by deploying code alone.

Do not add new columns for this. Nested paths such as `/design/seating`
work because their first segment, `design`, is already in the list.

## Post images (news and blog)

This workflow prepares images for news and blog posts on baralaye.com. It is
separate from the catalog image workflow for portfolio and exhibition images,
which is documented in the Portfolio and Exhibitions READMEs in iCloud Drive
(`Pictures/Studio/Portfolio/_readme/README.md`
and `Pictures/Studio/Exhibitions/_readme/README.md`).

Ebi is the editor: he chooses the images and puts them in the album's
`source/` folder. Media Bot may help narrow the selection down if Ebi asks,
but its main job is to write captions and resize the images for web publication.

### Full albums: the selection, export, naming, sizing, and captions workflows

These workflows are for full albums, such as a trip, where Ebi starts with a
large set of photos and Media Bot helps choose and prepare a smaller set. They run in
this order:

1. **Source album.** Ebi saves the full set of images he wants to draw from in
   his iCloud Pictures folder tree, for example
   `~/Library/Mobile Documents/com~apple~CloudDocs/Pictures/Life/Travel/Nigeria_Lagos_2025/`.
   This is where selection starts. Never change, rename, or delete anything in it.
2. **Selection workflow.** Media Bot chooses a fixed number of images, usually 50,
   that cover each day of the trip with the most breadth. It puts people
   ahead of works of art and also includes notable places and notable works.
   It sends Ebi a preview of the picks with draft captions, sorted by the date and time
   taken, and nothing is exported until Ebi approves.
3. **Export workflow.** Media Bot copies the approved picks, byte for byte, into the
   `full/` subfolder of the matching album in this repo, for example
   `www/images/post/travel/nigeria_lagos_2025/full/`. The album folder name
   is the same as the iCloud source folder's, except that the source folder
   uses capitals (`Nigeria_Lagos_2025`) and the exported folder is all lowercase
   (`nigeria_lagos_2025`). The dev and live servers are case-sensitive, so
   paths in posts and album data must use the lowercase name.
4. **Naming workflow.** During the export, the copies in `full/` get the names
   `<slug>_<year>_<n>.jpg`, numbered from 1 in the order they were taken (see
   [Folder layout and naming](#folder-layout-and-naming)).
5. **Sizing workflow.** Media Bot makes `large/`, `medium/`, and `small/` as siblings of
   `full/`, resized from the `full/` images (see [Sizes](#sizes)).
6. **Captions workflow.** Media Bot writes `<slug>_<year>_captions.json` as a sibling
   of `full/` (see [Captions](#captions)).

Ebi may edit or replace the images in `full/` (for example, exported from
Adobe Bridge or Lightroom). When he does, Media Bot reruns the sizing and captions workflows
from `full/` without modifying `full/`. In this flow, `full/` is used where
`source/` is used in the sections below.

```text
www/images/post/travel/nigeria_lagos_2025/
  full/
  large/
  medium/
  small/
  lagos_2025_captions.json
```

### Folder layout and naming

Each post album goes in `www/images/post/<category>/<album>/`. Travel posts
go under `travel/`, for example
`www/images/post/travel/nigeria_benin-city_2026/`. Other posts go in an
appropriate category subfolder.

```text
www/images/post/travel/nigeria_benin-city_2026/
  source/
  large/
  medium/
  small/
  benin-city_2026_captions.json
```

- Never rename, re-encode, or otherwise alter the images in `source/`. They
  keep their original filenames. The new names apply only to the resized copies
  in the size folders.
- Name the resized files `<slug>_<year>_<n>.jpg`, for example `benin-city_2026_1.jpg`,
  `benin-city_2026_2.jpg`. Number from 1 in capture order, with no zero padding.
- Use a lowercase `.jpg` extension. When a source is HEIC or PNG, write the
  resized copies as sRGB JPEG and leave the source as it is.
- Use the same filenames for the same image in every size folder.

### Sizes

`large/`, `medium/`, and `small/` are sibling folders of `source/`, made from copies
of its images. Resize
proportionally, preserving the aspect ratio, according to the image's **width**,
not its longest side. This differs from the catalog images, which are sized by
their longest side.

- `large/`: up to 1200 px wide. The expanded image shown when the image is clicked.
- `medium/`: up to 600 px wide. The image shown in the post; it can be scaled
  down further for news listings.
- `small/`: up to 300 px wide. Used for thumbnails, such as news listings.

Never upscale: if an image is already narrower than the target, keep its
original width. Auto-orient each image before measuring it, save in sRGB, and
strip EXIF, including GPS data, from the published sizes.

### Captions

Save the captions in a sibling JSON file, `<slug>_<year>_captions.json`, for
example `benin-city_2026_captions.json`. The file is an array with one entry
per image, in numeric order. Each entry associates the caption with both names
of the image:

- `file`: the new filename, shared by the size folders.
- `original_filename`: the image's filename in `source/`, which is never changed.
- `caption`: the caption text.
- `date`: the capture date and time in ISO 8601 format, with a UTC offset.
- `location`: where the image was taken.

```json
[
  {
    "file": "benin-city_2026_1.jpg",
    "original_filename": "IMG_8169.jpeg",
    "caption": "With [name] and [name] at Benin Airport (BNI), the airport serving Benin City, shortly after arrival.",
    "date": "2026-08-10T09:54:00+01:00",
    "location": "Benin Airport (BNI), Benin City"
  }
]
```

Captions note the location and its significance, in a plain, specific tone.
Base facts only on the photo's GPS data, visible signage, or identifiable
landmarks. Don't guess: use `[name]` for people who are not identified and
`[confirm location]` for uncertain locations, for Ebi to fill in.

### Banners

Every news post has one banner image, a wide strip shown with the post.

- Folder: `www/images/post/banners/`.
- Size: exactly 675 × 200 px, cropped (not stretched) from one of the post's own
  images. Crop from the `large/` or `full/` copy so the banner is never upscaled.
- Format: sRGB JPEG, EXIF and GPS stripped, like the other published sizes.
- Naming: `banner_<post-slug>.jpg`, for example
  `banner_a-year-in-review-2026.jpg`. If a post's slug changes, rename its banner
  to match.
- Choosing the banner: Media Bot chooses it as part of the editorial work on each post.
  Use an image from that post that reads well as a wide strip (a horizontal composition
  whose subject survives a tight crop, without faces or key details cut off) and that
  reflects what the post is about. Don't reuse an image that is already the banner for another
  post.
- Before a banner is made or changed, show Ebi 2–3 labeled crop options on a preview
  sheet, and he picks one.
- The source images are never altered; the banner is always a new file.

### The source folder

`source/` is a working folder. Its images are not published, and Ebi may
delete it after publishing to save space. The originals remain elsewhere,
for example in an Apple Photos album, and `original_filename` in the
captions JSON keeps the trail back to them. Keep the captions JSON when
`source/` is removed, and don't commit or publish `source/`.

### Steps

1. Ebi puts the chosen images in
   `www/images/post/<category>/<album>/source/`.
2. Collect the original filenames, capture dates, and location data, reading
   `source/` without changing it.
3. Sort by capture date and assign each image a new name,
   `<slug>_<year>_<n>.jpg`, from 1.
4. Create `large/`, `medium/`, and `small/` from copies of the `source/` images, saved
   under the new names. Leave every file in `source/` untouched.
5. Write `<slug>_<year>_captions.json` and send Ebi the images and draft
   captions for review.
   For a news post, also make its banner (see [Banners](#banners)).
6. Committing, pushing, and publishing to the development or live site need
   Ebi's go-ahead. Then follow [Website deployment](#website-deployment) and
   [QA and deployment checklists](#qa-and-deployment-checklists), publishing
   only the size folders and the captions JSON.
