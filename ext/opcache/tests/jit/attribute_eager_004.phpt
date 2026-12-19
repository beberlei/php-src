--TEST--
#[Opcache\Jit] is an ordinary attribute when the JIT is off
--INI--
opcache.enable=1
opcache.enable_cli=1
opcache.jit=disable
--EXTENSIONS--
opcache
--FILE--
<?php
#[Opcache\Jit]
function f() { return 42; }

class C {
    #[Opcache\Jit]
    public function m() { return 43; }
}

var_dump(f(), (new C)->m());

$attr = (new ReflectionFunction('f'))->getAttributes()[0];
var_dump($attr->getName(), $attr->getTarget() === Attribute::TARGET_FUNCTION);
var_dump($attr->newInstance());

$rc = new ReflectionClass(Opcache\Jit::class);
var_dump($rc->isFinal(), $rc->isInternal());
var_dump($rc->getAttributes()[0]->getArguments() === [Attribute::TARGET_FUNCTION | Attribute::TARGET_METHOD]);
?>
--EXPECTF--
int(42)
int(43)
string(11) "Opcache\Jit"
bool(true)
object(Opcache\Jit)#%d (0) {
}
bool(true)
bool(true)
bool(true)
