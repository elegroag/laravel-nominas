# ProjectPlanner v5.0 - COMFACA Nóminas

## Estado General del Proyecto

**Progreso**: 70% (7/10 tareas completadas en v4.0) + 12/13 tareas en v5.0
**Última Actualización**: 2026-03-14

- **Last Update**: 2026-03-14
- **Version**: 5.0
- **Modules**: 4 Módulos completados + 1 Módulo nuevo (Conceptos y Novedades)
- **Status**: 🚀 IN PROGRESS (7/10 Tasks Completed v4.0 - 70% | 12/13 Tasks v5.0 - 92%)

## Project Context

### **Overview**

Desarrollo del módulo de Conceptos y Novedades para el sistema COMFACA Nóminas. Este módulo permitirá administrar los conceptos de nómina (devengados y deducciones), tipos de novedades, y la gestión de novedades de los empleados durante los períodos de liquidación.

### **Technology Stack**

- **Backend**: Laravel 11 con PHP 8.4
- **Frontend**: Vue 3 con Composition API y TypeScript
- **Database**: PostgreSQL
- **Styling**: TailwindCSS
- **Routing**: Inertia.js SPA
- **Architecture**: MVC con Repository y Service Layers

**🚨 NOTA IMPORTANTE**: El sistema está diseñado para funcionar **SIN modo API**. Todas las funcionalidades se implementarán a través de rutas web con Inertia.js para renderizado de vistas y respuestas JSON para llamadas AJAX desde el frontend. No se crearán controladores API separados ni rutas API dedicadas.

**✅ ACTUALIZACIÓN IMPORTANTE**: Se ha consolidado toda la funcionalidad API en los controladores principales:

- **ConceptoController**: Ahora maneja web + AJAX (eliminado ConceptoApiController)
- **EmpleadoController**: Ahora maneja web + AJAX (eliminado EmpleadoApiController)
- **Rutas unificadas**: Todas las rutas ahora son web con respuestas duales (Inertia/JSON)

### **Module Structure**

El módulo de Conceptos y Novedades se compone de:

1. **Concepto**: Catálogo maestro de conceptos de nómina
2. **ConceptoEmpresa**: Configuración específica por empresa
3. **TipoNovedad**: Catálogo de tipos de novedades
4. **Novedad**: Registro de novedades de empleados

---

## Progreso Anterior (v4.0 - Completado)

### ✅ Módulos Completados (7/10 tareas - 70%)

1. **Empleados**: Modelo, Controlador y 4 vistas CRUD
2. **Contratos**: Modelo, Controlador y 4 vistas CRUD
3. **BancoEmpleado**: Modelo, Controlador y 4 vistas CRUD
4. **Frontend**: 12 vistas completas con Vue 3 + TypeScript

### 📁 Archivos Creados en v4.0

- `app/Models/Empleado.php`, `Contrato.php`, `BancoEmpleado.php`
- `app/Http/Controllers/EmpleadoController.php`, `ContratoController.php`, `BancoEmpleadoController.php`
- 12 vistas Vue en `resources/js/Pages/` (Empleados, Contratos, BancosEmpleado)

---

## Pending Tasks (v5.0 - Conceptos y Novedades)

### Módulo 6: Conceptos y Novedades

### [TASK-027] ✅ Crear Modelo Concepto

**Description**: Implementar el modelo Concepto con relaciones y lógica de negocio.

**Steps**:

1. ✅ Crear modelo Concepto con atributos fillable
2. ✅ Implementar relaciones con concepto_empresa y tipo_novedad
3. ✅ Agregar scopes para filtrado por naturaleza, tipo, estado
4. ✅ Implementar accesors para formato y estado
5. ✅ Agregar métodos para cálculo y validación
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/Concepto.php`
   **Features**: Modelo completo con relaciones, scopes, accesors, métodos de cálculo y validación

### [TASK-028] ✅ Crear Modelo ConceptoEmpresa

**Description**: Implementar el modelo ConceptoEmpresa para configuraciones específicas por empresa.

**Steps**:

1. ✅ Crear modelo ConceptoEmpresa con atributos fillable
2. ✅ Implementar relaciones con concepto y empresa
3. ✅ Agregar scopes para filtrado por empresa y concepto
4. ✅ Implementar accesors para valores y estado
5. ✅ Agregar métodos para cálculo de valores específicos
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/ConceptoEmpresa.php`
   **Features**: Modelo con relaciones, scopes, accesors, métodos para valor fijo y fórmulas

