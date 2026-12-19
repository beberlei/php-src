--TEST--
JIT: #[Opcache\Jit] makes the hot counters JIT compile a function on its first call
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.file_update_protection=0
opcache.jit_buffer_size=64M
opcache.jit=1235
opcache.jit_hot_func=127
opcache.jit_hot_loop=61
opcache.jit_hot_return=8
opcache.jit_hot_side_exit=8
opcache.jit_debug=0x1000000
--EXTENSIONS--
opcache
--SKIPIF--
<?php
if (!(opcache_get_status()['jit']['on'] ?? false)) die('skip JIT is not available');
?>
--FILE--
<?php
function lazy($x) { return $x + 1; }

#[Opcache\Jit]
function eager($x) { return $x + 1; }

/* The function entry is a loop header as well */
#[Opcache\Jit]
function eager_loop() {
    do {
        $GLOBALS['n']--;
    } while ($GLOBALS['n'] > 0);
    return $GLOBALS['n'];
}

/* Far below opcache.jit_hot_func, so lazy() stays in the VM: the IR dump starts with eager() */
for ($i = 0; $i < 3; $i++) {
    lazy($i);
}
echo "start\n";
var_dump(eager(1));
$n = 2;
var_dump(eager_loop());
?>
--EXPECTF--
start
JIT$eager: ; after folding
%Aint(2)
JIT$eager_loop: ; after folding
%Aint(0)
