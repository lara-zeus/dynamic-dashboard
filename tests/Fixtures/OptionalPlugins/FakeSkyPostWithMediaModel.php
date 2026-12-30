<?php

namespace LaraZeus\DynamicDashboard\Tests\Fixtures\OptionalPlugins;

class FakeSkyPostWithMediaModel extends FakeSkyModel
{
    /** @var array<int, string|array<int, string>> */
    public static array $eagerLoaded = [];

    public static function query(): self
    {
        return new self;
    }

    public static function where(string $column, mixed $value): self
    {
        return new self;
    }

    public function postsPublished(): self
    {
        return $this;
    }

    /**
     * @param  string|array<int, string>  $relations
     */
    public function with(string | array $relations): self
    {
        self::$eagerLoaded[] = $relations;

        return $this;
    }

    public function media(): void {}
}
