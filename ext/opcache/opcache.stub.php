<?php

/** @generate-class-entries */

namespace {
    require "Zend/zend_attributes.stub.php";

    function opcache_reset(): bool {}

    /**
     * @return array<string, mixed>|false
     * @refcount 1
     */
    function opcache_get_status(bool $include_scripts = true): array|false {}

    function opcache_compile_file(string $filename): bool {}

    function opcache_invalidate(string $filename, bool $force = false): bool {}

    function opcache_jit_blacklist(Closure $closure): void {}

    /**
     * @return array<string, mixed>|false
     * @refcount 1
     */
    function opcache_get_configuration(): array|false {}

    function opcache_is_script_cached(string $filename): bool {}

    function opcache_is_script_cached_in_file_cache(string $filename): bool {}
}

namespace Opcache {
    use Attribute;

    /**
     * Hints the JIT to compile the function eagerly: it is treated as hot
     * on its first call or loop iteration instead of waiting for
     * opcache.jit_hot_func / opcache.jit_hot_loop.
     *
     * @strict-properties
     */
    #[Attribute(Attribute::TARGET_FUNCTION|Attribute::TARGET_METHOD)]
    final class Jit
    {
        public function __construct() {}
    }
}
