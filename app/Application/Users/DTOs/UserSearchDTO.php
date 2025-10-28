<?php

namespace App\Application\Users\DTOs;

readonly class UserSearchDTO
{
    public function __construct(
        public ?string $query = null,
        public ?string $status = null,
        public ?string $sortBy = 'created_at',
        public string $sortDirection = 'desc',
        public int $page = 1,
        public int $perPage = 15,
        public array $filters = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            query: $data['search'] ?? $data['query'] ?? null,
            status: $data['status'] ?? null,
            sortBy: $data['sort_by'] ?? $data['sortBy'] ?? 'created_at',
            sortDirection: $data['sort_direction'] ?? $data['sortDirection'] ?? 'desc',
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? $data['perPage'] ?? 15),
            filters: $data['filters'] ?? [],
        );
    }

    public function toArray(): array
    {
        return [
            'query' => $this->query,
            'status' => $this->status,
            'sort_by' => $this->sortBy,
            'sort_direction' => $this->sortDirection,
            'page' => $this->page,
            'per_page' => $this->perPage,
            'filters' => $this->filters,
        ];
    }

    public function hasSearchQuery(): bool
    {
        return !empty($this->query);
    }

    public function hasFilters(): bool
    {
        return !empty($this->filters);
    }
}
