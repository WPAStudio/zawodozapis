# Implementation Plan: Gotowość produkcyjna

## Summary
Komenda `zawodozapis:doctor`, middleware `SecurityHeaders`, wymuszenie HTTPS w produkcji, `phpunit.mysql.xml`, `MysqlConcurrencyTest` (pcntl_fork, dwa połączenia), backup + migracje dev MySQL w MAMP.

## Constitution Check
III ✔ (rzeczywisty test InnoDB) · V ✔ (HTTPS, nagłówki) · VII ✔.
