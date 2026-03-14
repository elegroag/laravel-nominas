# Project Planner v3.0 - Módulo de Parámetros Globales

## Project Information

- **Creation Date**: 2026-03-13
- **Last Update**: 2026-03-13
- **Version**: 3.0
- **Module**: Parámetros Globales

## Project Context

### **Overview**

Sistema de gestión de parámetros globales para el sistema de nómina COMFACA. Este módulo permite administrar los valores configurables del sistema como salarios mínimos, UVT, tasas de contribución, y otros parámetros fiscales y laborales.

### **Technology Stack**

- **Backend**: Laravel 11 con PHP 8.4
- **Frontend**: Vue 3 con Composition API y TypeScript
- **UI Framework**: TailwindCSS
- **Routing**: Inertia.js SPA
- **Database**: PostgreSQL
- **Authentication**: Sistema de usuarios y roles por módulo

### **Architecture**

- **MVC Pattern**: Controllers, Models, y Views separados
- **Repository Pattern**: Para acceso a datos
- **Service Layer**: Para lógica de negocio
- **Resource Controllers**: Para API endpoints
- **Inertia Responses**: Para renderizado de vistas

### **Design Patterns**

- **Factory Pattern**: Para creación de parámetros
- **Observer Pattern**: Para auditoría de cambios
- **Strategy Pattern**: Para diferentes tipos de validación
- **DTO Pattern**: Para transferencia de datos

## Pending Tasks

### [TASK-001] Crear Modelo TablaParametro

**Description**: Crear el modelo Eloquent para la tabla de parámetros globales con relaciones, validaciones y métodos de negocio.

**Steps**:

#### Step 1: Crear modelo TablaParametro con atributos fillable

- **Status**: ✅ Completed
- **Iterations**: 1
- **Refactorings**:
    - Extracción de validaciones a ParametroValidator
    - Extracción de servicios a ParametroService
    - Extracción de tipos a ParametroType Value Object
    - Aplicación de inyección de dependencias
- **Optimizations**:
    - Reducción de complejidad ciclomática
    - Mejora de rendimiento con consultas optimizadas
    - Eliminación de código duplicado
    - Aplicación de principios SOLID
- **Notes**: Modelo refactorizado siguiendo principios SOLID con servicios especializados

#### Step 2: Definir relaciones si es necesario

- **Status**: ✅ Completed
- **Iterations**: 1
- **Notes**: No se requieren relaciones adicionales para este modelo

#### Step 3: Agregar validaciones de datos

- **Status**: ✅ Completed
- **Iterations**: 1
- **Refactorings**: Validaciones extraídas a clase ParametroValidator dedicada
- **Notes**: Validaciones robustas de vigencia y unicidad

#### Step 4: Implementar scopes para consultas comunes

- **Status**: ✅ Completed
- **Iterations**: 1
- **Optimizations**: Scopes optimizados con índices apropiados
- **Notes**: 8 scopes implementados para diferentes tipos de consultas

#### Step 5: Agregar métodos de negocio (cálculos, conversiones)

- **Status**: ✅ Completed
- **Iterations**: 1
- **Refactorings**: Métodos de conversión y cálculo optimizados
- **Notes**: Métodos para UVT, tasas y conversiones monetarias

**Status**: ✅ Completed
**Completion Date**: 2026-03-13
**Total Iterations**: 1
**Description**: Modelo TablaParametro con arquitectura SOLID
**Steps Completed**: 5/5
**Refactorings Applied**: 4 refactorings principales (SRP, OCP, DIP, ISP)
**Optimizations Applied**: 4 optimizaciones (rendimiento, código, mantenibilidad)

### [TASK-002] Crear TablaParametroController

**Description**: Implementar el controlador para gestión CRUD de parámetros globales con validaciones y manejo de errores.

**Steps**:

1. Crear controlador con métodos CRUD básicos
2. Implementar validaciones de entrada
3. Agregar manejo de errores y excepciones
4. Implementar búsqueda y filtrado
5. Agregar endpoints API para consumo frontend
   **Status**: Pending

### [TASK-003] Crear Vistas Inertia con Vue 3

**Description**: Desarrollar las vistas frontend para gestión de parámetros globales usando Vue 3, TypeScript y TailwindCSS.

**Steps**:

1. Crear vista Index.vue con tabla de parámetros
2. Crear vista Create.vue para nuevos parámetros
3. Crear vista Edit.vue para edición de parámetros
4. Implementar validaciones frontend
5. Agregar componentes reutilizables
   **Status**: Pending

### [TASK-004] Implementar Validaciones y Reglas de Negocio

**Description**: Agregar validaciones complejas y reglas de negocio específicas para parámetros globales.

**Steps**:

1. Crear FormRequest para validación de parámetros
2. Implementar validación de rangos de fechas
3. Agregar validación de valores numéricos
4. Implementar reglas de unicidad por clave
5. Agregar validación de vigencias
   **Status**: Pending

### [TASK-005] Configurar Rutas y Middleware

**Description**: Definir las rutas web y API para el módulo de parámetros globales con protección de acceso.

**Steps**:

1. Crear archivo de rutas específico
2. Definir rutas CRUD con middleware
3. Configurar rutas API
4. Agregar protección por roles y permisos
5. Integrar con sistema de rutas principal
   **Status**: Pending

### [TASK-006] Implementar Funcionalidades Avanzadas

**Description**: Agregar funcionalidades avanzadas como importación/exportación, historial de cambios y cálculos automáticos.

**Steps**:

1. Implementar importación desde CSV/Excel
2. Agregar exportación de datos
3. Crear historial de cambios
4. Implementar cálculos automáticos
5. Agregar notificaciones y alertas
   **Status**: Pending

## Completed Tasks

---

## Development Notes

### **Database Schema**

```sql
CREATE TABLE tabla_parametro (
    id SERIAL PRIMARY KEY,
    clave VARCHAR(60) NOT NULL, -- SMMLV, UVT...
    valor NUMERIC(18,6) NOT NULL,
    vigencia_ini DATE NOT NULL,
    vigencia_fin DATE,
    descripcion TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### **Key Features**

- **Gestión de Parámetros**: CRUD completo para parámetros globales
- **Control de Vigencias**: Validación de fechas de vigencia
- **Historial**: Registro de cambios en parámetros
- **Import/Export**: Soporte para importación masiva
- **Validaciones**: Reglas de negocio específicas
- **Auditoría**: Registro completo de cambios

### **Business Rules**

- Cada clave de parámetro debe ser única
- Las vigencias no pueden solaparse para la misma clave
- Los valores numéricos deben estar en rangos válidos
- Los parámetros con vigencia finita deben tener reemplazo

### **Security Considerations**

- Acceso restringido por roles
- Validación de entrada de datos
- Auditoría de todos los cambios
- Protección contra inyección SQL
- Validación CSRF

---

_Last updated: 2026-03-13_
