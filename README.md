## 🔧 **Solución: Instalar Driver PostgreSQL para PHP**

El error `could not find driver` indica que PHP no tiene instalado el driver para PostgreSQL. Basado en tu sistema (Fedora) y el archivo compose.yml que muestra PostgreSQL 17, necesitas instalar las siguientes dependencias:

### 📦 **Comandos de Instalación**

```bash
# 1. Actualizar repositorios
sudo dnf update

# 2. Instalar PHP PostgreSQL extensions
sudo dnf install php-pgsql php-pdo

# 3. Si usas PHP 8.4 específicamente
sudo dnf install php84-pgsql php84-pdo

# 4. Si las extensiones anteriores no funcionan, instalar el paquete completo
sudo dnf install php84-pgsql

# 5. Reiniciar el servidor web (si usas Apache/Nginx)
sudo systemctl restart httpd
# o
sudo systemctl restart nginx
sudo systemctl restart php-fpm
```

### 🔍 **Verificación Post-Instalación**

```bash
# Verificar que las extensiones estén cargadas
php -m | grep -i pdo
php -m | grep -i pgsql

# Verificar información de PDO
php -i | grep -i pdo
```

### 🐳 **Configuración Docker (Alternativa)**

Si prefieres usar Docker para evitar problemas de dependencias:

```bash
# Crear un contenedor PHP con PostgreSQL
docker run --rm -it \
  -v $(pwd):/app \
  -w /app \
  php:8.4-cli \
  bash

# Dentro del contenedor, instalar extensiones
docker-php-ext-install pdo_pgsql pgsql
```

### ⚙️ **Configuración Adicional**

Después de instalar, verifica tu archivo [.env](cci:7://file:///home/elegro/proyectos/php/php84/www/laravel-nominas/comfaca-nominas/.env:0:0-0:0):

```bash
# Asegúrate de que la configuración sea correcta
DB_CONNECTION=pgsql
DB_HOST=
DB_PORT=5432
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
```

### 🔄 **Probar Conexión**

```bash
# Probar la conexión a la base de datos
php artisan tinker
> DB::connection('pgsql')->getPdo();
```

### 📋 **Paquetes Recomendados para Laravel + PostgreSQL**

```bash
# Instalación completa para desarrollo Laravel
sudo dnf install \
  php84 \
  php84-pgsql \
  php84-pdo \
  php84-mbstring \
  php84-xml \
  php84-tokenizer \
  php84-bcmath \
  php84-ctype \
  php84-fileinfo \
  php84-json \
  php84-curl \
  php84-zip \
  php84-gd \
  php84-intl \
  php84-opcache \
  composer
```

**Después de instalar las extensiones, reinicia PHP y prueba nuevamente:**

```bash
php artisan migrate
```
