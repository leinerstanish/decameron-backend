# Decameron Backend

API REST para la gestión de hoteles, capacidad instalada y configuración de habitaciones por tipo y acomodación.

## Stack tecnológico

- **PHP** >= 8.2 (Docker usa `php:8.4-apache`)
- **Symfony** 7.4 + **API Platform** 5.0
- **Doctrine ORM** 3.8 + **Doctrine Migrations**
- **PostgreSQL** 16
- **NelmioCorsBundle** (CORS para `/api`)
- **PHPUnit** 13.5

## Requisitos

- PHP >= 8.2 con extensiones `ctype`, `iconv`, `intl`, `pdo_pgsql`
- Composer
- Docker / Docker Compose (opcional, para PostgreSQL o despliegue)

## Instalación local

1. **Instalar dependencias:**
   ```bash
   composer install
   ```

2. **Configurar variables de entorno:**
   Crea un `.env.local` a partir de `.env` y ajusta al menos:
   ```dotenv
   APP_SECRET=cambia-este-secreto
   DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5432/app?serverVersion=16&charset=utf8"
   CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'
   ```

3. **Levantar PostgreSQL (con Docker Compose):**
   ```bash
   docker compose up -d
   ```

4. **Ejecutar migraciones:**
   ```bash
   php bin/console doctrine:migrations:migrate --no-interaction
   ```

5. **Crear un usuario inicial:**
   ```bash
   php bin/console app:user:create
   ```
   *(Solicita nombre, correo, contraseña de mínimo 12 caracteres y rol `ROLE_ADMIN` o `ROLE_USER`.)*

6. **Iniciar el servidor de desarrollo:**
   ```bash
   symfony server:start
   # o con PHP nativo:
   php -S 127.0.0.1:8000 -t public
   ```

La documentación interactiva de API Platform queda disponible en `/api/docs`.

## Autenticación y permisos

La API es stateless y usa tokens Bearer almacenados como hash SHA-256 en `access_tokens` (vigencia de **8 horas**). El login cuenta con límite de 5 intentos por minuto.

- **Público:** `POST /api/auth/login`, `/api`, `/api/docs` y peticiones `OPTIONS`.
- **`ROLE_USER`:** endpoints `GET` / `HEAD` bajo `/api` y endpoints `/api/auth/*` (`me`, `logout`).
- **`ROLE_ADMIN`:** operaciones de escritura (`POST`, `PUT`, `DELETE`) bajo `/api` y creación de usuarios (`POST /api/users`). *(Nota: `ROLE_ADMIN` hereda `ROLE_USER`.)*

Enviar el token en el header:
```http
Authorization: Bearer <token>
```

## Endpoints principales

### Autenticación y usuarios
| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Inicia sesión con `email` y `password`, devuelve token Bearer |
| `GET` | `/api/auth/me` | Datos del usuario autenticado |
| `POST` | `/api/auth/logout` | Revoca el token actual |
| `POST` | `/api/users` | Crea un usuario (`ROLE_ADMIN`) |

### Hoteles y configuraciones
| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `GET` | `/api/hotels` | Lista hoteles |
| `GET` | `/api/hotels/{id}` | Detalle de un hotel |
| `POST` | `/api/hotels` | Crea un hotel |
| `PUT` | `/api/hotels/{id}` | Actualiza un hotel |
| `DELETE` | `/api/hotels/{id}` | Elimina un hotel |
| `GET` | `/api/hotels/{id}/capacity` | Resumen de capacidad asignada y disponible |
| `GET` | `/api/hotels/{hotelId}/room-configs` | Configuraciones de habitación de un hotel |
| `GET` | `/api/hotel-room-configs` | Lista todas las configuraciones |
| `GET` | `/api/hotel-room-configs/{id}` | Detalle de una configuración |
| `POST` | `/api/hotel-room-configs` | Asigna habitaciones a un hotel |
| `PUT` | `/api/hotel-room-configs/{id}` | Actualiza cantidad de habitaciones |
| `DELETE` | `/api/hotel-room-configs/{id}` | Elimina una configuración |

### Catálogos y dashboard
| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `GET` | `/api/cities` / `/api/cities/{id}` | Catálogo de ciudades |
| `GET` | `/api/room-types` / `/api/room-types/{id}` | Tipos de habitación |
| `GET` | `/api/accommodations` / `/api/accommodations/{id}` | Acomodaciones |
| `GET` | `/api/room-options` / `/api/room-options/{id}` | Combinaciones válidas tipo/acomodación |
| `GET` | `/api/dashboard/summary` | Métricas generales del dashboard |

## Reglas de negocio clave

- **Unicidad de hotel por ciudad:** no pueden existir dos hoteles con el mismo nombre normalizado en una misma ciudad.
- **Unicidad de configuración:** un hotel no puede repetir la misma `roomOption`.
- **Control de capacidad:** la suma de `quantity` en `hotel_room_configs` nunca puede superar `roomCapacity` del hotel (validado en transacciones con bloqueo pesimista).
- **Eliminación protegida:** no se puede eliminar un hotel si aún tiene configuraciones de habitaciones registradas.

## Pruebas

```bash
php bin/phpunit
```

## Respaldo de base de datos (dump)

El respaldo local de PostgreSQL se encuentra dentro del proyecto en `var/backup.dump` *(la carpeta `var/` está ignorada en `.gitignore`, por lo que este archivo vive solo en local y no se sube a Git)*.

Para restaurarlo en una base PostgreSQL (por ejemplo en Neon, usando la **URL directa sin `-pooler`**):

```bash
pg_restore --no-owner --no-acl -v -d "<DATABASE_URL_DIRECTA>" var/backup.dump
```

## Docker (producción)

El `Dockerfile` construye una imagen `php:8.4-apache` optimizada para producción en el puerto `10000` (`PORT=10000`), leyendo las variables de entorno en tiempo de ejecución (`APP_ENV=prod`, `APP_SECRET`, `DATABASE_URL`, `CORS_ALLOW_ORIGIN`, `DEFAULT_URI`).

```bash
docker build -t decameron-backend .
docker run -p 10000:10000 \
  -e APP_SECRET="..." \
  -e DATABASE_URL="postgresql://..." \
  -e CORS_ALLOW_ORIGIN="..." \
  decameron-backend
```
