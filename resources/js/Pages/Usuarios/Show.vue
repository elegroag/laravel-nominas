<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Empleado {
    id: number;
    tipo_documento: string;
    numero_documento: string;
    nombre_completo: string;
    primer_nombre: string;
    segundo_nombre: string;
    primer_apellido: string;
    segundo_apellido: string;
    email: string;
    telefono: string;
    fecha_nacimiento: string;
    genero: string;
}

interface Rol {
    id: number;
    nombre: string;
    codigo: string;
    es_admin: boolean;
    es_contador: boolean;
    es_empleado: boolean;
}

interface Empresa {
    id: number;
    razon_social: string;
}

interface RolPorEmpresa {
    id: number;
    rol: Rol;
    empresa: Empresa;
    fecha_asignacion: string;
}

interface Auditoria {
    id: number;
    accion: string;
    entidad: string;
    entidad_id: number;
    ip_address: string;
    user_agent: string;
    created_at: string;
}

interface Usuario {
    id: number;
    username: string;
    email: string;
    activo: boolean;
    ultimo_acceso: string | null;
    empleado: Empleado | null;
    rol_principal: Rol | null;
    roles_por_empresa: RolPorEmpresa[];
    auditorias_recientes: Auditoria[];
    created_at: string;
    updated_at: string;
}

interface Props {
    usuario: Usuario;
}

const props = defineProps<Props>();

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const tieneEmpleado = computed(() => !!props.usuario.empleado);
const tieneRolesMultiples = computed(() => props.usuario.roles_por_empresa.length > 0);
const tieneAuditorias = computed(() => props.usuario.auditorias_recientes.length > 0);

// Helper functions
const getRolIcon = (rol: Rol) => {
    if (rol.es_admin) return '👑';
    if (rol.es_contador) return '🧮';
    if (rol.es_empleado) return '👤';
    return '👥';
};

