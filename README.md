# Compra Cerca EC — API y panel de administración

Backend de la app móvil **Compra Cerca EC** (.NET MAUI). Ofrece:

- **API REST** (`/api/v1`): registro con código por correo, inicio de sesión (correo/contraseña y Google), recuperación de contraseña, perfil y foto de perfil.
- **Panel Filament** (`/admin`): ver los usuarios que se registran desde la app, sus sesiones y los códigos enviados.

| Componente | Versión |
|---|---|
| PHP | 8.3 o superior (probado con 8.4) |
| Laravel | 13 |
| Filament | 5 |
| Laravel Sanctum | 4 (un token por dispositivo) |
| Base de datos | SQLite por defecto (MySQL opcional) |

---

## 1. Instalación

Requisitos: PHP 8.3+ con la extensión **GD** (procesa las fotos de perfil), Composer y Node.js.

```bash
git clone <url-del-repositorio> admin-compra-publica
cd admin-compra-publica

composer install                 # también publica los recursos de Filament
cp .env.example .env
php artisan key:generate

touch database/database.sqlite   # base de datos SQLite
php artisan migrate

npm install && npm run build     # recursos de Vite
```

Crea la cuenta de administrador del panel (si no pasas `--password`, la pide en la terminal):

```bash
php artisan admin:create admin@compraspublicacerca.test --password=UnaClaveSegura123
```

> Si el correo ya existe, el comando lo marca como administrador y le cambia la contraseña.
> Las cuentas de administrador **no** usan la API de la app, y los usuarios de la app **no** pueden entrar al panel.

Ejecuta las pruebas:

```bash
php artisan test
```

---

## 2. Configuración (`.env`)

Solo estas variables cambian respecto a un Laravel estándar:

| Variable | Ejemplo | Para qué sirve |
|---|---|---|
| `APP_URL` | `https://admin-compra-publica.test` | URL del sitio en Valet. Las URLs que devuelve la API (p. ej. `avatar_url`) usan el host de cada petición, así el teléfono recibe enlaces que sí puede abrir. |
| `APP_LOCALE` | `es` | Mensajes de validación en español (`lang/es`). |
| `DB_CONNECTION` | `sqlite` | Base de datos. Para MySQL, descomenta `DB_HOST`, `DB_DATABASE`, etc. |
| `MAIL_*` | ver 2.1 y 2.2 | Envío de los códigos de 6 dígitos. |
| `FIREBASE_PROJECT_ID` | `app-compra-publica` | Necesario para el login con Google. Es el `PROJECT_ID` de `GoogleService-Info.plist` / `google-services.json`. |

Después de cambiar `.env`: `php artisan config:clear`.

### 2.1 Correo en desarrollo (Mailpit)

Los correos no salen a internet; se ven en <http://localhost:8025>.

```bash
brew install mailpit && brew services start mailpit
```

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="no-responder@compraspublicacerca.test"
MAIL_FROM_NAME="Compra Cerca EC"
```

### 2.2 Correo real (Gmail)

1. En la cuenta de Google, activa la **verificación en dos pasos**.
2. Crea una **contraseña de aplicación** en <https://myaccount.google.com/apppasswords> (16 letras).
3. Configura:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=tu.cuenta@gmail.com
MAIL_PASSWORD=abcdefghijklmnop            # contraseña de aplicación, sin espacios
MAIL_FROM_ADDRESS="tu.cuenta@gmail.com"   # la misma cuenta
MAIL_FROM_NAME="Compra Cerca EC"
```

> La contraseña normal de Gmail **no** funciona (error `535 Bad credentials`).
> Si el envío falla, la API responde `503` con un mensaje para el usuario y descarta el código pendiente.

### 2.3 Login con Google (Firebase)

1. En la consola de Firebase, proyecto **app-compra-publica**, activa **Authentication → Sign-in method → Google**.
2. Registra las apps con el ID `com.uisrael.comprapublica.app` (iOS y Android; en Android agrega la huella SHA-1).
3. En `.env`: `FIREBASE_PROJECT_ID=app-compra-publica`.

