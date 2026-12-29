# El escaparate

Plataforma web ligera en PHP y SQLite para mostrar productos y servicios de comercios y profesionales/desarrolladores locales, con soporte multi-idioma, visor completo de fichas y panel de administración con analítica de clics.

---

## Requisitos

- **PHP 8.x** (con extensiones `pdo_sqlite`, `mbstring` y opcionalmente `intl` para `NumberFormatter`).
- Servidor web (Apache/XAMPP, Nginx + PHP-FPM o servidor integrado de PHP).
- Permisos de escritura en `data/` (base de datos SQLite) y `uploads/` (logos e imágenes de productos).

---

## Instalación y puesta en marcha

1. Coloca el proyecto en el directorio del servidor web (por ejemplo `c:\xampp86\htdocs\escaparate`).
2. Accede a la URL del proyecto desde el navegador (por ejemplo `http://localhost/escaparate/`).
3. Al primer acceso, [db.php](db.php) crea automáticamente:
   - La carpeta `data/` y su archivo `data/.htaccess` (`Require all denied`) para bloquear el acceso HTTP directo.
   - La base de datos SQLite `data/escaparate.db` con todas las tablas y ajustes iniciales.
4. Accede al panel de administración en `/admin/` (`admin/login.php`) con las credenciales por defecto definidas en `db.php` (`admin` / `escaparate2026`) y cámbialas inmediatamente desde **Ajustes** (`admin/settings.php`).

---

## Estructura del proyecto

```text
escaparate/
├── index.php                  # Portada pública (muestra hasta 10 productos activos)
├── visor.php                  # Visor completo de fichas (en portada y fuera de portada)
├── click.php                  # Registro de clics salientes y redirección a la web destino
├── config.php                 # Bootstrap, sesión, carga de ajustes, idioma y helpers
├── db.php                     # Conexión PDO SQLite y migración automática de esquema
├── admin/
│   ├── index.php              # Estadísticas, analítica de clics e informe imprimible/PDF
│   ├── comercios.php          # Gestión de comercios y perfiles de desarrollador
│   ├── productos.php          # Gestión de productos/servicios, galería, traducciones y orden
│   ├── settings.php           # Configuración del sitio, idiomas y credenciales admin
│   ├── login.php              # Inicio de sesión del administrador
│   ├── logout.php             # Cierre de sesión
│   ├── header.php             # Cabecera y menú lateral del panel
│   ├── footer.php             # Pie del panel y carga de JS
│   └── assets/
│       ├── css/admin.css      # Estilos del panel de administración
│       └── js/admin.js        # Pestañas de idioma, filtros y drag & drop de productos
├── assets/
│   ├── css/style.css          # Estilos de la portada pública y del visor
│   ├── img/favicon.svg        # Favicon del sitio
│   └── js/
│       ├── main.js            # Efectos interactivos y "Leer más/Ver menos" en portada
│       └── visor.js           # Buscador en tiempo real y galería de miniaturas en visor
├── lang/                      # Traducciones de interfaz (es, ca, en, fr, de, it, zh, ru)
├── data/                      # Base de datos SQLite (escaparate.db) protegida por .htaccess
└── uploads/                   # Logos de comercios e imágenes de productos subidas
```

---

## Base de datos (SQLite)

El esquema se inicializa y actualiza automáticamente en `initDatabase($db)` dentro de [db.php](db.php):

- **`settings`**: pares clave-valor (`base_language`, `fallback_language`, `admin_username`, `admin_password`, `site_title`, `site_subtitle` y sus variantes por idioma `site_title_<lang>`, `site_subtitle_<lang>`).
- **`comercios`**: negocios o profesionales (`id`, `name`, `logo`, `address`, `phone`, `email`, `map_url`, `github_url`, `website_url`, `linkedin_url`, flags de visibilidad `show_address`, `show_phone`, `show_email`, `show_map`, `show_github`, `show_website`, `show_linkedin`, `created_at`).
- **`products`**: productos o servicios (`id`, `comercio_id`, `image`, `link`, `price`, `is_active`, `sort_order`, `created_at`).
- **`product_images`**: galería de imágenes por producto (`id`, `product_id`, `path`, `is_primary`, `sort_order`).
- **`product_translations`**: título y descripción traducidos por idioma (`product_id`, `language`, `title`, `description`).
- **`click_logs`**: registro de clics salientes (`id`, `product_id`, `comercio_id`, `clicked_at`, `ip_address`, `user_agent`).

---

## Funcionalidades principales

### 1. Portada pública (`index.php`)
- Muestra hasta **10 productos activos** ordenados por `sort_order ASC, id DESC`.
- Adapta la rejilla CSS según la cantidad de elementos (`grid-1` a `grid-4`, `grid-multi`, `grid-10`).
- Permite expandir descripciones largas en su sitio mediante `main.js`.
- Los enlaces de visita pasan por `click.php?id=<id>` para registrar el clic antes de redirigir.

### 2. Visor completo (`visor.php`)
- Lista todos los elementos con URL válida (`http`/`https`), separados en **En portada** y **Fuera de portada**.
- Incluye buscador en tiempo real (`assets/js/visor.js`) que filtra por título, comercio y URL ignorando tildes y mayúsculas.
- Muestra la ficha detallada del elemento seleccionado: imagen principal, galería de miniaturas, precio formateado por idioma, descripción, datos de contacto visibles (dirección, teléfono, email, GitHub, web/portfolio, LinkedIn) y mapa incrustado (`iframe`) si está habilitado.

### 3. Sistema multi-idioma (`config.php` y `lang/`)
- Soporta 8 idiomas: **Castellano (`es`)**, **Català (`ca`)**, **English (`en`)**, **Français (`fr`)**, **Deutsch (`de`)**, **Italiano (`it`)**, **中文 (`zh`)** y **Русский (`ru`)**.
- Orden de detección: parámetro `?lang=` en URL → sesión PHP → cookie (`30` días) → cabecera `HTTP_ACCEPT_LANGUAGE` → `base_language` configurado en ajustes.
- Las traducciones dinámicas de productos aplican fallback automático: idioma activo → `fallback_language` → `base_language` → primera traducción disponible.

### 4. Panel de administración (`admin/`)
- **Estadísticas (`admin/index.php`)**: resumen de clics totales, últimas 24 h, 7 días, 30 días, IPs únicas en 30 días, distribución por comercio, Top 10 productos más clicados e informe imprimible/PDF por comercio (`?commerce_id=<id>#merchant-report`).
- **Comercios (`admin/comercios.php`)**: alta, edición, borrado (bloqueado si tiene productos asociados), filtros por texto/productos/datos de contacto y gestión de enlaces para comercios y desarrolladores.
- **Productos (`admin/productos.php`)**: alta y edición multi-idioma, subida de imagen principal y galería, activación/desactivación, filtros y reordenación visual mediante arrastrar y soltar (*drag & drop*).
- **Ajustes (`admin/settings.php`)**: nombre y subtítulo del escaparate por idioma, idioma base, idioma fallback y cambio de usuario/contraseña de administrador.

---

## Notas de seguridad

- Consultas SQL parametrizadas mediante **PDO**.
- Escape de salida HTML mediante `e()` (`htmlspecialchars` con `ENT_QUOTES` y `UTF-8`).
- Contraseña de administrador almacenada con `password_hash()` y verificada con `password_verify()`.
- Validación de esquema `http`/`https` en enlaces externos y mapas antes de renderizarlos.
- Protección de `data/` mediante `.htaccess` para impedir la descarga directa de `escaparate.db`.
