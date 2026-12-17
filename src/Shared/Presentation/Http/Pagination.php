<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Http;

use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

use function implode;
use function max;
use function min;

/** Applies the configured bounds and navigation links to collection endpoints. */
final readonly class Pagination
{
    /** Receives the default page size and its configured upper bound. */
    public function __construct(
        #[Autowire('%env(int:TASK_PAGE_SIZE)%')]
        private int $pageSize,
        #[Autowire('%env(int:TASK_MAX_PAGE_SIZE)%')]
        private int $maxPageSize,
    ) {
        if ($pageSize < 1 || $maxPageSize < 1 || $maxPageSize === PHP_INT_MAX) {
            throw new InvalidArgumentException('Set positive task page sizes with a maximum below PHP_INT_MAX.');
        }
    }

    /**
     * Validates the requested window without allowing a limit above the server maximum.
     *
     * @return array{int, int}
     */
    public function parameters(Request $request): array
    {
        $limit = $request->query->getInt('limit', min($this->pageSize, $this->maxPageSize));

        if ($limit < 1 || $limit > $this->maxPageSize) {
            throw new BadRequestHttpException(sprintf('The limit must be between 1 and %d.', $this->maxPageSize));
        }

        if ($request->query->has('page')) {
            if ($request->query->has('offset')) {
                throw new BadRequestHttpException('Use either page or offset.');
            }

            $page = $request->query->getInt('page');

            if ($page < 1 || $page > intdiv(PHP_INT_MAX, $limit)) {
                throw new BadRequestHttpException('The page is outside the supported range.');
            }

            return [($page - 1) * $limit, $limit];
        }

        $offset = $request->query->getInt('offset');

        if ($offset < 0 || $offset > PHP_INT_MAX - $limit) {
            throw new BadRequestHttpException('The offset is outside the supported range.');
        }

        return [$offset, $limit];
    }

    /**
     * Links to the neighboring windows while preserving the chosen filters and limit.
     *
     * @param array<string, string|null> $filters
     *
     * @return array{Link?: string}
     */
    public function links(
        Request $request,
        int $offset,
        int $limit,
        bool $hasMore,
        array $filters = [],
    ): array {
        $links = [];
        $path = $request->getBaseUrl() . $request->getPathInfo();
        $byPage = $request->query->has('page');
        $parameter = $byPage ? 'page' : 'offset';
        $positions = [
            'prev' => $offset > 0 ? max(0, $offset - $limit) : null,
            'next' => $hasMore ? $offset + $limit : null,
        ];

        foreach ($positions as $rel => $position) {
            if ($position === null) {
                continue;
            }

            $query = http_build_query([
                ...$filters,
                'limit' => $limit,
                $parameter => $byPage ? intdiv($position, $limit) + 1 : $position,
            ]);
            $links[] = sprintf('<%s?%s>; rel="%s"', $path, $query, $rel);
        }

        return $links === [] ? [] : [
            'Link' => implode(', ', $links),
        ];
    }
}
