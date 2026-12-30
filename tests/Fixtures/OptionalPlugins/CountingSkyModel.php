<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins;

use Illuminate\Support\Collection;

class CountingSkyModel
{
    public static int $tagQueryCount = 0;

    public static int $categoryFindCount = 0;

    public static int $fromHandleCount = 0;

    public static function reset(): void
    {
        static::$tagQueryCount = 0;
        static::$categoryFindCount = 0;
        static::$fromHandleCount = 0;
    }

    public static function query(): self
    {
        return new self;
    }

    public function whereIn(string $column, array $values): self
    {
        return $this;
    }

    public static function where(string $column, mixed $value): self
    {
        return new self;
    }

    public function get(): Collection
    {
        static::$tagQueryCount++;

        return collect([
            (object) ['id' => 1, 'type' => 'category', 'name' => 'News', 'slug' => 'news'],
            (object) ['id' => 2, 'type' => 'faq', 'name' => 'General FAQ', 'slug' => 'general-faq'],
            (object) ['id' => 3, 'type' => 'library', 'name' => 'Docs', 'slug' => 'docs'],
        ]);
    }

    public function find(mixed $id): self
    {
        static::$categoryFindCount++;

        return $this;
    }

    public function postsPublished(): FakeSkyModel
    {
        return new FakeSkyModel;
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

    public static function fromHandle(string $handle): array
    {
        static::$fromHandleCount++;

        return ['handle' => $handle];
    }
}