La API valida el ID token de Firebase con las claves públicas de Google; no necesita archivo de credenciales.
Sin `FIREBASE_PROJECT_ID`, `POST /auth/google` responde `503`.

---

## 3. Servidor local con Laravel Valet

```bash
cd admin-compra-publica
valet link admin-compra-publica
valet secure admin-compra-publica     # https
```

| Desde | URL base de la API |
|---|---|
| Mac / simulador iOS | `https://admin-compra-publica.test/api/v1/` |
| iPhone físico (mismo Wi-Fi) | `http://<NombreDeTuMac>.local:8000/api/v1/` |
| Android físico (mismo Wi-Fi) | `http://<IP-de-la-Mac>:8000/api/v1/` |
| Emulador Android | `http://10.0.2.2:8000/api/v1/` |

- **Simulador iOS:** confía una vez en el certificado de Valet:
  `xcrun simctl keychain booted add-root-cert ~/.config/valet/CA/LaravelValetCASelfSigned.pem`
- **Teléfonos y emulador (puerto 8000):** Valet solo escucha en `127.0.0.1`. Para la red local hay un bloque de nginx propio en `~/.config/valet/Nginx/admin-compra-publica-lan` que escucha en el puerto `8000` y sirve solo `public/` de este proyecto. Valet no lo administra: después de crearlo o cambiarlo, ejecuta `valet restart nginx`.
- **iPhone físico:** usa el nombre `.local` de la Mac (Ajustes del Sistema → General → Compartir → Nombre del host local), no la IP. iOS permite `http` hacia nombres `.local`, pero lo bloquea hacia IPs. La primera vez, la app pide permiso de **Red local**.
- Las peticiones que llegan por el puerto 8000 se registran en `~/.config/valet/Log/compra-lan-access.log`.

En la app, la URL base se elige en `Constants/BackendConstants.cs`.

---

## 4. Panel de administración (Filament)

- URL: <https://admin-compra-publica.test/admin> (desde el navegador de la Mac).
- Acceso: la cuenta creada con `php artisan admin:create`.

| Sección | Qué muestra |
|---|---|
| Escritorio | Usuarios registrados, cuántos con Google, registros en curso (códigos pendientes) y los últimos registros. |
| Usuarios de la app | Foto, nombre, correo, método (Correo / Google), provincia y dispositivos con sesión. Permite ver el detalle, **cerrar sesiones** y eliminar la cuenta (también borra su foto). |
| Códigos por correo | Códigos de registro y de recuperación, con su estado: pendiente, verificado, usado, vencido o bloqueado. |

Las tablas se actualizan solas cada 10 segundos.

---

## 5. API

### 5.1 Reglas generales

- **URL base:** `/api/v1`
- **Cabeceras:** envía siempre `Accept: application/json` (si no, los errores llegan como HTML) y `Content-Type: application/json` cuando el cuerpo es JSON.
- **Autenticación:** `Authorization: Bearer <token>`. Se crea un token por dispositivo (`device_name`) y **vence a los 30 días**.
- **Campos:** en `snake_case`. Los correos se guardan en minúsculas y sin espacios.
- **Contraseñas:** mínimo 8 caracteres, con letras y números; máximo 72.
- **Provincias válidas** (escritas exactamente así): `Azuay`, `Bolívar`, `Cañar`, `Carchi`, `Chimborazo`, `Cotopaxi`, `El Oro`, `Esmeraldas`, `Galápagos`, `Guayas`, `Imbabura`, `Loja`, `Los Ríos`, `Manabí`, `Morona Santiago`, `Napo`, `Orellana`, `Pastaza`, `Pichincha`, `Santa Elena`, `Santo Domingo de los Tsáchilas`, `Sucumbíos`, `Tungurahua`, `Zamora Chinchipe`.

### 5.2 Resumen de endpoints

