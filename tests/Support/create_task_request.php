<?php

declare(strict_types=1);

use App\Kernel;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;

$arguments = $argv ?? [];

if (count($arguments) !== 7) {
    throw new InvalidArgumentException('Expected the schema, connection name, workspace, credentials and task title.');
}

[, $schema, $connectionName, $workspace, $username, $password, $title] = $arguments;

require __DIR__ . '/../bootstrap.php';

$kernel = new Kernel('test', true);
$kernel->boot();
$registry = $kernel->getContainer()->get('doctrine');
$connection = $registry->getConnection();

if (!$connection instanceof Connection) {
    throw new RuntimeException('The worker could not open the database connection.');
}

$connection->executeStatement('SET search_path TO ' . $connection->quoteSingleIdentifier($schema));
$connection->fetchOne("SELECT set_config('application_name', ?, false)", [$connectionName]);

$client = new KernelBrowser($kernel);
$client->disableReboot();
$client->jsonRequest('POST', '/api/auth/login', [
    'username' => $username,
    'password' => $password,
]);

if ($client->getResponse()->getStatusCode() !== Response::HTTP_NO_CONTENT) {
    throw new RuntimeException('The worker could not sign in as the test account.');
}

$client->jsonRequest('POST', '/api/workspaces/' . $workspace . '/tasks', [
    'title' => $title,
]);
$response = $client->getResponse();
$body = $response->getContent();

if ($response->getStatusCode() !== Response::HTTP_CREATED || $body === false) {
    throw new RuntimeException(sprintf('Task creation returned HTTP %d: %s', $response->getStatusCode(), $body));
}

fwrite(STDOUT, $body);
