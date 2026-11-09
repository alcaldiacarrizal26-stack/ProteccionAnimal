@echo off
set "PHPRC=%~dp0php.ini"
php "%~dp0artisan" serve %*