| Método | Ruta | Token | Límite | Descripción |
|---|---|---|---|---|
| POST | `/auth/email/send-code` | — | 1/min y 5/hora por correo; 20/hora por IP | Envía el código para registrarse |
| POST | `/auth/email/verify-code` | — | 10/min | Valida el código → `verification_token` |
| POST | `/auth/register` | — | 5/min | Crea la cuenta e inicia sesión |
| POST | `/auth/login` | — | 5/min | Inicia sesión con correo y contraseña |
| POST | `/auth/google` | — | 5/min | Inicia sesión (o crea la cuenta) con Google |
| POST | `/auth/password/send-code` | — | igual que `email/send-code` | Envía el código para recuperar la contraseña |
| POST | `/auth/password/verify-code` | — | 10/min | Valida el código → `reset_token` |
| POST | `/auth/password/reset` | — | 5/min | Cambia la contraseña e inicia sesión |
| POST | `/auth/logout` | ✔ | — | Cierra la sesión de este dispositivo |
| GET | `/me` | ✔ | — | Datos del usuario (sirve también para comprobar el token) |
| PATCH | `/me` | ✔ | — | Actualiza datos del perfil |
| POST | `/me/avatar` | ✔ | 10/min | Sube o reemplaza la foto de perfil |
| DELETE | `/me/avatar` | ✔ | — | Quita la foto de perfil |
| GET | `/avatars/{id}?v=…&signature=…` | firma | — | La imagen (es la URL que entrega `avatar_url`) |

### 5.3 Objeto usuario

Lo devuelven el registro y los logins (en `user`) y `/me` (en `data`):

```json
{
  "id": 1,
  "first_names": "Ana María",
  "last_names": "Pérez López",
  "full_name": "Ana María Pérez López",
  "email": "ana@example.com",
  "email_verified": true,
  "province": "Pichincha",
  "address": "Av. Amazonas N24-03",
  "postal_code": "170150",
  "birth_date": "1995-04-12",
  "has_password": true,
  "google_linked": false,
  "avatar_url": "https://admin-compra-publica.test/api/v1/avatars/1?v=1795705271&signature=b4ce…"
}
```

`avatar_url` es `null` si no hay foto, y cambia cada vez que se sube una nueva.

### 5.4 Respuesta de inicio de sesión

Registro, login, Google y cambio de contraseña responden igual:

```json
{
  "token": "3|vX1c9e…",
  "token_expires_at": "2026-12-26T10:00:00-05:00",
  "is_new_user": false,
  "user": { "id": 1, "email": "ana@example.com" }
}
```

(`user` es el objeto usuario completo de 5.3.)

### 5.5 Errores

| Código | Cuándo | Cuerpo |
|---|---|---|
| `401` | Falta el token, venció o se revocó | `{"message": "Unauthenticated."}` |
| `403` | URL de la foto alterada (firma inválida) | — |
| `422` | Datos inválidos | `{"message": "…", "errors": {"campo": ["mensaje"]}}` |
| `429` | Demasiados intentos; la cabecera `Retry-After` indica los segundos de espera | `{"message": "Too Many Attempts."}` |
| `503` | No se pudo enviar el correo, o Google no está configurado | `{"message": "No pudimos enviar el correo con el código. Inténtalo en unos minutos."}` |

Ejemplo de `422`:

```json
{
  "message": "Correo o contraseña incorrectos.",
  "errors": { "email": ["Correo o contraseña incorrectos."] }
}
```

---

Los ejemplos usan esta variable:

```bash
API=https://admin-compra-publica.test/api/v1
```

### 5.6 Registro con correo (3 pasos)

**Paso 1 — pedir el código.** Si el correo ya tiene cuenta, responde `422`: "Ya existe una cuenta con este correo. Inicia sesión."

```bash
curl -s -X POST "$API/auth/email/send-code" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com"}'
```

```json
{ "message": "Te enviamos un código de 6 dígitos a tu correo.", "expires_in": 600, "resend_in": 60 }
```

El código vence a los **10 minutos** y admite **5 intentos**.

**Paso 2 — validar el código**

