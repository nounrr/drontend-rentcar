<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function wantsPagination(Request $request): bool
    {
        return $request->has('page') || $request->has('per_page');
    }

    protected function perPage(Request $request): int
    {
        return min(100, max(1, (int) $request->integer('per_page', 15)));
    }

    /**
     * @param  callable(mixed): mixed  $serializer
     * @return array<string, mixed>
     */
    protected function paginated(Request $request, mixed $query, callable $serializer): array
    {
        $page = max(1, (int) $request->integer('page', 1));
        $paginator = $query->paginate($this->perPage($request), ['*'], 'page', $page);

        return [
            'data' => $paginator->getCollection()->map($serializer)->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }
}
