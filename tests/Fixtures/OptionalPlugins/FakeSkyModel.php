<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins;

use Illuminate\Support\Collection;

class FakeSkyModel
{
    public static function query(): self
    {
        return new self;
    }

    public function withType(string $type): self
    {
        return $this;
    }

    public static function where(string $column, mixed $value): self
    {
        return new self;
    }

    public function whereIn(string $column, array $values): self
    {
        return $this;
    }

    public function get(): Collection
    {
        return collect([
            (object) ['name' => 'General', 'slug' => 'general', 'id' => 1],
        ]);
    }

    public static function pluck(string $column, ?string $key = null): Collection
    {
        return collect([
            'main-menu' => 'Main Menu',
        ]);
    }

    public function find(mixed $id): self
    {
        return $this;
    }

    public function postsPublished(): self
    {
        return $this;
    }

    public function when(mixed $condition, callable $callback): self
    {
        if ($condition) {
            $callback($this);
        }

        return $this;
    }

    public function take(int $limit): self
    {
        return $this;
    }

    public function orderBy(string $column, string $dir = 'asc'): self
    {
        return $this;
    }

    public static function withAnyTags(array $tags, string $type): self
    {
        return new self;
    }

    public static function fromHandle(string $handle): array
    {
        return ['handle' => $handle];
    }
}
