# Drinks House Burgers - Sistema de Gestion (PHP + PostgreSQL)

Proyecto base para gestionar ingresos, egresos, ganancia neta, tickets imprimibles, usuarios por roles, reportes por fechas, exportaciones e inventario.

## 1) Requisitos

- XAMPP con Apache y PHP 8+
- PostgreSQL 13+
- Extension PDO_PGSQL habilitada en PHP

## 2) Crear base de datos

1. Crea la base de datos:
   `CREATE DATABASE drinks_house_db;`
2. Ejecuta el script `sql/schema.sql` sobre esa base.

## 3) Configurar credenciales

Edita `config/database.php`:

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

## 4) Ejecutar

1. Levanta Apache en XAMPP.
2. Abre en el navegador:
   `http://localhost/Drinks_house/`

## 4.1) Ejecutar como app de escritorio (Windows)

1. Instala Node.js (LTS).
2. En la carpeta del proyecto, instala dependencias:
   `npm install`
3. Levanta Apache en XAMPP.
4. Ejecuta la app de escritorio:
   `npm run desktop:start`

Opcional: generar instalador `.exe`:

`npm run desktop:dist`

El instalador se genera en la carpeta `dist/`.

Si usas una URL distinta, puedes pasarla asi:

`set APP_URL=http://localhost/Drinks_house/modules/login.php && npm run desktop:start`

## 5) Acceso inicial

- Correo: `admin@drinkshouse.com`
- Contrasena: `admin123`

Este usuario se inserta automaticamente al correr `sql/schema.sql`.

## 6) Modulos disponibles

- Dashboard: resumen de ingresos, egresos y ganancia.
- Ingresos: registro y listado de ingresos.
- Egresos: registro y listado de egresos.
- Movimientos: historial combinado.
- Ticket: genera tickets, guarda detalle de venta y lo registra como ingreso.
- Reportes: filtra por rango de fechas con resumen financiero.
- Exportar Excel: descarga CSV compatible con Excel.
- Exportar PDF: vista imprimible para guardar como PDF.
- Inventario: alta de productos, entradas/salidas/ajustes y alertas de stock bajo.
- Usuarios (admin): creacion de usuarios con roles `admin` y `cajero`.

## 7) Objetivo didactico

El codigo contiene comentarios breves para ayudarte a entender:

- como conectar con PostgreSQL usando PDO,
- como usar consultas preparadas,
- como usar transacciones para guardar ticket y detalle,
- como calcular indicadores financieros,
- como proteger rutas con login y roles,
- como generar exportaciones para gestion.