```bash
curl -s -X POST "$API/auth/email/verify-code" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com","code":"482913"}'
```

```json
{ "message": "Correo validado.", "verification_token": "Qk3v…", "expires_in": 1800 }
```

Posibles errores en `code`: "Código incorrecto. Te quedan 4 intentos.", "El código venció o no existe. Solicita uno nuevo.", "Demasiados intentos. Solicita un código nuevo."

**Paso 3 — crear la cuenta.** El `verification_token` dura **30 minutos** y sirve una sola vez.

```bash
curl -s -X POST "$API/auth/register" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "first_names": "Ana María",
    "last_names": "Pérez López",
    "email": "ana@example.com",
    "password": "clave2026",
    "password_confirmation": "clave2026",
    "verification_token": "Qk3v…",
    "province": "Pichincha",
    "address": "Av. Amazonas N24-03",
    "postal_code": "170150",
    "birth_date": "1995-04-12",
    "device_name": "iPhone de Ana (iOS 26.1)"
  }'
```

`address`, `postal_code` (6 dígitos) y `birth_date` son opcionales. Responde `201` con la respuesta de inicio de sesión (5.4) e `is_new_user: true`.

### 5.7 Iniciar sesión

```bash
curl -s -X POST "$API/auth/login" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com","password":"clave2026","device_name":"iPhone de Ana"}'
```

- Correo inexistente o contraseña incorrecta → `422` "Correo o contraseña incorrectos." (mismo mensaje en ambos casos, para no revelar qué correos existen).
- Cuenta creada con Google y sin contraseña → `422` "Esta cuenta se creó con Google. Usa «Continuar con Google»."

### 5.8 Iniciar sesión con Google

La app inicia sesión con Google mediante Firebase y envía el **ID token de Firebase**:

```bash
curl -s -X POST "$API/auth/google" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"id_token":"eyJhbGciOiJSUzI1NiIs…","device_name":"iPhone de Ana","province":"Pichincha"}'
```

- Si el correo **no tiene cuenta**, la crea: `201` con `is_new_user: true`. El nombre de Google se divide por la mitad ("Ana María Pérez López" → nombres "Ana María", apellidos "Pérez López"). `province` es opcional y solo se usa al crear la cuenta.
- Si ya existe una cuenta con ese correo (creada con contraseña), **vincula** Google a esa cuenta: `200`.
- Token inválido o vencido → `401`. Correo de Google sin verificar → `422`. Firebase sin configurar → `503`.

### 5.9 Recuperar la contraseña (3 pasos)

**Paso 1 — pedir el código.** Responde lo mismo exista o no la cuenta, para no revelar qué correos están registrados:

```bash
curl -s -X POST "$API/auth/password/send-code" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com"}'
```

```json
{ "message": "Si hay una cuenta con ese correo, te enviamos un código de 6 dígitos.", "expires_in": 600, "resend_in": 60 }
```

**Paso 2 — validar el código**

```bash
curl -s -X POST "$API/auth/password/verify-code" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"ana@example.com","code":"731205"}'
```

```json
{ "message": "Código correcto. Ahora elige tu nueva contraseña.", "reset_token": "pX8m…", "expires_in": 1800 }
```

**Paso 3 — guardar la contraseña nueva**

```bash
curl -s -X POST "$API/auth/password/reset" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "email": "ana@example.com",
    "reset_token": "pX8m…",
    "password": "nuevaClave2027",
    "password_confirmation": "nuevaClave2027",
    "device_name": "iPhone de Ana"
  }'
```

Responde con la respuesta de inicio de sesión (5.4) y **cierra todas las demás sesiones** de la cuenta. Si el `reset_token` venció o ya se usó → `422` en `reset_token`: "El código venció o ya se usó. Solicita uno nuevo."

Las cuentas creadas con Google también pueden usar este flujo para tener contraseña.

### 5.10 Perfil

