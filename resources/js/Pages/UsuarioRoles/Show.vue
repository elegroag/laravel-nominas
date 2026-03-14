<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Empleado {
    id: number;
    nombre_completo: string;
    tipo_documento: string;
    numero_documento: string;
}

interface Usuario {
    id: number;
    username: string;
    email: string;
    activo: boolean;
    ultimo_acceso: string | null;
    empleado: Empleado | null;
}

interface Rol {
    id: number;
    nombre: string;
    codigo: string;
    descripcion: string | null;
    es_admin: boolean;
    es_contador: boolean;
    es_empleado: boolean;
}

interface MenuItem {
    id: number;
    etiqueta: string;
    descripcion: string | null;
    ruta_url: string | null;
    icono: string | null;
    es_cabecera: boolean;
    orden: number;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    descripcion: string | null;
}

interface Permisos {
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
    permisos_texto: string;
    tiene_permisos: boolean;
    todos_los_permisos: boolean;
}

interface UsuarioRol {
    id: number;
    usuario: Usuario;
    rol: Rol;
    menu_item: MenuItem;
    modulo: Modulo;
    permisos: Permisos;
    fecha_asignacion: string;
    fecha_actualizacion: string;
}

interface Props {
    usuarioRol: UsuarioRol;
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

const getPermissionCount = (permisos: Permisos) => {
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

// Computed properties
const tieneEmpleado = computed(() => !!props.usuarioRol.usuario.empleado);
const tienePermisos = computed(() => props.usuarioRol.permisos.tiene_permisos);
const tieneTodosLosPermisos = computed(() => props.usuarioRol.permisos.todos_los_permisos);
const tieneDescripcionRol = computed(() => !!props.usuarioRol.rol.descripcion);
const tieneDescripcionMenuItem = computed(() => !!props.usuarioRol.menu_item.descripcion);
const tieneDescripcionModulo = computed(() => !!props.usuarioRol.modulo.descripcion);
const tieneRutaUrl = computed(() => !!props.usuarioRol.menu_item.ruta_url);
</script>

<template>
    <Head :title="`Asignación de Rol - ${usuarioRol.usuario.username}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('usuario-roles.index')"
                    class="text-purple-600 hover:text-purple-800 mr-4"
                >
                    ← Volver a Roles de Usuario
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detalles de Asignación: {{ usuarioRol.usuario.username }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Assignment Information Card -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información de la Asignación
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="getRoute('usuario-roles.edit', { id: usuarioRol.id })"
                                    class="inline-flex items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md text-xs font-medium hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500"
                                >
                                    Editar
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- User Information -->
                            <div class="space-y-4">
                                <div class="flex items-center space-x-4">
                                    <div class="flex-shrink-0 h-16 w-16 bg-blue-100 rounded-full flex items-center justify-center">
                                        <span class="text-2xl text-blue-600 font-bold">
                                            {{ usuarioRol.usuario.username.charAt(0).toUpperCase() }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-xl font-semibold text-gray-900">
                                            {{ usuarioRol.usuario.username }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ usuarioRol.usuario.email }}
                                        </div>
                                        <span
                                            :class="getStatusBadgeClass(usuarioRol.usuario.activo)"
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                        >
                                            {{ getStatusText(usuarioRol.usuario.activo) }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">ID de Usuario</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ usuarioRol.usuario.id }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Último Acceso</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ formatLastAccess(usuarioRol.usuario.ultimo_acceso) }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Asignación</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ formatFecha(usuarioRol.fecha_asignacion) }}</p>
                                </div>
                            </div>

                            <!-- Role and Module Information -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Rol Asignado</label>
                                    <div class="mt-1">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-2xl">{{ getRolIcon(usuarioRol.rol) }}</span>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ usuarioRol.rol.nombre }}
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Código: {{ usuarioRol.rol.codigo }}
                                                </div>
                                                <span
                                                    :class="getRolBadgeClass(usuarioRol.rol)"
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                                >
                                                    {{ getRolBadgeText(usuarioRol.rol) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Módulo</label>
                                    <div class="mt-1">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-2xl">{{ getModuloIcon(usuarioRol.modulo) }}</span>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ usuarioRol.modulo.nombre }}
                                                </div>
                                                <div
                                                    v-if="usuarioRol.modulo.color"
                                                    :style="getModuloStyle(usuarioRol.modulo)"
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full border mt-1"
                                                >
                                                    {{ usuarioRol.modulo.nombre }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Ítem de Menú</label>
                                    <div class="mt-1">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-2xl">{{ getMenuItemIcon(usuarioRol.menu_item) }}</span>
                                            <div>
                                                <div class="font-medium text-gray-900">
                                                    {{ usuarioRol.menu_item.etiqueta }}
                                                </div>
                                                <div v-if="tieneRutaUrl" class="text-sm text-gray-500">
                                                    {{ usuarioRol.menu_item.ruta_url }}
                                                </div>
                                            </div>
                                        </div>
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
                                    <p class="mt-1 text-sm text-gray-900">{{ usuarioRol.usuario.empleado.nombre_completo }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Identificación</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ usuarioRol.usuario.empleado.tipo_documento }}: {{ usuarioRol.usuario.empleado.numero_documento }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permissions Information -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Permisos Asignados
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center">
                                <div
                                    :class="getPermissionBadgeClass(usuarioRol.permisos.per_crear)"
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{ getPermissionIcon(usuarioRol.permisos.per_crear) }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">Crear</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ usuarioRol.permisos.per_crear ? 'Permitido' : 'No permitido' }}
                                </p>
                            </div>
                            <div class="text-center">
                                <div
                                    :class="getPermissionBadgeClass(usuarioRol.permisos.per_editar)"
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{ getPermissionIcon(usuarioRol.permisos.per_editar) }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">Editar</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ usuarioRol.permisos.per_editar ? 'Permitido' : 'No permitido' }}
                                </p>
                            </div>
                            <div class="text-center">
                                <div
                                    :class="getPermissionBadgeClass(usuarioRol.permisos.per_eliminar)"
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{ getPermissionIcon(usuarioRol.permisos.per_eliminar) }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">Eliminar</h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ usuarioRol.permisos.per_eliminar ? 'Permitido' : 'No permitido' }}
                                </p>
                            </div>
                        </div>
                        
                        <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-900">Resumen de Permisos</h4>
                                    <p class="text-sm text-gray-600 mt-1">
                                        {{ usuarioRol.permisos.permisos_texto }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div class="text-lg font-semibold text-gray-900">
                                        {{ getPermissionCount(usuarioRol.permisos) }} de 3
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        Permisos activos
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Descriptions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <!-- Role Description -->
                    <div v-if="tieneDescripcionRol" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Descripción del Rol
                            </h3>
                            <p class="text-sm text-gray-600">
                                {{ usuarioRol.rol.descripcion }}
                            </p>
                        </div>
                    </div>

                    <!-- Module Description -->
                    <div v-if="tieneDescripcionModulo" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Descripción del Módulo
                            </h3>
                            <p class="text-sm text-gray-600">
                                {{ usuarioRol.modulo.descripcion }}
                            </p>
                        </div>
                    </div>

                    <!-- Menu Item Description -->
                    <div v-if="tieneDescripcionMenuItem" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Descripción del Ítem
                            </h3>
                            <p class="text-sm text-gray-600">
                                {{ usuarioRol.menu_item.descripcion }}
                            </p>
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

                <!-- Timeline -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Historial de Cambios
                        </h3>
                        <div class="space-y-4">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                                        <svg class="w-4 h-4 text-purple-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="text-sm font-medium text-gray-900">
                                        Asignación creada
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        {{ formatFechaCorta(usuarioRol.fecha_asignacion) }}
                                    </div>
                                </div>
                            </div>
                            <div v-if="usuarioRol.fecha_actualizacion !== usuarioRol.fecha_asignacion" class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                        <svg class="w-4 h-4 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287-.947c.445.1.934.1 1.379 0a1.532 1.532 0 012.287.947c1.372-.836 2.942.734 2.106 2.106a1.532 1.532 0 01-.947 2.287c.379.38.379 2.6 0 2.978a1.532 1.532 0 01-.947 2.287c-.836 1.372.734 2.942 2.106 2.106 1.372-.836 2.942.734 2.106 2.106a1.532 1.532 0 01-.947 2.287c-.445.1-.934.1-1.379 0a1.532 1.532 0 01-2.287-.947c-.379-.38-.379-2.6 0-2.978a1.532 1.532 0 01-2.287-.947c-.836-1.372.734-2.942 2.106-2.106 1.372.836 2.942-.734 2.106-2.106a1.532 1.532 0 01.947-2.287c.445-.1.934-.1 1.379 0z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <div class="text-sm font-medium text-gray-900">
                                        Última actualización
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        {{ formatFechaCorta(usuarioRol.fecha_actualizacion) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
