# PETMATCH — Dual-Environment PHP Web App (SQLite & AWS RDS/Redis)

> Framework-free PHP application for managing temporary foster homes, caregivers, and pet assignments. Built to demonstrate clean environment parity between a zero-dependency local Docker setup (SQLite + file sessions) and cloud-ready AWS targets (MySQL on Amazon RDS + Redis shared sessions).

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Database](https://img.shields.io/badge/DB-SQLite%20%7C%20MySQL%20(RDS)-4B5563)
![Sessions](https://img.shields.io/badge/Sessions-File%20%7C%20Redis-DC382D)

![PETMATCH Dashboard](docs/dashboard-demo.png)

## Local vs. AWS Target Architecture

| Layer | Local Development (Default) | AWS-Ready Configuration (Opt-In) |
|---|---|---|
| Runtime | PHP built-in server or Docker Compose (`localhost:8000`) | Containerized Apache/PHP (stateless tasks) |
| Database | SQLite in named volume `petmatch_data` (`/var/lib/petmatch/database.sqlite`) | Amazon RDS for MySQL (`AWS_RDS_*` env vars) |
| Schema management | Auto-initialized via `database/bootstrap.php` | Manual one-time apply of `database/schema.mysql.sql` |
| Sessions | PHP default file handler | Shared Redis / ElastiCache via `SESSION_REDIS_*` (TLS + secret) |

*Note: AWS RDS and ElastiCache support are wired in configuration and container extensions; the repository does not provision live AWS infrastructure.*

## Key Features

- **Admin & Caregiver Records:** Admins register caregivers and home capacity (`m²`); caregiver entries do not grant panel access.
- **Pet Management (CRUD) & Assignment:** Create, edit, delete, and assign pets to caregivers with species, breed, and energy level (`1–10`) tracking.
- **Environment Switching:** `config.php` selects MySQL on RDS when `AWS_RDS_HOST` is set, otherwise falls back cleanly to local SQLite.
- **Schema Verification:** `database/check_schema.php` validates tables against whichever database backend is currently configured.
- **Zero Build Step:** Plain HTML, CSS, and vanilla JavaScript (`validaciones.js`, `confirmaciones.js`, `raza.js`).

## Efficiency & Practical Design Notes

- **Minimal footprint:** Zero frontend build pipeline and no heavyweight PHP framework keeps container images small and cold-start overhead low.
- **Stateless readiness:** Opt-in Redis sessions (`SESSION_REDIS_HOST`) and externalized SQLite volume paths avoid storing mutable state inside the container root or Apache document root.
- **Explicit schema discipline:** Separating `database/schema.mysql.sql` from runtime boot avoids concurrent migration races across multiple tasks.

## Quick Start (Docker Compose)

```bash
docker compose up --build
# Open http://localhost:8000
```

## Project Structure

- **index.php** — Public landing page
- **login.php, register.php, logout.php** — Session-based admin auth
- **dashboard.php, pets_dashboard.php** — Caregiver and pet management views
- **create_caregiver.php, create_pet.php, edit_pet.php, delete_pet.php** — CRUD endpoints
- **config.php** — Local SQLite vs. AWS RDS switcher
- **database/** — bootstrap.php, schema.mysql.sql, check_schema.php
- **includes/header.php, css/, js/, imgs/** — Shared UI and static assets