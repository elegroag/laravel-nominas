<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Empleado {
    id: number;
    nombre_completo: string;
    tipo_documento: string;
    numero_documento: string;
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

interface MenuItem {
    id: number;
    etiqueta: string;
    ruta_url: string | null;
    icono: string | null;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
}

interface Permiso {
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
    permisos_texto: string;
}

interface RolAsignado {
    id: number;
    rol: Rol;
    menu_item: MenuItem;
    permisos: Permiso;
    fecha_asignacion: string;
}

interface RolPorModulo {
    modulo: Modulo;
    roles: RolAsignado[];
}

interface Acceso {
    id: number;
    ip_address: string;
    user_agent: string;
    fecha_acceso: string;
    exitoso: boolean;
}

interface Stats {
    total_roles: number;
    modulos_acceso: number;
    permisos_crear: number;
    permisos_editar: number;
    permisos_eliminar: number;
    dias_ultimo_acceso: number | null;
}

interface Props {
    usuario: {
        id: number;
        username: string;
        email: string;
        activo: boolean;
        ultimo_acceso: string | null;
        created_at: string;
        email_verified_at: string | null;
        profile_photo_url: string;
        empleado: Empleado | null;
        rol_principal: Rol | null;
    };
    rolesPorModulo: RolPorModulo[];
    stats: Stats;
    accesosRecientes: Acceso[];
}

const props = defineProps<Props>();

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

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

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || '📁';
};

const getModuloStyle = (modulo: Modulo) => {
    if (modulo.color) {
        return {
            backgroundColor: modulo.color + '20',
            borderColor: modulo.color,
            color: modulo.color
        };
    }
    return {};
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    return menuItem.icono || '📄';
};

