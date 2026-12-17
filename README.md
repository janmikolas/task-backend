# Task Backend

[![Backend CI](https://github.com/janmikolas/task-backend/actions/workflows/ci.yml/badge.svg)](https://github.com/janmikolas/task-backend/actions/workflows/ci.yml)

The Symfony API for Task. It manages sign-in, workspace membership and permissions, task series, versioned tasks, and task history. It runs on PHP 8.5 and PostgreSQL 17.

## Quick start

For the complete Docker-based setup, run `make dev-backend` from the [integration repository](https://github.com/janmikolas/task).

For a standalone checkout, use PHP 8.5 with Composer, a reachable PostgreSQL 17 database, and the PHP extensions listed in [`composer.json`](composer.json). Create a local `.env.local` with `DATABASE_URL`, `APP_SECRET`, and `JWT_PASSPHRASE`. The [checked-in defaults](.env) expect a local PostgreSQL database named `task`.

```sh
composer install
php bin/console lexik:jwt:generate-keypair --skip-if-exists
php bin/console doctrine:migrations:migrate --no-interaction
php -S 127.0.0.1:8080 -t public
```

Check [API health](http://localhost:8080/api/health) or open the [live OpenAPI document](http://localhost:8080/openapi.json). The frontend can connect to this process through its Vite proxy. [Task Frontend](https://github.com/janmikolas/task-frontend)

## API and source layout

| Module                               | Responsibility                                                 |
| ------------------------------------ | -------------------------------------------------------------- |
| `src/Auth/`                          | Registration, login, logout, and the current account           |
| `src/Workspace/`                     | Personal workspaces, member roles, and access checks           |
| `src/Task/`                          | Task series, task fields, version checks, and revision history |
| `migrations/`                         | PostgreSQL schema changes                                      |

`Task` and `Workspace` keep their Doctrine XML mappings in each module's `Infrastructure/Doctrine/Mapping/` directory. [Doctrine configuration](config/packages/doctrine.yaml)

Registration creates a user, an owned workspace, and the default task series in one transaction. Login and registration set an HttpOnly JWT cookie. Owners manage members, editors can modify tasks, and viewers can read tasks.

Task detail and update responses carry a quoted version in `ETag`. Clients submit that version in `If-Match` when editing. A stale version returns `412 Precondition Failed`. Task history records revisions, including their author, timestamp, and changed fields. [OpenAPI reference](public/openapi.json) · [Database schema](https://github.com/janmikolas/task/blob/main/docs/database-schema.md)

Task lists, task history, and workspace members accept `limit` with either a zero-based `offset` or a one-based `page`. Responses contain a JSON array, with available `prev` and `next` URLs in the `Link` header. The default size is `TASK_PAGE_SIZE=20` and the maximum is `TASK_MAX_PAGE_SIZE=100`. Set these in `.env.local` for a standalone backend.

Registration allows 5 requests per IP every 15 minutes. Task creation and deletion allow 30 and 20 requests per account per minute. Override these defaults in `.env.local` with `AUTH_REGISTRATION_LIMIT`, `TASK_CREATION_LIMIT`, and `TASK_DELETION_LIMIT`.

## Tests and checks

```sh
composer check:static
composer phpunit
composer doctrine:validate
```

Static checks include PHP lint, ECS, PHP_CodeSniffer, PHPStan, and Deptrac. PHPUnit uses `DATABASE_URL` and creates temporary schemas, so the database role needs permission to create schemas. Run `composer phpunit -- tests/Auth` for authentication tests. Run `composer phpunit:coverage` with Xdebug for the HTML report in `tmp/phpunit-coverage/`.

## Export OpenAPI

After changing the API contract, regenerate the Nelmio export and commit it with the backend change.

```sh
php bin/console nelmio:apidoc:dump --format=json > public/openapi.json.tmp &&
  mv public/openapi.json.tmp public/openapi.json
```

Update the frontend snapshot and generated client for the same change. The integration repository supports this through `make oas-be` followed by `make oas-fe`. Backend CI compares `public/openapi.json` with a fresh export.
