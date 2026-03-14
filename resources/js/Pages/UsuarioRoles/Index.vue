<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Usuario {
    id: number;
    username: string;
    email: string;
    nombre_completo: string;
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
    es_cabecera: boolean;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
}

interface UsuarioRol {
    id: number;
    usuario: Usuario;
    rol: Rol;
    menu_item: MenuItem;
    modulo: Modulo;
    permisos: {
        per_crear: boolean;
        per_editar: boolean;
        per_eliminar: boolean;
        permisos_texto: string;
        tiene_permisos: boolean;
        todos_los_permisos: boolean;
    };
    fecha_asignacion: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationLinks {
    prev?: PaginationLink;
    next?: PaginationLink;
    links: PaginationLink[];
}

interface Stats {
    total_asignaciones: number;
    asignaciones_con_permisos: number;
    usuarios_con_roles: number;
    modulos_utilizados: number;
    permisos_crear: number;
    permisos_editar: number;
    permisos_eliminar: number;
}

interface Props {
    usuarioRoles: {
        data: UsuarioRol[];
        links: PaginationLinks;
        meta: {
            current_page: number;
            from: number;
            last_page: number;
            per_page: number;
            to: number;
            total: number;
        };
    };
    usuarios: Usuario[];
    roles: Rol[];
    modulos: Modulo[];
    stats: Stats;
    filters: {
        search?: string;
        usuario_id?: string;
        rol_id?: string;
        modulo_id?: string;
        permiso?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || '');
const usuarioId = ref(props.filters.usuario_id || '');
const rolId = ref(props.filters.rol_id || '');
const moduloId = ref(props.filters.modulo_id || '');
const permiso = ref(props.filters.permiso || '');

// Computed properties
const hasUsuarioRoles = computed(() => props.usuarioRoles.data.length > 0);

// Methods
const searchUsuarioRoles = () => {
    router.get(
        getRoute('usuario-roles.index'),
        { 
            search: search.value || undefined,
            usuario_id: usuarioId.value || undefined,
            rol_id: rolId.value || undefined,
            modulo_id: moduloId.value || undefined,
            permiso: permiso.value || undefined,
            page: props.usuarioRoles.meta.current_page
        },
        { preserveState: true }
    );
};

const clearSearch = () => {
    search.value = '';
    usuarioId.value = '';
    rolId.value = '';
    moduloId.value = '';
    permiso.value = '';
    searchUsuarioRoles();
};

const deleteUsuarioRol = (usuarioRol: UsuarioRol) => {
    if (confirm(`¿Está seguro de eliminar la asignación de rol para "${usuarioRol.usuario.username}"?`)) {
        router.delete(getRoute('usuario-roles.destroy', { id: usuarioRol.id }));
    }
};

const togglePermission = (usuarioRol: UsuarioRol, permiso: string) => {
    router.post(getRoute('usuario-roles.toggle-permission', { id: usuarioRol.id }), {
        permiso: permiso
    });
};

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

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

const getPermissionIcon = (hasPermission: boolean) => {
    return hasPermission ? '✅' : '❌';
};

const formatFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    return menuItem.icono || '📄';
};

const getPermissionCount = (usuarioRol: UsuarioRol) => {
    let count = 0;
    if (usuarioRol.permisos.per_crear) count++;
    if (usuarioRol.permisos.per_editar) count++;
    if (usuarioRol.permisos.per_eliminar) count++;
    return count;
};
</script>

<template>
    <Head title="Roles de Usuario" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Gestión de Roles de Usuario
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-7 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.total_asignaciones }}</div>
                                <div class="text-sm text-gray-500">Total Asignaciones</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.asignaciones_con_permisos }}</div>
                                <div class="text-sm text-gray-500">Con Permisos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_con_roles }}</div>
                                <div class="text-sm text-gray-500">Usuarios con Roles</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-orange-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.modulos_utilizados }}</div>
                                <div class="text-sm text-gray-500">Módulos Usados</div>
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
                                <div class="text-sm text-gray-500">Crear</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.permisos_editar }}</div>
                                <div class="text-sm text-gray-500">Editar</div>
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
                                <div class="text-sm text-gray-500">Eliminar</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Header Actions -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    Asignaciones de Roles por Módulo
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Gestiona los permisos específicos de los usuarios por módulo y menú
                                </p>
                            </div>
                            <Link
                                :href="getRoute('usuario-roles.create')"
                                class="inline-flex items-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 active:bg-purple-900 focus:outline-none focus:border-purple-900 focus:ring focus:ring-purple-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Nueva Asignación
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                            <div>
                                <input
                                    v-model="search"
                                    @keyup.enter="searchUsuarioRoles"
                                    type="text"
                                    placeholder="Buscar por usuario, rol, menú..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="usuarioId"
                                    @change="searchUsuarioRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                >
                                    <option value="">Todos los usuarios</option>
                                    <option
                                        v-for="usuario in usuarios"
                                        :key="usuario.id"
                                        :value="usuario.id"
                                    >
                                        {{ usuario.username }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="rolId"
                                    @change="searchUsuarioRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                >
                                    <option value="">Todos los roles</option>
                                    <option
                                        v-for="rol in roles"
                                        :key="rol.id"
                                        :value="rol.id"
                                    >
                                        {{ rol.nombre }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="moduloId"
                                    @change="searchUsuarioRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                >
                                    <option value="">Todos los módulos</option>
                                    <option
                                        v-for="modulo in modulos"
                                        :key="modulo.id"
                                        :value="modulo.id"
                                    >
                                        {{ modulo.nombre }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="permiso"
                                    @change="searchUsuarioRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                >
                                    <option value="">Todos los permisos</option>
                                    <option value="per_crear">Tiene permiso Crear</option>
                                    <option value="per_editar">Tiene permiso Editar</option>
                                    <option value="per_eliminar">Tiene permiso Eliminar</option>
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <button
                                    @click="searchUsuarioRoles"
                                    class="px-3 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm"
                                >
                                    Buscar
                                </button>
                                <button
                                    @click="clearSearch"
                                    class="px-3 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm"
                                >
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Roles Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Asignaciones de Roles
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.usuarioRoles.meta.total }} asignación(es) encontrada(s)
                                </span>
                            </div>
                        </div>

                        <div v-if="hasUsuarioRoles" class="divide-y divide-gray-200">
                            <div
                                v-for="usuarioRol in props.usuarioRoles.data"
                                :key="usuarioRol.id"
                                class="px-6 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-4">
                                            <!-- Usuario Info -->
                                            <div class="flex items-center space-x-2">
                                                <span class="text-2xl">👤</span>
                                                <div>
                                                    <h4 class="text-lg font-medium text-gray-900">
                                                        {{ usuarioRol.usuario.username }}
                                                    </h4>
                                                    <p class="text-sm text-gray-500">
                                                        {{ usuarioRol.usuario.email }}
                                                    </p>
                                                    <p v-if="usuarioRol.usuario.nombre_completo !== usuarioRol.usuario.username" class="text-sm text-gray-600">
                                                        {{ usuarioRol.usuario.nombre_completo }}
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Rol Info -->
                                            <div class="flex items-center space-x-2">
                                                <span class="text-2xl">{{ getRolIcon(usuarioRol.rol) }}</span>
                                                <div>
                                                    <span
                                                        :class="getRolBadgeClass(usuarioRol.rol)"
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{ getRolBadgeText(usuarioRol.rol) }}
                                                    </span>
                                                    <p class="text-sm text-gray-500 mt-1">
                                                        {{ usuarioRol.rol.codigo }}
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Módulo Info -->
                                            <div class="flex items-center space-x-2">
                                                <span class="text-2xl">{{ getModuloIcon(usuarioRol.modulo) }}</span>
                                                <div>
                                                    <div
                                                        :style="getModuloStyle(usuarioRol.modulo)"
                                                        class="px-2 py-1 text-xs font-medium rounded-full border"
                                                    >
                                                        {{ usuarioRol.modulo.nombre }}
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Menu Item Info -->
                                            <div class="flex items-center space-x-2">
                                                <span class="text-2xl">{{ getMenuItemIcon(usuarioRol.menu_item) }}</span>
                                                <div>
                                                    <div class="font-medium text-gray-900">
                                                        {{ usuarioRol.menu_item.etiqueta }}
                                                    </div>
                                                    <p v-if="usuarioRol.menu_item.ruta_url" class="text-sm text-gray-500">
                                                        {{ usuarioRol.menu_item.ruta_url }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Permisos -->
                                        <div class="mt-3 ml-11">
                                            <div class="flex items-center space-x-4">
                                                <div class="flex items-center space-x-2">
                                                    <span
                                                        :class="getPermissionBadgeClass(usuarioRol.permisos.per_crear)"
                                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full cursor-pointer"
                                                        @click="togglePermission(usuarioRol, 'per_crear')"
                                                    >
                                                        {{ getPermissionIcon(usuarioRol.permisos.per_crear) }} Crear
                                                    </span>
                                                    <span
                                                        :class="getPermissionBadgeClass(usuarioRol.permisos.per_editar)"
                                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full cursor-pointer"
                                                        @click="togglePermission(usuarioRol, 'per_editar')"
                                                    >
                                                        {{ getPermissionIcon(usuarioRol.permisos.per_editar) }} Editar
                                                    </span>
                                                    <span
                                                        :class="getPermissionBadgeClass(usuarioRol.permisos.per_eliminar)"
                                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full cursor-pointer"
                                                        @click="togglePermission(usuarioRol, 'per_eliminar')"
                                                    >
                                                        {{ getPermissionIcon(usuarioRol.permisos.per_eliminar) }} Eliminar
                                                    </span>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    {{ getPermissionCount(usuarioRol) }} de 3 permisos
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Fecha -->
                                        <div class="mt-2 ml-11 text-xs text-gray-500">
                                            Asignado: {{ formatFecha(usuarioRol.fecha_asignacion) }}
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="getRoute('usuario-roles.show', { id: usuarioRol.id })"
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver
                                            </Link>
                                            <Link
                                                :href="getRoute('usuario-roles.edit', { id: usuarioRol.id })"
                                                class="inline-flex items-center px-3 py-1.5 bg-purple-100 text-purple-700 rounded-md text-xs font-medium hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500"
                                            >
                                                Editar
                                            </Link>
                                            <button
                                                @click="deleteUsuarioRol(usuarioRol)"
                                                class="inline-flex items-center px-3 py-1.5 bg-red-100 text-red-700 rounded-md text-xs font-medium hover:bg-red-200 focus:outline-none focus:ring-2 focus:ring-red-500"
                                            >
                                                Eliminar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="px-6 py-12 text-center">
                            <div class="text-gray-400">
                                <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron asignaciones
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay asignaciones de roles registradas o no coinciden con la búsqueda.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="getRoute('usuario-roles.create')"
                                    class="inline-flex items-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 active:bg-purple-900 focus:outline-none focus:border-purple-900 focus:ring focus:ring-purple-300 disabled:opacity-25 transition ease-in-out duration-150"
                                >
                                    Crear Primera Asignación
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="hasUsuarioRoles && props.usuarioRoles.meta.last_page > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <Link
                                    :href="props.usuarioRoles.links.prev?.url"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    :href="props.usuarioRoles.links.next?.url"
                                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Siguiente
                                </Link>
                            </div>
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Mostrando
                                        <span class="font-medium">{{ props.usuarioRoles.meta.from }}</span>
                                        a
                                        <span class="font-medium">{{ props.usuarioRoles.meta.to }}</span>
                                        de
                                        <span class="font-medium">{{ props.usuarioRoles.meta.total }}</span>
                                        resultados
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                        <template v-for="link in props.usuarioRoles.links.links" :key="link.label">
                                            <Link
                                                v-if="link.url"
                                                :href="link.url"
                                                :class="{
                                                    'bg-purple-50 border-purple-500 text-purple-600': link.active,
                                                    'bg-white border-gray-300 text-gray-500 hover:bg-gray-50': !link.active
                                                }"
                                                class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                                v-html="link.label"
                                            />
                                            <span
                                                v-else
                                                class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-700"
                                                v-html="link.label"
                                            />
                                        </template>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
