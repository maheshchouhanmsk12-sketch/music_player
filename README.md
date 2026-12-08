# Simple Music Player App (PHP 8.2 + Aiven Cloud MySQL + Render)

A web-based Music Player application built with PHP 8.2, MySQLi, jQuery, Bootstrap 5, and Font Awesome. Configured for **Render (Docker)** deployment behind a reverse proxy and **Aiven Cloud MySQL** with enforced SSL encryption.

---

## Live URLs & Endpoints

> **Note:** Update the base URL below with your actual Render service URL after deploying on Render.

- **Live App URL:** `https://music-player.onrender.com/index.php` *(replace with your Render URL)*
- **1-Click Aiven DB Setup:** `https://music-player.onrender.com/db_setup.php`
- **Health Check API:** `https://music-player.onrender.com/health.php`

---

## Admin ID & Password (Credentials)

From project documentation (`music_player/music_player/readme.txt`):

| Field | Value |
| --- | --- |
| **Username / Admin ID** | `admin` |
| **Password** | `admin123` |

> **Note:** This Music Player app opens directly on `index.php` (Add / Edit / Play / Delete tracks) without a separate login gate, and `database/mp_db.sql` contains the `music_list` table.

---

## Aiven Cloud MySQL Environment Variables

Set these environment variables in your **Render Dashboard -> Environment** (or via `render.yaml` Blueprint):

| Variable | Example / Default | Description |
| --- | --- | --- |
| `DB_SERVER` | `mysql-xxxx.aivencloud.com` | Aiven MySQL Service Host |
| `DB_PORT` | `26284` | Aiven 5-digit custom MySQL port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL username |
| `DB_PASSWORD` | `your-aiven-password` | Aiven MySQL password |
| `DB_NAME` | `defaultdb` | Target Aiven database name (`defaultdb` or `mp_db`) |
| `DB_SSL` | `true` | Enforces SSL (`mysqli_init()` + `MYSQLI_CLIENT_SSL`) |
| `BASE_URL` | `https://your-app.onrender.com` | Public HTTPS URL of your Render app |

---

## Deployment & Setup Guide

### 1. Deploy on Render (Docker / Blueprint)
1. Push this repository to GitHub (`main` branch).
2. In Render Dashboard, click **New + -> Blueprint** (or **Web Service**) and connect `maheshchouhanmsk12-sketch/music_player`.
3. Render automatically detects `render.yaml` and `Dockerfile` (`php:8.2-apache`).
4. Enter your Aiven MySQL credentials in the prompted Environment Variables (`DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_SSL=true`, `BASE_URL`).

### 2. Import Database in 1 Click
1. Once deployed, open `https://<your-render-url>/db_setup.php`.
2. Confirm **MySQL Connection: Connected** and **SSL Enabled (`MYSQLI_CLIENT_SSL`)**.
3. Click **Import mp_db.sql Now (1-Click)** to create `music_list` and insert the sample tracks (`Dance`, `Summer`, `Head Candy`).
4. Click **Open Music Player** to launch `index.php`.

---

## Architecture & Applied Fixes

- **PHP 8.2 & Aiven SSL (`db_connect.php`)**: Constructor-initialized `DBConnection` class using `mysqli_init()`, `MYSQLI_CLIENT_SSL`, custom 5-digit port support, environment variable lookup, and `mysqli_result` null-checks so empty databases never cause fatal errors.
- **Render Reverse Proxy & Port 10000 (`Dockerfile`, `start.sh`, `.htaccess`)**:
  - Installs `mysqli`, `pdo_mysql`, `gd`, `zip`, `mod_rewrite`, `headers`, and `ca-certificates`.
  - Binds Apache dynamically to Render's `$PORT` (default `10000`).
  - Sets `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `ServerName localhost`, and `AllowOverride All` to prevent `:10000` port leaks in redirects.
  - Direct file routing (`index.php`) in PHP/JS redirects and `.htaccess` port-stripping rules.
- **Safe Backups**: All modified original files have a `.original` backup preserved alongside them (excluded from the Docker image via `.dockerignore`).
