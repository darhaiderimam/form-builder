# Form Builder

[![CI](https://github.com/darhaiderimam/form-builder/actions/workflows/ci.yml/badge.svg)](https://github.com/darhaiderimam/form-builder/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.3-777bb4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ed?logo=docker&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

A small PHP form builder with MySQL storage, admin login, public form pages, a JSON submit endpoint, a submissions inbox, CSV export, and spam protection.

## Features

- **Admin login** seeded from `.env` (`ADMIN_EMAIL` / `ADMIN_PASSWORD`)
- **Form builder** for text, email, textarea, number, select, radio and checkbox fields
- **Public pages** at `/f/{slug}` with CSRF + honeypot protection
- **JSON API** to read schema and accept submissions
- **Submissions inbox** in the admin UI
- **CSV export** for any form
- **Rate limiting** per IP per form
- **OpenAPI** spec at `/openapi.yaml`
- **PHPUnit** tests run on every push with **GitHub Actions**

## Quick start

```bash
git clone https://github.com/darhaiderimam/form-builder.git
cd form-builder
cp .env.example .env
docker compose up --build
```

Open **http://localhost:8080**, then sign in at `/admin/login` with the credentials from `.env`.

Default local credentials:

| Key | Value |
|---|---|
| Email | `admin@example.com` |
| Password | `ChangeMeNow!` |

## API

| Method | Endpoint | Description |
|---|---|---|
| GET | `/api/health` | App and database status |
| GET | `/api/forms/{slug}` | Published form metadata + fields |
| POST | `/api/forms/{slug}/submit` | Submit answers as JSON |
| GET | `/openapi.yaml` | OpenAPI 3 specification |

Example:

```bash
curl -X POST http://localhost:8080/api/forms/contact/submit \
  -H "Content-Type: application/json" \
  -d '{"full_name":"Sam","email":"sam@example.com","message":"Hello"}'
```

Create a form named **Contact** in the admin UI first (slug `contact`), or adjust the slug.

Responses include `X-RateLimit-Limit` and `X-RateLimit-Remaining`. When the limit is exceeded the API returns `429` with `Retry-After`.

## Architecture

```mermaid
flowchart LR
  A[Browser / API client] --> B[Nginx]
  B --> C[PHP-FPM]
  C --> D[(MySQL)]
```

Spam protection layers:

1. CSRF token on HTML forms
2. Hidden honeypot field (`website_url`)
3. File-backed rate limiter (default 30 requests / 60 seconds / IP / form)

## Run the tests

```bash
docker compose run --rm app vendor/bin/phpunit
```

Or locally with PHP 8.1+ and Composer:

```bash
composer install
composer test
```

## Project structure

```
├── public/           Front controller and CSS
├── src/
│   ├── Auth/         Session login and admin seed
│   ├── Database/     PDO connection
│   ├── Http/         Views and responses
│   ├── Models/       Forms and submissions
│   ├── Security/     CSRF, honeypot, rate limit
│   └── Services/     Validation and CSV export
├── templates/        Admin + public HTML
├── sql/              MySQL schema
├── tests/            PHPUnit tests
├── docker/           Nginx config and PHP Dockerfile
├── .github/workflows CI pipeline
└── openapi.yaml      API specification
```

## Roadmap

- [ ] Multi-admin users and roles
- [ ] File upload fields
- [ ] Email notifications on new submissions
- [ ] Form analytics dashboard

## License

MIT
