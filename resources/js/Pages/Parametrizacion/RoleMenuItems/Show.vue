<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface MenuItem {
    id: number;
    etiqueta: string;
    ruta_url: string | null;
    icono: string | null;
    es_cabecera: boolean;
    modulo: {
        id: number;
        nombre: string;
        icono: string | null;
        color: string | null;
    };
}

interface Permiso {
    id: number;
    menu_item_id: number;
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
    permisos_texto: string;
    menu_item: MenuItem;
    created_at: string;
}

interface Usuario {
    id: number;
    nombre: string;
    email: string;
}

interface Role {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string | null;
    nombre_con_codigo: string;
    es_admin: boolean;
    es_contador: boolean;
    es_empleado: boolean;
    activo: boolean;
    total_usuarios: number;
    total_permisos: number;
    total_permisos_activos: number;
    menu_items: Permiso[];
    usuarios: Usuario[];
    created_at: string;
    updated_at: string;
}

interface PermisoPorModulo {
    modulo: string;
    items: Permiso[];
}

interface Props {
    rol: Role;
    permisosPorModulo: PermisoPorModulo[];
}

const props = defineProps<Props>();

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const hasPermisos = computed(() => props.rol.menu_items.length > 0);
const hasUsuarios = computed(() => props.rol.usuarios.length > 0);
const permisosActivos = computed(() => props.rol.menu_items.filter(p => p.per_crear || p.per_editar || p.per_eliminar));

// Helper functions
const getRoleIcon = (rol: Role) => {
    if (rol.es_admin) return '👑';
    if (rol.es_contador) return '🧮';
    if (rol.es_empleado) return '👤';
    return '👥';
};

