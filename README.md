# API REST con PHP, JWT y SQLite

API RESTful con autenticación JWT, base de datos SQLite y documentación Swagger.

## Caracteristicas
- Autenticacion JWT
- CRUD de mensajes
- SQLite
- Swagger UI
- Docker
- Desplegado en Render

## Endpoints
POST /register - Registrar usuario
POST /login - Iniciar sesion
GET /me - Usuario actual
GET / - Ver mensajes
POST / - Crear mensaje
PATCH /mensajes/{id} - Actualizar mensaje
DELETE /mensajes/{id} - Eliminar mensaje

## Instalacion
```bash
git clone https://github.com/tu-usuario/tu-repo.git
cd tu-repo
docker-compose up --build
