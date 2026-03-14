# ProjectPlanner v4.0 - COMFACA Nóminas

## Estado General del Proyecto

**Progreso**: 80% (8/10 tareas completadas)
**Última Actualización**: 2026-03-14

- **Last Update**: 2026-03-14
- **Version**: 4.0
- **Modules**: 3 Módulos (Empleados, Contratos, Banco Empleado)
- **Status**: 🚀 IN PROGRESS (8/10 Tasks Completed - 80%)

## Project Context

### **Overview**

Desarrollo del módulo de gestión de empleados y contratos para el sistema COMFACA Nóminas. Este módulo permitirá administrar la información personal de empleados, gestión de contratos laborales, y configuración bancaria para pagos.

### **Technology Stack**

- **Backend**: Laravel 11 con PHP 8.4
- **Frontend**: Vue 3 con Composition API y TypeScript
- **UI Framework**: TailwindCSS
- **Routing**: Inertia.js SPA
- **Database**: PostgreSQL
- **Authentication**: Sistema de usuarios y roles por módulo

### **Architecture**

- **MVC Pattern**: Controllers, Models, y Views separados
- **🚨 NOTA IMPORTANTE**: El sistema está diseñado para funcionar **SIN modo API**. Todas las funcionalidades se implementarán a través de rutas web con Inertia.js para renderizado de vistas y respuestas JSON para llamadas AJAX desde el frontend. No se crearán controladores API separados ni rutas API dedicadas.
- **Repository Pattern**: Para acceso a datos
- **Service Layer**: Para lógica de negocio
- **Inertia Responses**: Para renderizado de vistas y respuestas JSON AJAX

### **Design Patterns**

- **Factory Pattern**: Para creación de entidades
- **Observer Pattern**: Para auditoría de cambios
- **Strategy Pattern**: Para diferentes tipos de validación
- **DTO Pattern**: Para transferencia de datos

## Módulos del Sistema

### **Módulo 1: Empleado**

Gestión de información personal y datos básicos de empleados.

**Features**:

- CRUD de empleados
- Información personal (nombres, apellidos, identificación)
- Datos de contacto (teléfono, email, dirección)
- Información laboral (fecha ingreso, estado)
- Validaciones de datos personales
- Búsqueda y filtrado avanzado

### **Módulo 2: Contrato**

Gestión de contratos laborales y relaciones con empleados.

**Features**:

- CRUD de contratos
- Asignación a empleados y empresas
- Configuración de tipo de contrato y cargo
- Gestión de fechas de contrato
- Estados de contrato (ACTIVO, INACTIVO, TERMINADO)
- Validaciones de fechas y relaciones

### **Módulo 3: Banco Empleado**

Configuración bancaria para pagos y nóminas.

**Features**:

- CRUD de cuentas bancarias
- Asignación a empleados
- Configuración de tipo de cuenta y banco
- Validación de datos bancarios
- Gestión de cuentas activas/inactivas
- Soporte para múltiples cuentas por empleado

## Completed Tasks

### Módulo 1: Empleado

### [TASK-017] ✅ Crear Modelo Empleado

**Description**: Crear el modelo Eloquent para gestión de empleados.

**Steps**:

1. ✅ Crear modelo Empleado con atributos fillable
2. ✅ Definir relaciones con empresa, centro_costo, cargo
3. ✅ Agregar validaciones de datos personales
4. ✅ Implementar scopes para consultas comunes
5. ✅ Agregar métodos de negocio (cálculos, conversiones)
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/Empleado.php`
   **Features**: Datos personales, relaciones, scopes, accessors, métodos de negocio

### Módulo 2: Contrato

### [TASK-019] ✅ Crear Modelo Contrato

**Description**: Crear el modelo Eloquent para gestión de contratos laborales.

**Steps**:

1. ✅ Crear modelo Contrato con atributos fillable
2. ✅ Definir relaciones con empleado, empresa, cargo, tipo_contrato
3. ✅ Agregar validaciones de fechas y estados
4. ✅ Implementar scopes para consultas por estado
5. ✅ Agregar métodos de control de vigencia
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/Contrato.php`
   **Features**: Relaciones, estados, tipos de salario, validaciones de fechas

### Módulo 3: Banco Empleado

### [TASK-021] ✅ Crear Modelo BancoEmpleado

**Description**: Crear el modelo Eloquent para gestión de cuentas bancarias de empleados.

**Steps**:

