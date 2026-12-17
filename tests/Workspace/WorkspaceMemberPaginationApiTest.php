<?php

declare(strict_types=1);

namespace App\Tests\Workspace;

use App\Tests\Support\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

/** Verifies member list paging and exact lookup at the HTTP boundary. */
final class WorkspaceMemberPaginationApiTest extends ApiTestCase
{
    /** Keeps the owner first and sorts other members by username across pages. */
    public function testListsMembersInStablePages(): void
    {
        $members = $this->createWorkspaceWithMembers();
        $firstPage = $members . '?limit=2&offset=0';
        $secondPage = $members . '?limit=2&offset=2';

        $this->client->request('GET', $firstPage);
        self::assertResponseIsSuccessful();
        self::assertSame(['z-owner', 'a-member'], array_column($this->responseJson(), 'username'));
        self::assertResponseHeaderSame('Link', '<' . $secondPage . '>; rel="next"');

        $this->client->request('GET', $members . '?limit=2&page=2');
        self::assertResponseIsSuccessful();
        self::assertSame(['b-member'], array_column($this->responseJson(), 'username'));
        self::assertResponseHeaderSame('Link', '<' . $members . '?limit=2&page=1>; rel="prev"');

        $this->client->request('GET', $members . '?limit=2&page=3');
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseJson());

        $this->client->request('GET', $members . '?limit=101');
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    /** Filters by exact username and only lets the owner read the result. */
    public function testLooksUpAMemberIndependentlyOfTheirPage(): void
    {
        $members = $this->createWorkspaceWithMembers();
        $lookup = $members . '?username=b-member&limit=1';

        $this->client->request('GET', $lookup);
        self::assertResponseIsSuccessful();
        self::assertSame([
            [
                'username' => 'b-member',
                'role' => 'viewer',
            ],
        ], $this->responseJson());

        $this->client->request('GET', $members . '?username=unknown');
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->responseJson());

        $this->client->request('GET', $members . '?username=invalid%20name');
        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $this->signIn('a-member');
        $this->client->request('GET', $lookup);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    /** Invites the two regular members in reverse username order. */
    private function createWorkspaceWithMembers(): string
    {
        $this->register('b-member');
        $this->register('a-member');
        $this->register('z-owner');
        $members = '/api/workspaces/' . $this->ownerWorkspaceUuid() . '/members';

        foreach (['b-member', 'a-member'] as $username) {
            $this->client->request('PUT', $members . '/' . $username);
            self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        }

        return $members;
    }
}
