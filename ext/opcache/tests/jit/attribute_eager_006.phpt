--TEST--
JIT: #[Opcache\Jit] functions in preloaded scripts are traced again after an OPcache restart
--EXTENSIONS--
opcache
--SKIPIF--
<?php
if (PHP_OS_FAMILY == 'Windows') die('skip Preloading is not supported on Windows');
if (ini_get('opcache.jit') === false) die('skip PHP is compiled without JIT');
if (!(opcache_get_status()['jit']['on'] ?? false)) die('skip JIT is not available');
?>
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.jit=tracing
opcache.jit_buffer_size=16M
--CONFLICTS--
server
--FILE--
<?php
$dir = __DIR__ . '/attribute_eager_006';
@mkdir($dir);

file_put_contents($dir . '/preload.php', <<<'PHP'
<?php
function lazy_sum(int $n): int {
    $s = 0;
    for ($i = 0; $i < $n; $i++) {
        $s += ($i * 3) ^ ($i >> 2);
    }
    return $s;
}

#[Opcache\Jit]
function eager_sum(int $n): int {
    $s = 0;
    for ($i = 0; $i < $n; $i++) {
        $s += ($i * 3) ^ ($i >> 2);
    }
    return $s;
}
PHP);

/* Hot counters are off, so JIT code is only emitted for #[Opcache\Jit] functions */
file_put_contents($dir . '/call.php', <<<'PHP'
<?php
foreach (['lazy_sum', 'eager_sum'] as $f) {
    $free = opcache_get_status()['jit']['buffer_free'];
    $result = $f(1000);
    echo $f, ': ', $result, ' ', $free > opcache_get_status()['jit']['buffer_free'] ? 'jitted' : 'not jitted', "\n";
}
PHP);

file_put_contents($dir . '/reset.php', <<<'PHP'
<?php
var_dump(opcache_reset());
PHP);

include __DIR__ . '/../php_cli_server.inc';

$ini = '-d opcache.enable=1 -d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=16M'
    . ' -d opcache.jit_hot_func=0 -d opcache.jit_hot_loop=0 -d opcache.jit_hot_return=0 -d opcache.jit_hot_side_exit=8'
    . ' -d opcache.validate_timestamps=0 -d opcache.file_update_protection=0'
    . ' -d opcache.preload_user=root -d opcache.preload=' . $dir . '/preload.php';
$opcache = ini_get('extension_dir') . '/opcache.' . PHP_SHLIB_SUFFIX;
if (file_exists($opcache)) {
    $ini .= ' -d zend_extension=' . $opcache;
}
php_cli_server_start($ini);

$base = 'http://' . PHP_CLI_SERVER_ADDRESS . '/jit/attribute_eager_006/';
$context = stream_context_create(['http' => ['timeout' => 5]]);
/* The first call roots a trace at the loop, the second one at the function entry */
foreach (['call', 'call', 'call', 'reset', 'call'] as $script) {
    echo @file_get_contents($base . $script . '.php', false, $context) ?: "no response\n";
}
?>
--CLEAN--
<?php
$dir = __DIR__ . '/attribute_eager_006';
foreach (['preload', 'call', 'reset'] as $script) {
    @unlink("$dir/$script.php");
}
@rmdir($dir);
?>
--EXPECT--
lazy_sum: 1502868 not jitted
eager_sum: 1502868 jitted
lazy_sum: 1502868 not jitted
eager_sum: 1502868 jitted
lazy_sum: 1502868 not jitted
eager_sum: 1502868 not jitted
bool(true)
lazy_sum: 1502868 not jitted
eager_sum: 1502868 jitted