1. ✅ Crear modelo BancoEmpleado con atributos fillable
2. ✅ Definir relación con empleado
3. ✅ Agregar validaciones de datos bancarios
4. ✅ Implementar scopes para cuentas activas
5. ✅ Agregar métodos de negocio para pagos
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/BancoEmpleado.php`
   **Features**: Relaciones, tipos de cuenta, cuentas principales, scopes de consulta

### Módulo 1: Empleado

### [TASK-018] ✅ Crear EmpleadoController

**Description**: Implementar el controlador para gestión CRUD de empleados.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de datos personales
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado avanzado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Http/Controllers/EmpleadoController.php`
   **Features**: CRUD completo, filtros avanzados, API endpoints, validaciones robustas

### Módulo 2: Contrato

### [TASK-020] ✅ Crear ContratoController

**Description**: Implementar el controlador para gestión de contratos.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de fechas y relaciones
3. ✅ Agregar manejo de cambios de estado
4. ✅ Implementar búsqueda y filtrado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Http/Controllers/ContratoController.php`
   **Features**: CRUD completo, gestión de estados, filtros avanzados, API endpoints, estadísticas

### Módulo 3: Banco Empleado

### [TASK-022] ✅ Crear BancoEmpleadoController

**Description**: Implementar el controlador para gestión de cuentas bancarias.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de datos bancarios
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Http/Controllers/BancoEmpleadoController.php`
   **Features**: CRUD completo, gestión de cuentas principales, enmascaramiento de datos, API endpoints

### Módulo 4: Frontend y Vistas

### [TASK-023] ✅ Crear Vistas Inertia con Vue 3

**Description**: Desarrollar las vistas frontend para gestión de empleados, contratos y cuentas bancarias.

**Steps**:

1. ✅ Crear vistas Index.vue para todos los módulos
2. ✅ Crear vistas Create.vue para todos los módulos
3. ✅ Crear vistas Edit.vue para todos los módulos
4. ✅ Crear vistas Show.vue para todos los módulos
5. ✅ Implementar validaciones frontend y componentes reutilizables
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `resources/js/Pages/Empleados/Index.vue`
    - `resources/js/Pages/Empleados/Create.vue`
    - `resources/js/Pages/Empleados/Show.vue`
    - `resources/js/Pages/Empleados/Edit.vue`
    - `resources/js/Pages/Contratos/Index.vue`
    - `resources/js/Pages/Contratos/Create.vue`
    - `resources/js/Pages/Contratos/Show.vue`
    - `resources/js/Pages/Contratos/Edit.vue`
    - `resources/js/Pages/BancosEmpleado/Index.vue`
    - `resources/js/Pages/BancosEmpleado/Create.vue`
    - `resources/js/Pages/BancosEmpleado/Show.vue`
    - `resources/js/Pages/BancosEmpleado/Edit.vue`
      **Features**: Interfaz completa para empleados, contratos y cuentas bancarias, filtros avanzados, validaciones frontend, tabs interactivos, estadísticas en tiempo real, enmascaramiento de datos sensibles

## Pending Tasks

### Módulo 5: Validaciones y Reglas de Negocio

### [TASK-024] Implementar Validaciones y Reglas de Negocio

**Description**: Agregar validaciones complejas y reglas de negocio específicas para empleados y contratos.

**Steps**:

1. Crear FormRequest para validación de todos los modelos
2. Implementar validación de datos personales (cédulas, nombres)
3. Agregar validación de fechas de contrato y vigencias
4. Implementar reglas de unicidad y relaciones
5. Agregar validación de datos bancarios y cuentas
   **Status**: Pending

### Módulo 6: Rutas y Middleware

### [TASK-025] ✅ Configurar Rutas y Middleware

**Description**: Definir las rutas web y API para todos los módulos con protección de acceso.

**Steps**:

1. ✅ Configurar rutas web para todos los módulos
2. ✅ Definir rutas CRUD con middleware
3. ✅ Configurar rutas API para consumo frontend
4. ✅ Agregar protección por roles y permisos
5. ✅ Integrar con sistema de rutas principal
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `routes/modulos_principales.php`
    - `routes/api_modulos_principales.php`
    - `app/Http/Controllers/Api/EmpleadoApiController.php`
      **Features**: Sistema completo de rutas web y API para módulos principales, controladores API RESTful, middleware de protección, búsqueda avanzada, estadísticas, exportación, acciones masivas, integración con sistema principal

