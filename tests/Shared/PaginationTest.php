<?php

declare(strict_types=1);

namespace App\Tests\Shared;

use App\Shared\Presentation\Http\Pagination;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Verifies page bounds and navigation links independently of a collection endpoint. */
final class PaginationTest extends TestCase
{
    /** Rejects configuration that could produce empty or overflowing page windows. */
    #[DataProvider('invalidPageSizes')]
    public function testRejectsInvalidPageSizes(int $pageSize, int $maxPageSize): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Set positive task page sizes with a maximum below PHP_INT_MAX.');

        new Pagination($pageSize, $maxPageSize);
    }

    /** Caps the implicit page size at the configured maximum. */
    public function testCapsTheDefaultLimit(): void
    {
        $pagination = new Pagination(100, 20);

        self::assertSame([0, 20], $pagination->parameters(Request::create('/members')));
    }

    /** Rejects queries whose page or offset cannot be advanced by the requested limit. */
    #[DataProvider('overflowingWindows')]
    public function testRejectsOverflowingWindows(string $query, string $message): void
    {
        $pagination = new Pagination(20, 100);

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage($message);

        $pagination->parameters(Request::create('/members?' . $query));
    }

    /** Keeps filters and clamps the previous link to zero for a partial first window. */
    public function testKeepsFiltersAndClampsThePreviousOffset(): void
    {
        $pagination = new Pagination(20, 100);
        $request = Request::create('/members?limit=2&offset=1&username=example');
        [$offset, $limit] = $pagination->parameters($request);

        self::assertSame([
            'Link' => '</members?username=example&limit=2&offset=0>; rel="prev", '
                . '</members?username=example&limit=2&offset=3>; rel="next"',
        ], $pagination->links($request, $offset, $limit, true, [
            'username' => 'example',
        ]));
        self::assertSame([], $pagination->links($request, 0, $limit, false));
    }

    /** @return iterable<string, array{int, int}> */
    public static function invalidPageSizes(): iterable
    {
        yield 'nonpositive default' => [0, 100];
        yield 'nonpositive maximum' => [20, 0];
        yield 'maximum leaves no room for lookahead' => [20, PHP_INT_MAX];
    }

    /** @return iterable<string, array{string, string}> */
    public static function overflowingWindows(): iterable
    {
        yield 'page exceeds the maximum' => ['limit=2&page=' . PHP_INT_MAX, 'The page is outside the supported range.'];
        yield 'offset exceeds the maximum' => [
            'limit=2&offset=' . PHP_INT_MAX,
            'The offset is outside the supported range.',
        ];
    }
}