const getRolBadgeClass = (rol: Rol) => {
    if (rol.es_admin) return 'bg-red-100 text-red-800';
    if (rol.es_contador) return 'bg-blue-100 text-blue-800';
    if (rol.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRolBadgeText = (rol: Rol) => {
    if (rol.es_admin) return 'Administrador';
    if (rol.es_contador) return 'Contador';
    if (rol.es_empleado) return 'Empleado';
    return 'General';
};

const getStatusBadgeClass = (activo: boolean) => {
    return activo 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

const getStatusText = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo';
};

const getGeneroText = (genero: string) => {
    switch (genero) {
        case 'M': return 'Masculino';
        case 'F': return 'Femenino';
        case 'N': return 'No Binario';
        default: return 'No especificado';
    }
};

const getGeneroIcon = (genero: string) => {
    switch (genero) {
        case 'M': return '♂️';
        case 'F': return '♀️';
        case 'N': return '⚧';
        default: return '❓';
    }
};

const getAccionIcon = (accion: string) => {
    switch (accion.toLowerCase()) {
        case 'create': return '➕';
        case 'update': return '✏️';
        case 'delete': return '🗑️';
        case 'login': return '🔑';
        case 'logout': return '🚪';
        default: return '📝';
    }
};

const getAccionText = (accion: string) => {
    switch (accion.toLowerCase()) {
        case 'create': return 'Crear';
        case 'update': return 'Actualizar';
        case 'delete': return 'Eliminar';
        case 'login': return 'Iniciar Sesión';
        case 'logout': return 'Cerrar Sesión';
        default: return accion;
    }
};

const formatLastAccess = (ultimoAcceso: string | null) => {
    if (!ultimoAcceso) return 'Nunca';
    
    const fecha = new Date(ultimoAcceso);
    const ahora = new Date();
    const dias = Math.floor((ahora.getTime() - fecha.getTime()) / (1000 * 60 * 60 * 24));
    
    if (dias === 0) return 'Hoy';
    if (dias === 1) return 'Ayer';
    if (dias < 7) return `Hace ${dias} días`;
    if (dias < 30) return `Hace ${Math.floor(dias / 7)} semanas`;
    return `Hace ${Math.floor(dias / 30)} meses`;
};

const formatDate = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatDateTime = (fecha: string) => {
    return new Date(fecha).toLocaleString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getUserAgentInfo = (userAgent: string) => {
    // Simple user agent parsing
    if (userAgent.includes('Chrome')) return 'Chrome';
    if (userAgent.includes('Firefox')) return 'Firefox';
    if (userAgent.includes('Safari')) return 'Safari';
    if (userAgent.includes('Edge')) return 'Edge';
    return 'Otro';
};
</script>

<template>
    <Head :title="`Usuario - ${usuario.username}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('usuarios.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Usuarios
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detalles del Usuario: {{ usuario.username }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- User Information Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información del Usuario
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="getRoute('usuarios.edit', { id: usuario.id })"
                                    class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    Editar
                                </Link>
                                <Link
                                    :href="getRoute('usuarios.reset-password', { id: usuario.id })"
                                    class="inline-flex items-center px-3 py-1.5 bg-orange-100 text-orange-700 rounded-md text-xs font-medium hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500"
                                >
                                    Restablecer Contraseña
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Basic Information -->
                            <div class="space-y-4">
                                <div class="flex items-center space-x-4">
                                    <div class="flex-shrink-0 h-16 w-16 bg-blue-100 rounded-full flex items-center justify-center">
                                        <span class="text-2xl text-blue-600 font-bold">
                                            {{ usuario.username.charAt(0).toUpperCase() }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-xl font-semibold text-gray-900">
                                            {{ usuario.username }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ usuario.email }}
                                        </div>
                                        <span
                                            :class="getStatusBadgeClass(usuario.activo)"
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                        >
                                            {{ getStatusText(usuario.activo) }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">ID de Usuario</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuario.id }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Último Acceso</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ formatLastAccess(usuario.ultimo_acceso) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Creación</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ formatDate(usuario.created_at) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Última Actualización</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ formatDate(usuario.updated_at) }}</p>
                                </div>
                            </div>

                            <!-- Role Information -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Rol Principal</label>
                                    <div v-if="usuario.rol_principal" class="mt-1">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-2xl">{{ getRolIcon(usuario.rol_principal) }}</span>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ usuario.rol_principal.nombre }}
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Código: {{ usuario.rol_principal.codigo }}
                                                </div>
                                                <span
                                                    :class="getRolBadgeClass(usuario.rol_principal)"
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                                >
                                                    {{ getRolBadgeText(usuario.rol_principal) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-else class="mt-1 text-sm text-gray-500">
                                        Sin rol asignado
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employee Information -->
                <div v-if="tieneEmpleado" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información del Empleado
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nombre Completo</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.nombre_completo }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Identificación</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ usuario.empleado.tipo_documento }}: {{ usuario.empleado.numero_documento }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Email del Empleado</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.email }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.telefono }}</p>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Nacimiento</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.fecha_nacimiento }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Género</label>
                                    <div class="mt-1 flex items-center space-x-2">
                                        <span class="text-lg">{{ getGeneroIcon(usuario.empleado.genero) }}</span>
                                        <span class="text-sm text-gray-900">{{ getGeneroText(usuario.empleado.genero) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Roles por Empresa -->
                <div v-if="tieneRolesMultiples" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Roles por Empresa
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Empresa
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Rol
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Fecha de Asignación
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="rolEmpresa in usuario.roles_por_empresa" :key="rolEmpresa.id">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ rolEmpresa.empresa.razon_social }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-lg">{{ getRolIcon(rolEmpresa.rol) }}</span>
                                                <span
                                                    :class="getRolBadgeClass(rolEmpresa.rol)"
                                                    class="px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{ rolEmpresa.rol.nombre }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ formatDateTime(rolEmpresa.fecha_asignacion) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Auditorías Recientes -->
                <div v-if="tieneAuditorias" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Auditorías Recientes
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Acción
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Entidad
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            IP Address
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Navegador
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Fecha
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="auditoria in usuario.auditorias_recientes" :key="auditoria.id">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <span class="text-lg">{{ getAccionIcon(auditoria.accion) }}</span>
                                                <span class="text-sm text-gray-900">{{ getAccionText(auditoria.accion) }}</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ auditoria.entidad }}
                                            <span v-if="auditoria.entidad_id" class="text-gray-500">
                                                (#{{ auditoria.entidad_id }})
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ auditoria.ip_address }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ getUserAgentInfo(auditoria.user_agent) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ formatDateTime(auditoria.created_at) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Empty States -->
                <div v-if="!tieneEmpleado" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 text-center">
                        <div class="text-gray-400">
                            <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">
                            Sin empleado asociado
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Este usuario no tiene un empleado asociado.
                        </p>
                    </div>
                </div>

                <div v-if="!tieneRolesMultiples" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 text-center">
                        <div class="text-gray-400">
                            <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">
                            Sin roles adicionales
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Este usuario solo tiene el rol principal asignado.
                        </p>
                    </div>
                </div>

                <div v-if="!tieneAuditorias" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <div class="text-gray-400">
                            <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">
                            Sin auditorías recientes
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            No hay registros de auditoría recientes para este usuario.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
