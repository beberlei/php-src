--TEST--
JIT: #[Opcache\Jit] starts traces even when hot function and loop counters are disabled
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.file_update_protection=0
opcache.jit_buffer_size=64M
opcache.jit=tracing
opcache.jit_hot_func=0
opcache.jit_hot_loop=0
opcache.jit_hot_return=8
opcache.jit_hot_side_exit=8
opcache.jit_debug=0x5000
--EXTENSIONS--
opcache
--SKIPIF--
<?php
if (!(opcache_get_status()['jit']['on'] ?? false)) die('skip JIT is not available');
?>
--FILE--
<?php
function lazy() {
    $s = 0;
    for ($i = 0; $i < 1000; $i++) {
        $s += $i;
    }
    return $s;
}

#[Opcache\Jit]
function eager() {
    $s = 0;
    for ($i = 0; $i < 1000; $i++) {
        $s += $i;
    }
    return $s;
}

for ($i = 0; $i < 200; $i++) {
    lazy();
}
/* The first call roots a trace at the loop, the second one at the function entry */
var_dump(eager());
var_dump(eager());
?>
--EXPECTF--
---- TRACE 1 start (enter) eager() %s:12
---- TRACE 1 start (loop) eager() %s:%d
---- TRACE 1 compiled

int(499500)
---- TRACE 2 start (enter) eager() %s:12
---- TRACE 2 compiled

int(499500)