```bash
TOKEN="3|vX1c9e…"

# Ver el perfil
curl -s "$API/me" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"

# Actualizar (solo los campos que se envíen)
curl -s -X PATCH "$API/me" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"province":"Guayas"}'
```

`PATCH /me` acepta: `first_names`, `last_names`, `province`, `address`, `postal_code`, `birth_date`. Responde `{"data": { …usuario… }}`.

### 5.11 Foto de perfil

**Subir o reemplazar.** `multipart/form-data` con el campo `avatar`: JPG, PNG o WebP, máximo 8 MB.

```bash
curl -s -X POST "$API/me/avatar" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -F "avatar=@foto.jpg"
```

Responde `{"data": { …usuario… }}` con el nuevo `avatar_url`.

- La API reduce la foto a **512 px** por el lado mayor y la vuelve a guardar como JPEG, lo que elimina los metadatos (por ejemplo, la ubicación GPS de la cámara).
- Se guarda en el disco privado (`storage/app/private/avatars/`), no en una carpeta pública. Al reemplazarla o al eliminar la cuenta, se borra el archivo anterior.

**Quitar**

```bash
curl -s -X DELETE "$API/me/avatar" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

**Ver la imagen:** abre `avatar_url` tal cual. No necesita token porque la URL va firmada; si se altera, responde `403`.

### 5.12 Cerrar sesión

```bash
curl -s -X POST "$API/auth/logout" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

Responde `204` y revoca solo el token de este dispositivo.

---

## 6. Estructura del proyecto

```
app/
├── Console/Commands/CreateAdminCommand.php   # php artisan admin:create
├── Filament/                                 # Panel /admin (recursos, tablas, widgets)
├── Http/
│   ├── Controllers/Api/                      # Controladores de la API
│   ├── Requests/                             # Validaciones de cada endpoint
│   ├── Resources/UserResource.php            # Objeto usuario en JSON
│   └── Responses/AuthTokenResponse.php       # Respuesta de inicio de sesión
├── Mail/VerificationCodeMail.php             # Correo con el código
├── Models/                                   # User, EmailVerificationCode
├── Providers/AppServiceProvider.php          # Límites de intentos (rate limiting)
├── Services/
│   ├── Auth/                                 # Códigos por correo y verificación de Firebase
│   └── Profile/AvatarService.php             # Procesamiento de fotos de perfil
└── Support/EcuadorProvinces.php              # Provincias válidas
routes/api.php                                # Rutas de la API
tests/Feature/                                # Pruebas (Auth, Profile, Admin)
```

---

## 7. Problemas frecuentes

| Síntoma | Solución |
|---|---|
| La app dice "No pudimos conectar con el servidor" desde un iPhone | Usa `http://<NombreDeTuMac>.local:8000` (no la IP), comprueba que exista el bloque nginx del puerto 8000 (`valet restart nginx`) y que la app tenga permiso de **Red local**. |
| No llega el correo | Con Mailpit, revisa <http://localhost:8025>. Con Gmail, usa una contraseña de aplicación y `MAIL_FROM_ADDRESS` igual a la cuenta; luego `php artisan config:clear`. Los errores quedan en `storage/logs/laravel.log`. |
| `503` en `/auth/google` | Falta `FIREBASE_PROJECT_ID` en `.env`. |
| `401` en `/auth/google` | El ID token es de otro proyecto de Firebase o venció (dura 1 hora). |
| El panel se ve sin estilos | `php artisan filament:upgrade` (vuelve a publicar los recursos de Filament). |
| `429 Too Many Attempts` | Espera los segundos de `Retry-After`. En desarrollo, `php artisan cache:clear` reinicia los contadores. |
| Los cambios en `.env` no se aplican | `php artisan config:clear`. |

---

## 8. Archivos que no se suben al repositorio

Ya están en `.gitignore`: `.env` (claves y contraseña de correo), `database/database.sqlite` (datos de los usuarios), `storage/app/private/*` (fotos de perfil), `vendor/`, `node_modules/`, los recursos de Filament publicados en `public/`, `AGENTS.md` y `CLAUDE.md`.
