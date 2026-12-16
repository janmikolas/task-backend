<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\MigratorConfiguration;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs API requests against the application migrations in an isolated PostgreSQL schema.
 */
abstract class ApiTestCase extends WebTestCase
{
    protected const string PASSWORD = 'api-test-password';

    /**
     * Keeps the same kernel and database connection across requests.
     */
    protected KernelBrowser $client;

    /**
     * Holds the transaction that owns the test schema and its contents.
     */
    private ?Connection $connection = null;

    /**
     * Creates a fresh schema and applies the application's Doctrine migrations.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->client = self::createClient();
        $this->client->disableReboot();

        $migrations = self::getContainer()->get('doctrine.migrations.dependency_factory');
        self::assertInstanceOf(DependencyFactory::class, $migrations);
        $connection = $migrations->getConnection();
        self::assertInstanceOf(PostgreSQLPlatform::class, $connection->getDatabasePlatform());

        $this->connection = $connection;
        $connection->beginTransaction();
        $schema = 'task_test_' . bin2hex(random_bytes(8));
        $identifier = $connection->quoteSingleIdentifier($schema);
        $connection->executeStatement('CREATE SCHEMA ' . $identifier);
        $connection->executeStatement('SET LOCAL search_path TO ' . $identifier);
        self::assertSame($schema, $connection->fetchOne('SELECT current_schema()'));

        $migrations->getMetadataStorage()->ensureInitialized();
        $latest = $migrations->getVersionAliasResolver()->resolveVersionAlias('latest');
        $plan = $migrations->getMigrationPlanCalculator()->getPlanUntilVersion($latest);
        $migrations->getMigrator()->migrate($plan, new MigratorConfiguration());
    }

    /**
     * Rolls back the schema and test data by closing the database connection.
     */
    protected function tearDown(): void
    {
        $this->connection?->close();

        parent::tearDown();
    }

    /**
     * Registers and signs in a test account.
     */
    protected function register(string $username): void
    {
        $this->client->getCookieJar()->clear();
        $this->client->jsonRequest('POST', '/api/auth/register', [
            'username' => $username,
            'password' => self::PASSWORD,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
    }

    /**
     * Signs in as an existing test account.
     */
    protected function signIn(string $username): void
    {
        $this->client->getCookieJar()->clear();
        $this->client->jsonRequest('POST', '/api/auth/login', [
            'username' => $username,
            'password' => self::PASSWORD,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    /**
     * Returns the UUID of the signed-in account's personal workspace.
     */
    protected function ownerWorkspaceUuid(): string
    {
        $this->client->request('GET', '/api/workspaces');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        foreach ($this->responseJson() as $workspace) {
            self::assertIsArray($workspace);

            if (($workspace['role'] ?? null) === 'owner') {
                $uuid = $workspace['uuid'] ?? null;
                self::assertIsString($uuid);

                return $uuid;
            }
        }

        self::fail('The account has no personal workspace.');
    }

    /**
     * Decodes the most recent response as a JSON list or object.
     *
     * @return array<array-key, mixed>
     */
    protected function responseJson(): array
    {
        $body = $this->client->getResponse()->getContent();
        self::assertIsString($body);
        $response = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($response);

        return $response;
    }
}
