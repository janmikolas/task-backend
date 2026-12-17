<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Tests\Support\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies workspace membership and task permissions through the public HTTP API.
 */
final class WorkspacePermissionsApiTest extends ApiTestCase
{
    private const string OWNER = 'workspace-owner';

    private const string MEMBER = 'workspace-member';

    private const string INVITEE = 'workspace-invitee';

    /**
     * Keeps a workspace and its tasks private to its members.
     */
    public function testNonMemberCannotDiscoverOrAccessTasksInAnotherWorkspace(): void
    {
        $this->register(self::OWNER);
        $ownerWorkspace = $this->ownerWorkspaceUuid();
        $tasksPath = '/api/workspaces/' . $ownerWorkspace . '/tasks';
        $task = $this->createTask($tasksPath);
        $taskUuid = $task['uuid'] ?? null;
        self::assertIsString($taskUuid);

        $this->register(self::MEMBER);
        $otherWorkspace = $this->ownerWorkspaceUuid();
        $this->client->request('GET', '/api/workspaces');
        self::assertResponseIsSuccessful();
        self::assertSame([
            [
                'uuid' => $otherWorkspace,
                'ownerUsername' => self::MEMBER,
                'role' => 'owner',
            ],
        ], $this->responseJson());

        $this->client->request('GET', $tasksPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('GET', $tasksPath . '/' . $taskUuid);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('GET', '/api/workspaces/' . $otherWorkspace . '/tasks/' . $taskUuid);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Cross-workspace task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->request('GET', '/api/workspaces/' . $ownerWorkspace . '/task-series');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Allows viewers to read tasks and grants write access when the owner promotes them to editor.
     */
    public function testViewerCanReadTasksAndEditorCanWriteThem(): void
    {
        $this->register(self::MEMBER);
        $this->register(self::OWNER);
        $ownerWorkspace = $this->ownerWorkspaceUuid();
        $workspacePath = '/api/workspaces/' . $ownerWorkspace;
        $tasksPath = $workspacePath . '/tasks';
        $task = $this->createTask($tasksPath);
        $taskUuid = $task['uuid'] ?? null;
        self::assertIsString($taskUuid);
        $taskPath = $tasksPath . '/' . $taskUuid;
        $memberPath = $workspacePath . '/members/' . self::MEMBER;

        $this->signIn(self::MEMBER);
        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->signIn(self::OWNER);
        $this->client->request('PUT', $memberPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->signIn(self::MEMBER);
        $this->client->request('GET', $tasksPath);
        self::assertResponseIsSuccessful();
        self::assertSame([$task], $this->responseJson());
        $this->client->request('GET', $taskPath);
        self::assertResponseIsSuccessful();
        self::assertSame($task, $this->responseJson());
        $this->client->request('GET', $taskPath . '/history');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->responseJson());
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Viewer task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'title' => 'Viewer task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('DELETE', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->signIn(self::OWNER);
        $this->client->jsonRequest('PATCH', $memberPath, [
            'role' => 'editor',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->signIn(self::MEMBER);
        $this->client->request('GET', $workspacePath . '/task-series');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->client->jsonRequest('POST', $workspacePath . '/task-series', [
            'prefix' => 'EDITOR',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Editor task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertSame('Editor task', $this->responseJson()['title'] ?? null);
        $this->client->jsonRequest('PATCH', $taskPath, [
            'done' => true,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(array_replace($task, [
            'done' => true,
            'version' => 2,
        ]), $this->responseJson());
        $this->client->request('DELETE', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $this->client->request('GET', $taskPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /**
     * Rejects malformed role requests without enrolling the target account.
     */
    #[DataProvider('invalidRoleRequests')]
    public function testRejectsInvalidWorkspaceRoleRequests(string $contentType, string $body, int $status): void
    {
        $this->register(self::MEMBER);
        $this->register(self::OWNER);
        $membersPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/members';
        $this->client->request('PUT', $membersPath . '/' . self::MEMBER, server: [
            'CONTENT_TYPE' => $contentType,
        ], content: $body);

        self::assertResponseStatusCodeSame($status);
        $this->client->request('GET', $membersPath);
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertSame([[
            'username' => self::OWNER,
            'role' => 'owner',
        ]], $this->responseJson());
    }

    /**
     * Restricts membership management to the owner and revokes access for a signed-in editor.
     */
    public function testOnlyOwnerCanManageMembershipAndRevocationAppliesImmediately(): void
    {
        $this->register(self::MEMBER);
        $this->register(self::INVITEE);
        $this->register(self::OWNER);
        $ownerWorkspace = $this->ownerWorkspaceUuid();
        $workspacePath = '/api/workspaces/' . $ownerWorkspace;
        $membersPath = $workspacePath . '/members';
        $memberPath = $membersPath . '/' . self::MEMBER;
        $this->client->jsonRequest('PUT', $memberPath, [
            'role' => 'editor',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $this->client->request('PUT', $memberPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        $this->signIn(self::MEMBER);
        $memberCookie = $this->client->getCookieJar()->get('task_auth', '/api');
        self::assertInstanceOf(Cookie::class, $memberCookie);
        $this->client->request('GET', $membersPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('PUT', $membersPath . '/' . self::INVITEE);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->jsonRequest('PATCH', $memberPath, [
            'role' => 'viewer',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->client->request('DELETE', $memberPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $this->signIn(self::OWNER);
        $this->client->request('GET', $membersPath);
        self::assertResponseIsSuccessful();
        self::assertSame([
            [
                'username' => self::OWNER,
                'role' => 'owner',
            ],
            [
                'username' => self::MEMBER,
                'role' => 'editor',
            ],
        ], $this->responseJson());
        $this->client->request('DELETE', $memberPath);
        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $this->client->request('GET', $membersPath);
        self::assertResponseIsSuccessful();
        self::assertSame([[
            'username' => self::OWNER,
            'role' => 'owner',
        ]], $this->responseJson());

        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($memberCookie);
        $this->client->request('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
        self::assertSame(self::MEMBER, $this->responseJson()['username'] ?? null);
        $this->client->request('GET', $workspacePath . '/tasks');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /** Keeps membership unchanged when the owner targets an absent account or a protected membership. */
    public function testRejectsChangesToMissingOrProtectedMemberships(): void
    {
        $this->register(self::INVITEE);
        $this->register(self::OWNER);
        $membersPath = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/members';

        $this->client->request('PUT', $membersPath . '/missing-account');
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        foreach (['missing-account', self::INVITEE, self::OWNER] as $username) {
            $memberPath = $membersPath . '/' . $username;
            $this->client->jsonRequest('PATCH', $memberPath, [
                'role' => 'editor',
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
            $this->client->request('DELETE', $memberPath);
            self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        }

        $this->client->request('GET', $membersPath);
        self::assertResponseIsSuccessful();
        self::assertSame([[
            'username' => self::OWNER,
            'role' => 'owner',
        ]], $this->responseJson());
    }

    /**
     * Provides invalid member-role requests and the expected response codes.
     *
     * @return iterable<string, array{string, string, int}>
     */
    public static function invalidRoleRequests(): iterable
    {
        yield 'non-JSON role' => ['text/plain', 'editor', Response::HTTP_UNSUPPORTED_MEDIA_TYPE];
        yield 'malformed role JSON' => ['application/json', '{', Response::HTTP_BAD_REQUEST];
        yield 'non-assignable owner role' => ['application/json', '{"role":"owner"}', Response::HTTP_BAD_REQUEST];
        yield 'non-string role' => ['application/json', '{"role":123}', Response::HTTP_BAD_REQUEST];
        yield 'unexpected field' => ['application/json', '{"role":"viewer","extra":true}', Response::HTTP_BAD_REQUEST];
    }

    /**
     * Creates a task through the API and returns its response body.
     *
     * @return array<array-key, mixed>
     */
    private function createTask(string $tasksPath): array
    {
        $this->client->jsonRequest('POST', $tasksPath, [
            'title' => 'Owner task',
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return $this->responseJson();
    }
}
