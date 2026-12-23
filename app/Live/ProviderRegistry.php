<?php

namespace App\Live;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class ProviderRegistry
{
    public function __construct(private readonly Container $container) {}

    public function get(string $key): LiveClassProvider
    {
        $class = config("lms.live.providers.$key")
            ?? throw new InvalidArgumentException("Live class provider [$key] is not configured.");

        return $this->container->make($class);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys(config('lms.live.providers'));
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return collect($this->keys())->mapWithKeys(fn (string $key) => [$key => $this->get($key)->label()])->all();
    }
}
