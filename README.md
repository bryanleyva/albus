# ALBUS S.A.C.

- `web/` — sitio público (PHP).
- `sistema/` — sistema de guías, facturación y asistencia (PHP 8 + MariaDB, base `albus_mvp`).

## Conectar la carpeta del ZIP de la laptop con este repositorio (una sola vez)

Dentro de la carpeta `ALBUS.SAC` descomprimida (la que tiene `web/` y `sistema/`):

```
git init -b main
git remote add origin <URL-DEL-REPO>
git fetch origin
git reset --hard origin/main
git branch --set-upstream-to=origin/main main
```

`base_de_datos/` y `videos/` del ZIP no están en GitHub y se conservan.

## Traer cambios

```
git pull
cd sistema
php migrar.php
```

`migrar.php` aplica los cambios nuevos de la base sin borrar datos.
