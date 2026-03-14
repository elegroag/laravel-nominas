# Project Planner v2.0

## Project Information

- **Creation Date**: 2026-03-13
- **Last Update**: 2026-03-13
- **Project**: COMFACA Nóminas - Sistema de Nóminas Modular
- **Version**: 2.0

## Project Context

**Project Overview**: Sistema de nóminas para COMFACA desarrollado con Laravel 11, Inertia.js, Vue 3 y TypeScript. El sistema requiere una arquitectura modular que permita gestionar diferentes aspectos de la administración de nóminas.

**Technology Stack**:

- Backend: Laravel 11, PHP 8.4
- Frontend: Vue 3, TypeScript, Inertia.js
- Database: MySQL
- UI: Tailwind CSS
- Build Tool: Vite

**Architecture**: Arquitectura modular con separación de responsabilidades siguiendo principios SOLID. Cada módulo tendrá sus propios controladores, modelos, vistas y rutas. **El sistema NO usará modo API**, solo rutas web con Inertia para vistas y respuestas JSON para solicitudes AJAX.

**Design Patterns**: Repository Pattern, Service Layer, Factory Pattern

**🚨 NOTA IMPORTANTE**: El sistema está diseñado para funcionar **SIN modo API**. Todas las funcionalidades se implementarán a través de rutas web con Inertia.js para renderizado de vistas y respuestas JSON para llamadas AJAX desde el frontend. No se crearán controladores API separados ni rutas API dedicadas.

---

## [ID-TASK-002] Módulo de Gestión de Usuarios

**Description**: Crear el módulo de gestión de usuarios que permita administrar usuarios del sistema, asignación de roles por empresa y gestión de accesos.

**Status**: Pending

**Analysis**: ✅ Los modelos ya existen en el proyecto:

- **Usuario.php** - Modelo con autenticación y relaciones
- **UsuarioRol.php** - Modelo pivote para asignación de roles por empresa
- **Empleado.php** - Modelo con datos personales del empleado
- **Migraciones** - Tablas creadas en `2024_01_01_000006_create_seguridad_auditoria_tables.php`

**Database Schema**:

```sql
-- Tabla: usuario
CREATE TABLE usuario (
    id SERIAL PRIMARY KEY,
    empleado_id INTEGER REFERENCES empleado(id),
    username VARCHAR(80) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    ultimo_acceso TIMESTAMPTZ,
    rol_id INTEGER REFERENCES rol(id), -- Rol principal
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Tabla: usuario_rol (Asignación múltiple de roles por empresa)
CREATE TABLE usuario_rol (
    usuario_id INTEGER NOT NULL REFERENCES usuario(id),
    rol_id INTEGER NOT NULL REFERENCES rol(id),
    empresa_id INTEGER REFERENCES empresa(id),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    PRIMARY KEY (usuario_id, rol_id, empresa_id)
);
```

## Steps

### 1. ✅ Verificar Modelos Existentes - Completado

- **Usuario.php**: Modelo con autenticación Laravel, relaciones completas
- **UsuarioRol.php**: Modelo pivote con métodos de asignación por empresa
- **Empleado.php**: Modelo con datos personales del empleado
- **Relaciones**: usuario → empleado, usuario → roles, usuario → usuario_roles
- **Status**: Completed

### 2. ✅ Crear Controlador UserController - Completado

- Implementar CRUD completo (listar, crear, editar, eliminar) Inertia con Vue 3
- Validaciones de formularios (username, email, password)
- Gestión de estado (activo/inactivo)
- Integración con empleado existente
- Asignación de rol principal
- **Status**: Completed

### 3. ✅ Crear Controlador UsuarioRolController - Completado

- Implementar gestión de roles por módulo Inertia con Vue 3
- Asignación múltiple de roles a usuario por módulo
- Revocación de roles
- Vista de roles asignados por módulo
- Validaciones de integridad
- **Status**: Completed

### 4. Crear Vista de Usuarios (Vue) - Completado

- Listado de usuarios Inertia con Vue 3
- Formulario de creación/edición con selección de empleado
- Gestión de estado activo/inactivo
- Vista de roles asignados
- Búsqueda y filtros (por estado, rol, empresa)
- **Status**: Completed

### 5. ✅ Crear Vista de Asignación de Roles (Vue) - Completado

- Selección de usuario Inertia con Vue 3
- Asignación de roles por módulo con checkboxes
- Vista de roles asignados por módulo
- Gestión de permisos derivados
- **Status**: Completed

### 6. ✅ Implementar Middleware de Autenticación - Completado

- Verificar autenticación de usuarios
- Gestión de sesiones
- Control de acceso basado en estado activo
- Integración con roles y permisos
- **Status**: Completed

### 7. ✅ Implementar Perfil de Usuario - Completado

- Vista de perfil personal Inertia con Vue 3
- Edición de datos propios
- Cambio de contraseña
- Historial de accesos
- **Status**: Completed

### 8. ✅ Configurar Rutas del Módulo - Completado

- Definir rutas web para todas las vistas Inertia con Vue 3
- Configurar rutas API si es necesario
- Protección de rutas con middleware
- **Status**: Completed

### 9. ✅ Crear Seeders Iniciales - Completado

- Usuarios básicos (admin, demo)
- Asignaciones de roles iniciales
- Empresas de prueba
- **Status**: Completed

### 10. Pruebas y Validación

- Probar todo el CRUD Inertia con Vue 3
- Validar autenticación
- Probar asignaciones de roles
- Testing de seguridad
- **Status**: Pending

---

## Development Notes

- **Security**: Implementar validaciones de seguridad en todos los controladores
- **Authentication**: Usar sistema de autenticación Laravel con Fortify/Jetstream
- **Authorization**: Integrar con sistema de roles y permisos del módulo de parametrización
- **Multi-tenant**: Soportar asignación de roles por empresa
- **UI/UX**: Usar componentes consistentes con Tailwind CSS
- **Performance**: Optimizar consultas y usar eager loading donde sea necesario
- **TypeScript Integration**: Todas las vistas Vue usarán TypeScript
- **Modular Approach**: Cada modelo tendrá su propio controlador y vista

---

## Dependencies

- **Module 1**: Parametrización (Roles, Módulos, Menús) - ✅ Completed
- **Module 2**: Empresas - Requerido para asignación de roles por empresa
- **Module 3**: Empleados - Requerido para creación de usuarios

---

## Risk Assessment

- **High**: Integración con sistema de autenticación existente
- **Medium**: Gestión de roles por empresa (multi-tenant)
- **Low**: CRUD básico de usuarios

---

## Success Criteria

- [ ] CRUD completo de usuarios funcionando
- [ ] Asignación de roles por empresa funcionando
- [ ] Autenticación y autorización integradas
- [ ] Perfil de usuario funcional
- [ ] Seguridad implementada y validada
- [ ] Testing completo del módulo

---

## Timeline Estimation

- **Phase 1**: Controllers y vistas básicas (2-3 días)
- **Phase 2**: Gestión de roles y permisos (2 días)
- **Phase 3**: Autenticación y seguridad (2 días)
- **Phase 4**: Testing y validación (1 día)

**Total Estimated**: 7-8 días
