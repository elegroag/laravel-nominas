# 📋 Seeders Fase V2 - Guía de Uso

## 🎯 **Descripción**
Seeders para la Fase V2 del sistema de gestión de usuarios y roles por módulo. Incluye datos de prueba completos para demostrar todas las funcionalidades del módulo de usuarios.

## 🚀 **Ejecución Rápida**

### **Opción 1: Ejecutar solo Fase V2**
```bash
php artisan db:seed --class=V2DatabaseSeeder
```

### **Opción 2: Ejecutar con menú interactivo**
```bash
php artisan db:seed
# Seleccionar opción 2: "Fase V2 - Usuarios y Roles por Módulo"
```

### **Opción 3: Ejecutar todo el sistema**
```bash
php artisan db:seed
# Seleccionar opción 3: "Todas las fases (Completo)"
```

## 👥 **Usuarios de Prueba Creados**

### **🔑 Administradores**
| Usuario | Contraseña | Rol | Permisos |
|---------|------------|-----|----------|
| `admin` | `Admin123!@#` | ADMIN | Acceso completo a todos los módulos |
| `jadmin` | `Admin123!@#` | ADMIN | Acceso casi completo (sin eliminar usuarios) |

### **🔑 Contadores**
| Usuario | Contraseña | Rol | Permisos |
|---------|------------|-----|----------|
| `contador1` | `Contador123!@#` | CONTADOR | Acceso a módulos financieros |
| `contador2` | `Contador123!@#` | CONTADOR | Acceso a módulos financieros |

### **🔑 Empleados**
| Usuario | Contraseña | Rol | Permisos |
|---------|------------|-----|----------|
| `empleado1` | `Empleado123!@#` | EMPLEADO | Acceso básico de solo lectura/edición |
| `empleado2` | `Empleado123!@#` | EMPLEADO | Acceso limitado a Nómina y Reportes |
| `empleado3` | `Empleado123!@#` | EMPLEADO | **INACTIVO** (para pruebas) |
| `supervisor` | `Super123!@#` | EMPLEADO | Gestión de usuarios y reportes |
| `gerente` | `Gerente123!@#` | EMPLEADO | Acceso amplio sin eliminación |
| `demo` | `Demo123!@#` | EMPLEADO | Acceso de solo lectura |

## 📊 **Datos Generados**

### **📈 Estadísticas**
- **10 usuarios** con diferentes niveles de permisos
- **10 empleados** con información completa
- **Asignaciones de roles** por módulo para cada usuario
- **Registros de auditoría** de prueba

### **🗂️ Módulos Configurados**
- **Usuarios**: Gestión completa de usuarios
- **Parametrización**: Roles, módulos y menús
- **Nómina**: Módulo financiero principal
- **Contabilidad**: Gestión contable
- **Tesorería**: Gestión de tesorería
- **Reportes**: Sistema de reportes

## 🔐 **Permisos por Usuario**

### **👑 admin**
- ✅ **Acceso completo** a todos los módulos
- ✅ **Crear, editar, eliminar** en todo
- ✅ **Acceso a parametrización** completa

### **👑 jadmin**
- ✅ **Acceso casi completo** a todos los módulos
- ✅ **Crear, editar** en todo
- ❌ **No puede eliminar usuarios**

### **🧮 contador1, contador2**
- ✅ **Acceso a módulos financieros**: Nómina, Contabilidad, Tesorería, Reportes
- ✅ **Crear, editar, eliminar** en módulos financieros
- ✅ **Acceso a parametrización** básica

### **👤 empleado1**
- ✅ **Acceso básico** a todos los módulos
- ✅ **Solo lectura y edición** limitada
- ❌ **No puede crear ni eliminar**
- ❌ **Acceso restringido en Usuarios**

### **👤 empleado2**
- ✅ **Acceso limitado** a Nómina y Reportes
- ✅ **Solo edición** en módulos permitidos
- ❌ **No tiene acceso a otros módulos**

### **👤 supervisor**
- ✅ **Gestión de usuarios**: solo edición
- ✅ **Acceso a reportes**
- ❌ **No puede crear ni eliminar usuarios**

### **👤 gerente**
- ✅ **Acceso amplio** a todos los módulos
- ✅ **Crear y editar** en todo
- ❌ **No puede eliminar** en ningún módulo

