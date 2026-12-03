<?php
declare(strict_types=1);

function facturaEscapar($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function facturaFormatearPrecio($value): string
{
    return '$ ' . number_format((float) $value, 0, ',', '.');
}

function facturaFechaLarga(int $timestamp): string
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    return date('d', $timestamp) . ' de ' . $meses[(int) date('n', $timestamp) - 1] . ' de ' . date('Y', $timestamp);
}
