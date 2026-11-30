# Librería Nexo · Sistema de Notificaciones en Tiempo Real

Aplicación web full stack desarrollada para la materia **Diseño de Interfaz – 3° Año** (Unidad 4: Proyecto Integrador y Desarrollo Full Stack). Permite emitir, recibir y persistir notificaciones en tiempo real mediante **WebSockets** sobre un escenario operativo de tienda/librería.

## Tecnologías Utilizadas

- **Frontend:** HTML5, CSS3, Bootstrap 5.3, JavaScript (ES6)
- **Comunicación en Tiempo Real:** WebSockets con Ratchet (`cboden/ratchet`)
- **Backend:** PHP 8+ (PDO y manejo de sesiones)
- **Base de Datos:** MySQL (`notificaciones_db`)
- **Entorno Local y Gestión de Dependencias:** XAMPP (Apache + MySQL) y Composer

## Funcionalidades Principales

- Registro e inicio de sesión de operadores con contraseñas cifradas (`password_hash` / `password_verify`).
- Envío y recepción instantánea de avisos sin recargar la página (`ws://localhost:8080/notificaciones`).
- Clasificación por categorías (`mensaje`, `mencion`, `archivo`, `sistema`) con filtrado dinámico en pantalla.
- Persistencia del historial completo en MySQL y carga automática al ingresar al panel.
- Interfaz responsiva con soporte para tema oscuro y claro.

## Estructura del Proyecto

```text
TP11-Notificaciones/
├── auth/               # Registro, inicio y cierre de sesión
├── database/           # Script SQL (notificaciones.sql)
├── includes/           # Conexión PDO por variables de entorno y funciones auxiliares
├── mensajes/           # Endpoints JSON para guardar y listar notificaciones
├── public/             # Vistas (index.php, dashboard.php), cliente WebSocket (ws.js) y estilos
├── .env.example        # Plantilla de variables de entorno
├── .gitignore          # Exclusión de .env, vendor/ y logs
├── composer.json       # Dependencias del proyecto (Ratchet)
└── ratchet-server.php  # Servidor WebSocket en PHP CLI