### **👤 demo**
- ✅ **Solo lectura** en todos los módulos
- ❌ **No puede crear, editar ni eliminar**

## 🧪 **Casos de Prueba**

### **✅ Pruebas de Acceso**
1. **Login exitoso**: `admin` / `Admin123!@#`
2. **Login fallido**: Contraseña incorrecta
3. **Usuario inactivo**: `empleado3` debe ser rechazado
4. **Rate limiting**: 5 intentos fallidos = bloqueo temporal

### **✅ Pruebas de Permisos**
1. **admin**: Puede crear, editar, eliminar usuarios
2. **jadmin**: Puede crear y editar, pero no eliminar usuarios
3. **empleado1**: Solo puede ver y editar su propio perfil
4. **demo**: Solo puede ver todo, sin modificar nada

### **✅ Pruebas de Módulos**
1. **Contadores**: Solo ven módulos financieros
2. **empleado2**: Solo ve Nómina y Reportes
3. **admin**: Ve todos los módulos

### **✅ Pruebas de Auditoría**
1. **Registro de acciones**: Todas las acciones se registran
2. **Intentos fallidos**: Se registran intentos de login fallidos
3. **Cambios**: Se registran antes y después de modificaciones

## 🛠️ **Seeders Disponibles**

### **📁 Seeders Principales**
- `V2DatabaseSeeder`: Ejecuta todos los seeders de Fase V2
- `UsuarioSeeder`: Crea usuarios de prueba
- `EmpleadoSeeder`: Crea empleados de prueba
- `UsuarioRolSeeder`: Asigna roles por módulo
- `AuditoriaSeeder`: Crea registros de auditoría

### **📁 Seeders de Dependencias**
- `RolSeeder`: Roles del sistema (ADMIN, CONTADOR, EMPLEADO)
- `ModuloSeeder`: Módulos del sistema
- `MenuItemSeeder: Items de menú por módulo`

## 🔧 **Ejecución Individual**

### **Ejecutar un seeder específico**
```bash
php artisan db:seed --class=UsuarioSeeder
php artisan db:seed --class=UsuarioRolSeeder
php artisan db:seed --class=AuditoriaSeeder
```

### **Ejecutar con opciones avanzadas**
```bash
php artisan db:seed
# Seleccionar opción 4: "Seeders individuales (Avanzado)"
# Luego ingresar números separados por coma
# Ejemplo: 17,19,20 (UsuarioSeeder, UsuarioRolSeeder, AuditoriaSeeder)
```

## 📝 **Notas Importantes**

### **⚠️ Seguridad**
- **Contraseñas**: Solo para desarrollo
- **Producción**: Usar contraseñas seguras
- **Usuarios inactivos**: `empleado3` para pruebas de rechazo

### **🔍 Depuración**
- **Logs**: Revisar logs para auditoría
- **Permisos**: Verificar asignaciones en tabla `usuario_rol`
- **Estados**: Verificar campo `activo` en usuarios

### **🔄 Reinicio**
```bash
# Limpiar base de datos y volver a seedear
php artisan migrate:fresh --seed
```

## 📞 **Soporte**

### **🐛 Problemas Comunes**
1. **Error de claves foráneas**: Ejecutar en orden correcto
2. **Usuarios no creados**: Verificar que roles existan primero
3. **Permisos no funcionan**: Verificar asignaciones en `usuario_rol`

### **📋 Verificación**
```bash
# Ver usuarios creados
php artisan tinker
>>> App\Models\Usuario::count();

# Ver asignaciones de roles
>>> App\Models\UsuarioRol::count();

# Ver registros de auditoría
>>> App\Models\Auditoria::count();
```

---

## ✅ **Resumen**

Los seeders de Fase V2 proporcionan un entorno completo de prueba para el sistema de gestión de usuarios y roles por módulo. Incluyen:

- ✅ **10 usuarios** con diferentes perfiles de permisos
- ✅ **Asignaciones granulares** por módulo y acción
- ✅ **Datos de auditoría** para pruebas de logging
- ✅ **Casos de prueba** para validación de seguridad
- ✅ **Documentación completa** para facilitar el testing

**El sistema está listo para pruebas completas de todas las funcionalidades del módulo de usuarios!** 🚀
