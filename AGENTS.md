# Task backend guidelines

This repository contains the PHP 8.5 Symfony API. It uses Doctrine ORM and PostgreSQL 17. See [README.md](README.md) for setup.

## Architecture and style

- Follow the existing `Auth`, `Workspace`, and `Task` modules in `src/`. Keep domain, application, infrastructure, and presentation concerns in their existing layers where present.
- Have HTTP controllers call application use cases. Keep HTTP parsing and response formatting in presentation and keep application use cases independent of HTTP, Symfony, and Doctrine.
- Define repository and persistence ports under `Domain/Repository`, `Domain/Persistence`, or `Application/Port`. Application uses the ports and infrastructure implements them. Deptrac enforces these boundaries.
- Use four-space indentation, `declare(strict_types=1)`, PSR-4 filenames, and the repository's ECS and PHP_CodeSniffer conventions.
- Keep `Task` and `Workspace` XML mappings in each module's `Infrastructure/Doctrine/Mapping/` directory and register the directories in `config/packages/doctrine.yaml`. Keep migrations in `migrations/`. Use explicit SQL migrations for workspace and task tables so their composite foreign keys, expression indexes, and partial indexes are preserved.

## Checks

- Run `composer check:static` for lint, ECS, PHP_CodeSniffer, PHPStan, and Deptrac.
- Put PHPUnit `*Test.php` files in `tests/` under their module. Run `composer phpunit` or narrow it with `composer phpunit -- tests/Auth`. API tests create temporary schemas on the PostgreSQL connection from `DATABASE_URL`.
- Run `composer doctrine:validate` after editing mappings. Update the [database schema documentation](https://github.com/janmikolas/task/blob/main/docs/database-schema.md) when schema details change.

## API changes

Keep the Nelmio metadata and `public/openapi.json` aligned. Regenerate the export after changing the API and commit it with the backend change. Update the OpenAPI snapshot and generated client in [Task Frontend](https://github.com/janmikolas/task-frontend). From the [integration checkout](https://github.com/janmikolas/task), run `make oas-be` followed by `make oas-fe`.

## Collaborate

Use the interactive dialog for necessary user questions when available. Use short, descriptive commit subjects. In pull requests, summarize the behavior change and checks run and link related issues.