### Módulo 7: Funcionalidades Avanzadas

### [TASK-026] Implementar Funcionalidades Avanzadas

**Description**: Agregar funcionalidades avanzadas como estadísticas, análisis y optimizaciones.

**Steps**:

1. Implementar estadísticas de empleados y contratos
2. Agregar análisis de datos laborales
3. Crear vistas detalladas con tabs
4. Implementar detección de cambios y advertencias
5. Agregar optimizaciones de rendimiento
   **Status**: Pending

## Development Notes

### **Database Schema**

#### Módulo 1: Empleado

```sql
CREATE TABLE empleado (
    id SERIAL PRIMARY KEY,
    empresa_id INTEGER NOT NULL REFERENCES empresa(id),
    centro_costo_id INTEGER REFERENCES centro_costo(id),
    cargo_id INTEGER REFERENCES cargo(id),
    primer_nombre VARCHAR(50) NOT NULL,
    segundo_nombre VARCHAR(50),
    primer_apellido VARCHAR(50) NOT NULL,
    segundo_apellido VARCHAR(50),
    tipo_identificacion VARCHAR(10) NOT NULL, -- CC, CE, TI, PP
    numero_identificacion VARCHAR(20) UNIQUE NOT NULL,
    fecha_nacimiento DATE,
    genero CHAR(1), -- M, F, O
    estado_civil VARCHAR(10), -- SOLTERO, CASADO, DIVORCIADO, VIUDO, UNION_LIBRE
    direccion TEXT,
    telefono VARCHAR(20),
    celular VARCHAR(20),
    email VARCHAR(100),
    fecha_ingreso DATE NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO', -- ACTIVO, INACTIVO, RETIRADO
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

#### Módulo 2: Contrato

```sql
CREATE TABLE contrato (
    id SERIAL PRIMARY KEY,
    empleado_id INTEGER NOT NULL REFERENCES empleado(id),
    empresa_id INTEGER NOT NULL REFERENCES empresa(id),
    tipo_contrato_id INTEGER NOT NULL REFERENCES tipo_contrato(id),
    cargo_id INTEGER NOT NULL REFERENCES cargo(id),
    centro_costo_id INTEGER REFERENCES centro_costo(id),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE, -- NULL para término indefinido
    salario NUMERIC(12,2) NOT NULL,
    estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO', -- ACTIVO, INACTIVO, TERMINADO, SUSPENDIDO
    motivo_terminacion TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

#### Módulo 3: Banco Empleado

```sql
CREATE TABLE banco_empleado (
    id SERIAL PRIMARY KEY,
    empleado_id INTEGER NOT NULL REFERENCES empleado(id),
    banco VARCHAR(100) NOT NULL,
    tipo_cuenta VARCHAR(20) NOT NULL, -- AHORROS, CORRIENTE
    numero_cuenta VARCHAR(30) NOT NULL,
    titular_cuenta VARCHAR(200),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    principal BOOLEAN NOT NULL DEFAULT FALSE, -- Cuenta principal para pagos
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### **Key Features**

- **Gestión de Empleados**: CRUD completo con información personal y laboral
- **Gestión de Contratos**: Control de contratos laborales con vigencias
- **Configuración Bancaria**: Gestión de cuentas para pagos de nómina
- **Validaciones Robustas**: Datos personales, fechas, relaciones
- **Estadísticas Laborales**: Análisis de empleados y contratos
- **Historial**: Registro de cambios en todas las entidades
- **Búsqueda Avanzada**: Filtros múltiples y búsqueda por diferentes criterios
- **Auditoría**: Registro completo de cambios

### **Business Rules**

- Cada empleado debe tener identificación única
- Los contratos deben tener fechas válidas y no solapadas
- Un empleado solo puede tener un contrato activo a la vez
- Las cuentas bancarias deben ser únicas por empleado
- La cuenta bancaria principal se usa para pagos de nómina
- Los datos personales deben cumplir con validaciones de formato
- Las fechas de contrato deben ser consistentes con fechas de ingreso

### **Security Considerations**

- Acceso restringido por roles y módulos
- Validación de entrada de datos en todos los formularios
- Auditoría de todos los cambios críticos
- Protección contra inyección SQL
- Validación CSRF
- Encriptación de datos sensibles (números de cuenta)
- Cumplimiento con protección de datos personales

---

_Last updated: 2026-03-14 - Project v4.0 Started_
