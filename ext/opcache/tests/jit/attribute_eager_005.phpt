--TEST--
#[Opcache\Jit] cannot target a class
--EXTENSIONS--
opcache
--FILE--
<?php
#[Opcache\Jit]
class C {}
?>
--EXPECTF--
Fatal error: Attribute "Opcache\Jit" cannot target class (allowed targets: function, method) in %s on line %d