### [TASK-029] ✅ Crear Modelo TipoNovedad

**Description**: Implementar el modelo TipoNovedad con relaciones y categorías.

**Steps**:

1. ✅ Crear modelo TipoNovedad con atributos fillable
2. ✅ Implementar relaciones con concepto y novedad
3. ✅ Agregar scopes para filtrado por categoría y estado
4. ✅ Implementar accesors para categorías y estado
5. ✅ Agregar métodos para validación de reglas
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/TipoNovedad.php`
   **Features**: Modelo con categorías, scopes, accesors, métodos de validación y cálculo

### [TASK-030] ✅ Crear Modelo Novedad

**Description**: Implementar el modelo Novedad con relaciones y lógica de negocio.

**Steps**:

1. ✅ Crear modelo Novedad con atributos fillable
2. ✅ Implementar relaciones con contrato, periodo, tipo_novedad
3. ✅ Agregar scopes para filtrado por estado, período, empleado
4. ✅ Implementar accesors para cálculos y estado
5. ✅ Agregar métodos para validación y procesamiento
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**: `app/Models/Novedad.php`
   **Features**: Modelo completo con relaciones, scopes, accesors, cálculo de horas extras y gestión de estados

### Módulo 7: Controladores de Conceptos y Novedades

### [TASK-031] ✅ Crear ConceptoController

**Description**: Implementar el controlador para gestión de conceptos de nómina.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de datos de conceptos
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `app/Http/Controllers/ConceptoController.php`
    - `app/Http/Requests/ConceptoRequest.php`
      **Features**: CRUD completo, filtros avanzados, validaciones robustas, API endpoints, validación de fórmulas, estadísticas en tiempo real

### [TASK-032] ✅ Crear ConceptoEmpresaController

**Description**: Implementar el controlador para gestión de conceptos por empresa.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de configuraciones específicas
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado por empresa
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `app/Http/Controllers/ConceptoEmpresaController.php`
    - `app/Http/Requests/ConceptoEmpresaRequest.php`
      **Features**: CRUD completo, filtros avanzados, validaciones robustas, API endpoints, configuración masiva, validación de fórmulas, estadísticas por empresa y concepto

### [TASK-033] ✅ Crear TipoNovedadController

**Description**: Implementar el controlador para gestión de tipos de novedades.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de tipos y categorías
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `app/Http/Controllers/TipoNovedadController.php`
    - `app/Http/Requests/TipoNovedadRequest.php`
      **Features**: CRUD completo, filtros por categoría, validaciones específicas por categoría, API endpoints, sugerencias de conceptos, estadísticas por categoría, verificación de eliminación

### [TASK-034] ✅ Crear NovedadController

**Description**: Implementar el controlador para gestión de novedades de empleados.

**Steps**:

1. ✅ Crear controlador con métodos CRUD básicos
2. ✅ Implementar validaciones de datos de novedades
3. ✅ Agregar manejo de errores y excepciones
4. ✅ Implementar búsqueda y filtrado
5. ✅ Agregar endpoints API para consumo frontend
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `app/Http/Controllers/NovedadController.php`
    - `app/Http/Requests/NovedadRequest.php`
      **Features**: CRUD completo, gestión de estados (pendiente/aprobado/rechazado), cálculo automático de horas extras, validaciones de fechas y períodos, API endpoints, estadísticas detalladas, aprobación y rechazo con motivos

### Módulo 8: Frontend y Vistas de Conceptos y Novedades

### [TASK-035] ✅ Crear Vistas de Conceptos

**Description**: Desarrollar las vistas frontend para gestión de conceptos de nómina.

**Steps**:

1. ✅ Crear vistas Index.vue para Concepto y ConceptoEmpresa
2. ✅ Crear vistas Create.vue para Concepto y ConceptoEmpresa
3. ✅ Crear vistas Edit.vue para Concepto y ConceptoEmpresa
4. ✅ Crear vistas Show.vue para Concepto y ConceptoEmpresa
5. ✅ Implementar validaciones frontend y componentes reutilizables
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `resources/js/Pages/Conceptos/Index.vue`
    - `resources/js/Pages/Conceptos/Create.vue`
    - `resources/js/Pages/Conceptos/Show.vue`
    - `resources/js/Pages/Conceptos/Edit.vue`
    - `resources/js/Pages/ConceptosEmpresa/Index.vue`
    - `resources/js/Pages/ConceptosEmpresa/Create.vue`
    - `resources/js/Pages/ConceptosEmpresa/Show.vue`
    - `resources/js/Pages/ConceptosEmpresa/Edit.vue`
      **Features**: 8 vistas completas con estadísticas, filtros, validaciones, tabs interactivos, vista previa dinámica, detección de cambios, diseño responsivo y consistente

### [TASK-036] ✅ Crear Vistas de Novedades

**Description**: Desarrollar las vistas frontend para gestión de novedades.

**Steps**:

1. ✅ Crear vistas Index.vue para TipoNovedad y Novedad
2. ✅ Crear vistas Create.vue para TipoNovedad y Novedad
3. ✅ Crear vistas Edit.vue para TipoNovedad y Novedad
4. ✅ Crear vistas Show.vue para TipoNovedad y Novedad
5. ✅ Implementar validaciones frontend y componentes reutilizables
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `resources/js/Pages/TiposNovedad/Index.vue`
    - `resources/js/Pages/TiposNovedad/Create.vue`
    - `resources/js/Pages/TiposNovedad/Show.vue`
    - `resources/js/Pages/TiposNovedad/Edit.vue`
    - `resources/js/Pages/Novedades/Index.vue`
    - `resources/js/Pages/Novedades/Create.vue`
    - `resources/js/Pages/Novedades/Show.vue`
    - `resources/js/Pages/Novedades/Edit.vue`
      **Features**: 8 vistas completas con estadísticas, filtros, acciones de aprobación/rechazo, cálculos automáticos, validaciones específicas, tabs interactivos, vista previa dinámica, detección de cambios, diseño responsivo y consistente

### Módulo 9: Validaciones y Reglas de Negocio

### [TASK-037] ✅ Implementar Validaciones y Reglas de Negocio

**Description**: Agregar validaciones complejas y reglas de negocio específicas para conceptos y novedades.

**Steps**:

1. ✅ Crear FormRequest para validación de todos los modelos
2. ✅ Implementar validación de datos de conceptos (fórmulas, naturaleza)
3. ✅ Agregar validación de fechas de novedades y períodos
4. ✅ Implementar reglas de unicidad y relaciones
5. ✅ Agregar validación de cálculos y fórmulas
   **Status**: ✅ Completed
   **Completion Date**: 2026-03-14
   **Files Created**:
    - `app/Rules/Business/ValidacionesReglasNegocio.php`
    - `app/Services/Business/BusinessServices.php`
    - `app/Http/Middleware/ValidacionesBusinessMiddleware.php`
    - `app/Observers/BusinessObservers.php`
    - `app/Providers/BusinessValidationServiceProvider.php`
    - Enhanced: `app/Http/Requests/ConceptoRequest.php`
    - Enhanced: `app/Http/Requests/NovedadRequest.php`
      **Features**: Validaciones robustas de fórmulas, reglas de negocio complejas, observers automáticos, middleware de validación, servicios de cálculo, validaciones de unicidad, límites y restricciones específicas

### Módulo 10: Rutas y Middleware

### [TASK-038] ✅ Configurar Rutas y Middleware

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
    - `routes/conceptos_novedades.php`
    - `routes/api_conceptos_novedades.php`
    - `app/Http/Controllers/Api/ConceptoApiController.php`
    - `app/Http/Middleware/ApiMiddleware.php`
    - Enhanced: `bootstrap/app.php`
      **Features**: Sistema completo de rutas web y API, middleware de protección, controladores API RESTful, gestión de permisos por rol, rate limiting, validación de seguridad, logging de solicitudes, integración con sistema principal

### Módulo 11: Funcionalidades Avanzadas

### [TASK-039] Implementar Funcionalidades Avanzadas

**Description**: Agregar funcionalidades avanzadas como estadísticas, análisis y optimizaciones.

**Steps**:

1. Implementar estadísticas de conceptos y novedades
2. Agregar análisis de datos laborales
3. Crear vistas detalladas con tabs
4. Implementar detección de cambios y advertencias
5. Agregar optimizaciones de rendimiento
   **Status**: Pending

---

## Development Notes

### **Database Schema - Conceptos y Novedades**

#### Tabla: concepto

```sql
CREATE TABLE concepto (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(30) UNIQUE NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    naturaleza VARCHAR(10) NOT NULL, -- DEVENGADO | DEDUCCION
    tipo VARCHAR(30) NOT NULL,
    formula TEXT,
    base_calculo VARCHAR(50),
    afecta_ibc BOOLEAN NOT NULL DEFAULT FALSE,
    afecta_retfuente BOOLEAN NOT NULL DEFAULT FALSE,
    orden_calculo SMALLINT NOT NULL DEFAULT 100,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_naturaleza CHECK (naturaleza IN ('DEVENGADO','DEDUCCION'))
);
```

#### Tabla: concepto_empresa

```sql
CREATE TABLE concepto_empresa (
    id SERIAL PRIMARY KEY,
    concepto_id INTEGER NOT NULL REFERENCES concepto(id),
    empresa_id INTEGER NOT NULL REFERENCES empresa(id),
    formula TEXT,
    valor_fijo NUMERIC(15,2),
    activo BOOLEAN NOT NULL DEFAULT TRUE
);
```

#### Tabla: tipo_novedad

```sql
CREATE TABLE tipo_novedad (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(30) UNIQUE NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    categoria VARCHAR(30) NOT NULL, -- HE | AUSENTISMO | VACACIONES...
    concepto_id INTEGER REFERENCES concepto(id),
    requiere_soporte BOOLEAN NOT NULL DEFAULT FALSE,
    descuenta_dias BOOLEAN NOT NULL DEFAULT FALSE
);
```

#### Tabla: novedad

```sql
CREATE TABLE novedad (
    id SERIAL PRIMARY KEY,
    contrato_id INTEGER NOT NULL REFERENCES contrato(id),
    periodo_id INTEGER NOT NULL REFERENCES periodo_nomina(id),
    tipo_novedad_id INTEGER NOT NULL REFERENCES tipo_novedad(id),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    cantidad NUMERIC(10,4),
    valor_manual NUMERIC(15,2),
    estado VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    observacion TEXT,
    created_by INTEGER NOT NULL, -- FK a usuario
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### **Key Features to Implement**

1. **Gestión de Conceptos**: CRUD completo para conceptos de nómina
2. **Configuración por Empresa**: Valores específicos por empresa
3. **Tipos de Novedades**: Categorización y reglas de negocio
4. **Registro de Novedades**: Gestión de novedades de empleados
5. **Fórmulas y Cálculos**: Motor de cálculo configurable
6. **Estados y Flujos**: Estados de novedades y aprobación
7. **Validaciones**: Reglas de negocio específicas
8. **Reportes**: Estadísticas y análisis de datos

### **Development Priorities**

1. **Phase 1**: Modelos y relaciones básicas
2. **Phase 2**: Controladores CRUD básicos
3. **Phase 3**: Vistas frontend completas
4. **Phase 4**: Validaciones y reglas de negocio
5. **Phase 5**: Funcionalidades avanzadas

---

## Next Steps

Para comenzar con el desarrollo del módulo de Conceptos y Novedades:

1. **TASK-027**: Crear Modelo Concepto
2. **TASK-028**: Crear Modelo ConceptoEmpresa
3. **TASK-029**: Crear Modelo TipoNovedad
4. **TASK-030**: Crear Modelo Novedad

**¿Por cuál tarea quieres empezar?**
