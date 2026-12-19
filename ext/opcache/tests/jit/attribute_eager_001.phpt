--TEST--
JIT: #[Opcache\Jit] makes tracing JIT start a trace on the first call or loop iteration
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.file_update_protection=0
opcache.jit_buffer_size=64M
opcache.jit=tracing
opcache.jit_hot_func=127
opcache.jit_hot_loop=61
opcache.jit_hot_return=8
opcache.jit_hot_side_exit=8
opcache.jit_debug=0x1000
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

class C {
    #[Opcache\Jit]
    public function sum(array $a) {
        $s = 0;
        foreach ($a as $v) {
            $s += $v;
        }
        return $s;
    }
}

$closure = #[Opcache\Jit] static fn($x) => $x * 2;

/* Far below opcache.jit_hot_func, so only the eager functions are traced */
for ($i = 0; $i < 3; $i++) {
    lazy($i);
}
var_dump(eager(1));
var_dump((new C)->sum([1, 2, 3]));
var_dump($closure(21));
?>
--EXPECTF--
---- TRACE 1 start (enter) eager() %s:5
int(2)
---- TRACE 2 start (enter) C::sum() %s:9
---- TRACE 2 start (loop) C::sum() %s:%d
int(6)
---- TRACE 3 start (enter) {closure:%s:18}() %s:18
int(42)
