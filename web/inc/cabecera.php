<?php
// <head> y apertura de <body>. Variables: $titulo, $descripcion, $claseBody (opcional)
require_once __DIR__ . '/config.php';
$claseBody = $claseBody ?? '';
?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>
  <meta name="description" content="<?= e($descripcion) ?>">
  <link rel="icon" href="<?= asset('img/logo.svg') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/estilos.css') ?>">
</head>
<body<?= $claseBody ? ' class="' . e($claseBody) . '"' : '' ?>>