const getRoleBadgeClass = (rol: Role) => {
    if (rol.es_admin) return 'bg-red-100 text-red-800';
    if (rol.es_contador) return 'bg-blue-100 text-blue-800';
    if (rol.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRoleBadgeText = (rol: Role) => {
    if (rol.es_admin) return 'Administrador';
    if (rol.es_contador) return 'Contador';
    if (rol.es_empleado) return 'Empleado';
    return 'General';
};

const getPermissionIcon = (menuItem: MenuItem) => {
    if (menuItem.icono) return menuItem.icono;
    if (menuItem.es_cabecera) return 'fas fa-heading';
    return 'fas fa-link';
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-600';
};

const getPermissionText = (hasPermission: boolean) => {
    return hasPermission ? 'Sí' : 'No';
};

const getModuloIcon = (modulo: MenuItem['modulo']) => {
    return modulo.icono || '📦';
};

const getModuloColor = (modulo: MenuItem['modulo']) => {
    return modulo.color || '#000';
};

const getPermissionStats = () => {
    const stats = {
        total_items: props.rol.menu_items.length,
        con_crear: props.rol.menu_items.filter(p => p.per_crear).length,
        con_editar: props.rol.menu_items.filter(p => p.per_editar).length,
        con_eliminar: props.rol.menu_items.filter(p => p.per_eliminar).length,
        con_todos: props.rol.menu_items.filter(p => p.per_crear && p.per_editar && p.per_eliminar).length,
    };
    return stats;
};

const getStats = getPermissionStats();
</script>

<template>
    <Head :title="`Permisos del Rol - ${rol.nombre}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('parametrizacion.role-menu-items.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Permisos
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Permisos del Rol: {{ rol.nombre_con_codigo }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Role Information -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información del Rol
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="getRoute('parametrizacion.role-menu-items.edit', { id: rol.id })"
                                    class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    Editar Permisos
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Basic Information -->
                            <div class="space-y-4">
                                <div class="flex items-center space-x-3">
                                    <span class="text-3xl">{{ getRoleIcon(rol) }}</span>
                                    <div>
                                        <div class="text-xl font-semibold">
                                            {{ rol.nombre }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ rol.codigo }}
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Descripción</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.descripcion || 'Sin descripción' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Tipo</label>
                                    <div class="mt-1">
                                        <span
                                            :class="getRoleBadgeClass(rol)"
                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                        >
                                            {{ getRoleBadgeText(rol) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Statistics -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Estado</label>
                                    <div class="mt-1">
                                        <span
                                            :class="rol.activo 
                                                ? 'bg-green-100 text-green-800' 
                                                : 'bg-gray-100 text-gray-800'"
                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                        >
                                            {{ rol.activo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Usuarios Asignados</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ rol.total_usuarios }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Permisos Totales</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ rol.total_permisos }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Permisos Activos</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ rol.total_permisos_activos }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permission Statistics -->
                <div v-if="hasPermisos" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Estadísticas de Permisos
                        </h3>
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                            <div class="text-center">
                                <div class="text-lg font-semibold text-blue-600">
                                    {{ getStats.total_items }}
                                </div>
                                <div class="text-xs text-gray-500">Items Totales</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-semibold text-green-600">
                                    {{ getStats.con_crear }}
                                </div>
                                <div class="text-xs text-gray-500">Puede Crear</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-semibold text-blue-600">
                                    {{ getStats.con_editar }}
                                </div>
                                <div class="text-xs text-gray-500">Puede Editar</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-semibold text-red-600">
                                    {{ getStats.con_eliminar }}
                                </div>
                                <div class="text-xs text-gray-500">Puede Eliminar</div>
                            </div>
                            <div class="text-center">
                                <div class="text-lg font-semibold text-purple-600">
                                    {{ getStats.con_todos }}
                                </div>
                                <div class="text-xs text-gray-500">Permisos Completos</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permissions by Module -->
                <div v-if="hasPermisos" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Permisos por Módulo
                        </h3>

                        <div class="space-y-6">
                            <div
                                v-for="modulo in permisosPorModulo"
                                :key="modulo.modulo"
                                class="border border-gray-200 rounded-lg"
                            >
                                <!-- Module Header -->
                                <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-lg">📦</span>
                                            <h4 class="text-md font-medium text-gray-900">
                                                {{ modulo.modulo }}
                                            </h4>
                                            <div class="text-sm text-gray-500">
                                                {{ modulo.items.length }} item(s)
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Module Items -->
                                <div class="p-4">
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Item de Menú
                                                    </th>
                                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Crear
                                                    </th>
                                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Editar
                                                    </th>
                                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Eliminar
                                                    </th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Resumen
                                                    </th>
                                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Asignado
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <tr v-for="permiso in modulo.items" :key="permiso.id">
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="flex items-center">
                                                            <span class="text-lg mr-2">
                                                                <i :class="getPermissionIcon(permiso.menu_item)"></i>
                                                            </span>
                                                            <div>
                                                                <div class="text-sm font-medium text-gray-900">
                                                                    {{ permiso.menu_item.etiqueta }}
                                                                </div>
                                                                <div class="text-xs text-gray-500">
                                                                    {{ permiso.menu_item.ruta_url || 'Sin ruta' }}
                                                                    <span v-if="permiso.menu_item.es_cabecera"> | Cabecera</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                                        <span 
                                                            :class="getPermissionBadgeClass(permiso.per_crear)"
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{ getPermissionText(permiso.per_crear) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                                        <span 
                                                            :class="getPermissionBadgeClass(permiso.per_editar)"
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{ getPermissionText(permiso.per_editar) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                                        <span 
                                                            :class="getPermissionBadgeClass(permiso.per_eliminar)"
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{ getPermissionText(permiso.per_eliminar) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {{ permiso.permisos_texto }}
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        {{ permiso.created_at }}
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users with this Role -->
                <div v-if="hasUsuarios" class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Usuarios con este Rol ({{ rol.usuarios.length }})
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="usuario in rol.usuarios"
                                :key="usuario.id"
                                class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center space-x-3">
                                    <div class="flex-shrink-0 h-10 w-10 bg-gray-300 rounded-full flex items-center justify-center">
                                        <span class="text-gray-600 font-medium">
                                            {{ usuario.nombre.charAt(0).toUpperCase() }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ usuario.nombre }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ usuario.email }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-center">
                        <div class="text-gray-400">
                            <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">
                            Sin permisos asignados
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Este rol no tiene permisos configurados.
                        </p>
                        <div class="mt-6">
                            <Link
                                :href="getRoute('parametrizacion.role-menu-items.edit', { id: rol.id })"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300"
                            >
                                Asignar Permisos
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
