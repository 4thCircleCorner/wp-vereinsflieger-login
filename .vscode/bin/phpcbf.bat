@echo off
rem PHPCBF from vendor/, run with the Windows PHP (default: XAMPP). Override with the PHP_BINARY environment variable.
if not defined PHP_BINARY set "PHP_BINARY=C:\xampp\php\php.exe"
"%PHP_BINARY%" -d xdebug.mode=off "%~dp0..\..\vendor\squizlabs\php_codesniffer\bin\phpcbf" %*
