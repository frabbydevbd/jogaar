<?php

namespace App\Services\Search;

interface SearchServiceInterface
{
    /**
     * Search across public Problems, Categories, Industries, and Locations.
     * Results are grouped by type, each capped at $perType with a true total count.
     *
     * @return array{
     *     problems: array{total: int, items: array},
     *     categories: array{total: int, items: array},
     *     industries: array{total: int, items: array},
     *     locations: array{total: int, items: array},
     * }
     */
    public function search(?string $query, int $perType = 10): array;
}