const getPermissionIcon = (hasPermission: boolean) => {
    return hasPermission ? '✅' : '❌';
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

const getPermissionCount = (permisos: Permiso) => {
    let count = 0;
    if (permisos.per_crear) count++;
    if (permisos.per_editar) count++;
    if (permisos.per_eliminar) count++;
    return count;
};

const formatFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatFechaCorta = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getStatusBadgeClass = (activo: boolean) => {
    return activo 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

const getStatusText = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo';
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

const getUserAgentInfo = (userAgent: string) => {
    // Simple user agent parsing
    if (userAgent.includes('Chrome')) return 'Chrome';
    if (userAgent.includes('Firefox')) return 'Firefox';
    if (userAgent.includes('Safari')) return 'Safari';
    if (userAgent.includes('Edge')) return 'Edge';
    return 'Otro';
};

// Computed properties
const tieneEmpleado = computed(() => !!props.usuario.empleado);
const tieneRolPrincipal = computed(() => !!props.usuario.rol_principal);
const tieneRolesModulo = computed(() => props.rolesPorModulo.length > 0);
const tieneAccesosRecientes = computed(() => props.accesosRecientes.length > 0);
const emailVerificado = computed(() => !!props.usuario.email_verified_at);
const totalPermisos = computed(() => props.stats.permisos_crear + props.stats.permisos_editar + props.stats.permisos_eliminar);
</script>

<template>
    <Head title="Mi Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Mi Perfil
                </h2>
                <div class="flex space-x-2">
                    <Link
                        :href="getRoute('profile.edit')"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                    >
                        Editar Perfil
                    </Link>
                    <Link
                        :href="getRoute('profile.change-password')"
                        class="inline-flex items-center px-4 py-2 bg-orange-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-orange-700 active:bg-orange-900 focus:outline-none focus:border-orange-900 focus:ring focus:ring-orange-300 disabled:opacity-25 transition ease-in-out duration-150"
                    >
                        Cambiar Contraseña
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Profile Header -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center space-x-6">
                            <div class="flex-shrink-0">
                                <img
                                    :src="usuario.profile_photo_url"
                                    :alt="usuario.username"
                                    class="h-24 w-24 rounded-full"
                                />
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center space-x-4">
                                    <h3 class="text-2xl font-bold text-gray-900">
                                        {{ usuario.username }}
                                    </h3>
                                    <span
                                        :class="getStatusBadgeClass(usuario.activo)"
                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                    >
                                        {{ getStatusText(usuario.activo) }}
                                    </span>
                                    <span
                                        v-if="emailVerificado"
                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800"
                                    >
                                        ✅ Verificado
                                    </span>
                                </div>
                                <p class="text-gray-600 mt-1">{{ usuario.email }}</p>
                                <div class="flex items-center space-x-6 mt-2 text-sm text-gray-500">
                                    <span>ID: {{ usuario.id }}</span>
                                    <span>Último acceso: {{ formatLastAccess(usuario.ultimo_acceso) }}</span>
                                    <span>Miembro desde: {{ formatFecha(usuario.created_at) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.total_roles }}</div>
                                <div class="text-sm text-gray-500">Roles Asignados</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.modulos_acceso }}</div>
                                <div class="text-sm text-gray-500">Módulos con Acceso</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.permisos_crear }}</div>
                                <div class="text-sm text-gray-500">Permisos Crear</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.permisos_editar }}</div>
                                <div class="text-sm text-gray-500">Permisos Editar</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-red-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.permisos_eliminar }}</div>
                                <div class="text-sm text-gray-500">Permisos Eliminar</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Employee Information -->
                <div v-if="tieneEmpleado" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información Personal
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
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
                                <label class="block text-sm font-medium text-gray-700">Email Personal</label>
                                <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.email }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                                <p class="mt-1 text-sm text-gray-900">{{ usuario.empleado.telefono }}</p>
                            </div>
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

                <!-- Main Role Information -->
                <div v-if="tieneRolPrincipal" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Rol Principal
                        </h3>
                        <div class="flex items-center space-x-4">
                            <span class="text-3xl">{{ getRolIcon(usuario.rol_principal) }}</span>
                            <div>
                                <div class="text-xl font-semibold text-gray-900">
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
                </div>

                <!-- Roles by Module -->
                <div v-if="tieneRolesModulo" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900">
                                Roles y Permisos por Módulo
                            </h3>
                            <Link
                                :href="getRoute('profile.roles-and-permissions')"
                                class="text-purple-600 hover:text-purple-800 text-sm font-medium"
                            >
                                Ver todos →
                            </Link>
                        </div>
                        <div class="space-y-4">
                            <div
                                v-for="rolPorModulo in rolesPorModulo.slice(0, 3)"
                                :key="rolPorModulo.modulo.id"
                                class="border rounded-lg p-4"
                            >
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-2xl">{{ getModuloIcon(rolPorModulo.modulo) }}</span>
                                        <h4 class="text-lg font-medium text-gray-900">
                                            {{ rolPorModulo.modulo.nombre }}
                                        </h4>
                                    </div>
                                    <div
                                        v-if="rolPorModulo.modulo.color"
                                        :style="getModuloStyle(rolPorModulo.modulo)"
                                        class="px-2 py-1 text-xs font-medium rounded-full border"
                                    >
                                        {{ rolPorModulo.modulo.nombre }}
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <div
                                        v-for="rolAsignado in rolPorModulo.roles.slice(0, 2)"
                                        :key="rolAsignado.id"
                                        class="flex items-center justify-between p-2 bg-gray-50 rounded"
                                    >
                                        <div class="flex items-center space-x-3">
                                            <span class="text-lg">{{ getMenuItemIcon(rolAsignado.menu_item) }}</span>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ rolAsignado.rol.nombre }}
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    {{ rolAsignado.menu_item.etiqueta }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span
                                                :class="getPermissionBadgeClass(rolAsignado.permisos.per_crear)"
                                                class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getPermissionIcon(rolAsignado.permisos.per_crear) }} Crear
                                            </span>
                                            <span
                                                :class="getPermissionBadgeClass(rolAsignado.permisos.per_editar)"
                                                class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getPermissionIcon(rolAsignado.permisos.per_editar) }} Editar
                                            </span>
                                            <span
                                                :class="getPermissionBadgeClass(rolAsignado.permisos.per_eliminar)"
                                                class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getPermissionIcon(rolAsignado.permisos.per_eliminar) }} Eliminar
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div v-if="rolPorModulo.roles.length > 2" class="text-center mt-2">
                                    <span class="text-sm text-gray-500">
                                        +{{ rolPorModulo.roles.length - 2 }} rol(es) más en este módulo
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div v-if="rolesPorModulo.length > 3" class="text-center mt-4">
                            <Link
                                :href="getRoute('profile.roles-and-permissions')"
                                class="text-purple-600 hover:text-purple-800 text-sm font-medium"
                            >
                                Ver todos los {{ rolesPorModulo.length }} módulos →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Recent Access -->
                <div v-if="tieneAccesosRecientes" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900">
                                Accesos Recientes
                            </h3>
                            <Link
                                :href="getRoute('profile.access-history')"
                                class="text-purple-600 hover:text-purple-800 text-sm font-medium"
                            >
                                Ver historial completo →
                            </Link>
                        </div>
                        <div class="space-y-3">
                            <div
                                v-for="acceso in accesosRecientes"
                                :key="acceso.id"
                                class="flex items-center justify-between p-3 bg-gray-50 rounded"
                            >
                                <div class="flex items-center space-x-3">
                                    <div
                                        :class="acceso.exitoso ? 'bg-green-100' : 'bg-red-100'"
                                        class="w-8 h-8 rounded-full flex items-center justify-center"
                                    >
                                        <span class="text-sm">
                                            {{ acceso.exitoso ? '✅' : '❌' }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">
                                            {{ acceso.exitoso ? 'Acceso exitoso' : 'Acceso fallido' }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ formatFechaCorta(acceso.fecha_acceso) }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm text-gray-500">
                                        {{ acceso.ip_address }}
                                    </div>
                                    <div class="text-xs text-gray-400">
                                        {{ getUserAgentInfo(acceso.user_agent) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Acciones Rápidas
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <Link
                                :href="getRoute('profile.edit')"
                                class="flex items-center justify-center px-4 py-3 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                Editar Perfil
                            </Link>
                            <Link
                                :href="getRoute('profile.change-password')"
                                class="flex items-center justify-center px-4 py-3 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                Cambiar Contraseña
                            </Link>
                            <Link
                                :href="getRoute('profile.roles-and-permissions')"
                                class="flex items-center justify-center px-4 py-3 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                Ver Permisos
                            </Link>
                            <Link
                                :href="getRoute('profile.access-history')"
                                class="flex items-center justify-center px-4 py-3 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Historial de Acceso
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
