<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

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
    permisos_totales: {
        crear: number;
        editar: number;
        eliminar: number;
    };
}

interface Stats {
    total_roles: number;
    modulos_acceso: number;
    permisos_crear: number;
    permisos_editar: number;
    permisos_eliminar: number;
}

interface Props {
    usuario: {
        id: number;
        username: string;
        email: string;
        rol_principal: Rol | null;
    };
    rolesPorModulo: RolPorModulo[];
    stats: Stats;
}

const props = defineProps<Props>();

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const getRolIcon = (rol: Rol) => {
    if (rol.es_admin) return "👑";
    if (rol.es_contador) return "🧮";
    if (rol.es_empleado) return "👤";
    return "👥";
};

const getRolBadgeClass = (rol: Rol) => {
    if (rol.es_admin) return "bg-red-100 text-red-800";
    if (rol.es_contador) return "bg-blue-100 text-blue-800";
    if (rol.es_empleado) return "bg-green-100 text-green-800";
    return "bg-gray-100 text-gray-800";
};

const getRolBadgeText = (rol: Rol) => {
    if (rol.es_admin) return "Administrador";
    if (rol.es_contador) return "Contador";
    if (rol.es_empleado) return "Empleado";
    return "General";
};

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || "📁";
};

const getModuloStyle = (modulo: Modulo) => {
    if (modulo.color) {
        return {
            backgroundColor: modulo.color + "20",
            borderColor: modulo.color,
            color: modulo.color,
        };
    }
    return {};
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    return menuItem.icono || "📄";
};

const getPermissionIcon = (hasPermission: boolean) => {
    return hasPermission ? "✅" : "❌";
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission
        ? "bg-green-100 text-green-800"
        : "bg-gray-100 text-gray-800";
};

const getPermissionCount = (permisos: Permiso) => {
    let count = 0;
    if (permisos.per_crear) count++;
    if (permisos.per_editar) count++;
    if (permisos.per_eliminar) count++;
    return count;
};

const formatFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString("es-ES", {
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

const formatFechaCorta = (fecha: string) => {
    return new Date(fecha).toLocaleDateString("es-ES", {
        year: "numeric",
        month: "short",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

// Computed properties
const tieneRolPrincipal = computed(() => !!props.usuario.rol_principal);
const tieneRolesModulo = computed(() => props.rolesPorModulo.length > 0);
const totalPermisos = computed(
    () =>
        props.stats.permisos_crear +
        props.stats.permisos_editar +
        props.stats.permisos_eliminar,
);
const tienePermisosCrear = computed(() => props.stats.permisos_crear > 0);
const tienePermisosEditar = computed(() => props.stats.permisos_editar > 0);
const tienePermisosEliminar = computed(() => props.stats.permisos_eliminar > 0);

// Methods for filtering
const search = ref("");
const selectedModulo = ref("");

const filteredRolesPorModulo = computed(() => {
    let filtered = props.rolesPorModulo;

    if (selectedModulo.value) {
        filtered = filtered.filter(
            (rpm) => rpm.modulo.id === Number(selectedModulo.value),
        );
    }

    if (search.value) {
        const searchTerm = search.value.toLowerCase();
        filtered = filtered
            .map((rpm) => ({
                ...rpm,
                roles: rpm.roles.filter(
                    (rol) =>
                        rol.rol.nombre.toLowerCase().includes(searchTerm) ||
                        rol.menu_item.etiqueta
                            .toLowerCase()
                            .includes(searchTerm) ||
                        rol.menu_item.ruta_url
                            ?.toLowerCase()
                            .includes(searchTerm),
                ),
            }))
            .filter((rpm) => rpm.roles.length > 0);
    }

    return filtered;
});

const clearFilters = () => {
    search.value = "";
    selectedModulo.value = "";
};
</script>

<template>
    <Head title="Mis Roles y Permisos" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('profile.index')"
                    class="text-purple-600 hover:text-purple-800 mr-4"
                >
                    ← Volver a Mi Perfil
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Mis Roles y Permisos
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- User Information -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div class="flex items-center space-x-4">
                            <div class="flex-shrink-0">
                                <div
                                    class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center"
                                >
                                    <span class="text-xl">👤</span>
                                </div>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center space-x-4">
                                    <h3 class="text-xl font-bold text-gray-900">
                                        {{ usuario.username }}
                                    </h3>
                                    <span class="text-gray-500">{{
                                        usuario.email
                                    }}</span>
                                </div>
                                <div
                                    v-if="tieneRolPrincipal"
                                    class="mt-2 flex items-center space-x-2"
                                >
                                    <span class="text-lg">{{
                                        getRolIcon(usuario.rol_principal!)
                                    }}</span>
                                    <span
                                        :class="
                                            getRolBadgeClass(
                                                usuario.rol_principal!,
                                            )
                                        "
                                        class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                    >
                                        {{
                                            getRolBadgeText(
                                                usuario.rol_principal!,
                                            )
                                        }}
                                        (Rol Principal)
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-6"
                >
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-purple-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-purple-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.total_roles }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Roles Asignados
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-blue-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-blue-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.modulos_acceso }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Módulos con Acceso
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-green-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-green-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 4v16m8-8H4"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.permisos_crear }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Permisos Crear
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-yellow-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-yellow-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.permisos_editar }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Permisos Editar
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-red-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-red-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.permisos_eliminar }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Permisos Eliminar
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Buscar por rol, menú o ruta..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="selectedModulo"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                >
                                    <option value="">Todos los módulos</option>
                                    <option
                                        v-for="rolPorModulo in rolesPorModulo"
                                        :key="rolPorModulo.modulo.id"
                                        :value="rolPorModulo.modulo.id"
                                    >
                                        {{ getModuloIcon(rolPorModulo.modulo) }}
                                        {{ rolPorModulo.modulo.nombre }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <button
                                    @click="clearFilters"
                                    class="px-3 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm"
                                >
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Roles by Module -->
                <div v-if="tieneRolesModulo" class="space-y-6">
                    <div
                        v-for="rolPorModulo in filteredRolesPorModulo"
                        :key="rolPorModulo.modulo.id"
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg"
                    >
                        <div class="p-6">
                            <!-- Module Header -->
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center space-x-3">
                                    <span class="text-3xl">{{
                                        getModuloIcon(rolPorModulo.modulo)
                                    }}</span>
                                    <div>
                                        <h3
                                            class="text-lg font-medium text-gray-900"
                                        >
                                            {{ rolPorModulo.modulo.nombre }}
                                        </h3>
                                        <div class="text-sm text-gray-500">
                                            {{ rolPorModulo.roles.length }}
                                            rol(es) asignado(s)
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <div
                                        v-if="rolPorModulo.modulo.color"
                                        :style="
                                            getModuloStyle(rolPorModulo.modulo)
                                        "
                                        class="px-2 py-1 text-xs font-medium rounded-full border"
                                    >
                                        {{ rolPorModulo.modulo.nombre }}
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm text-gray-500">
                                            Permisos totales
                                        </div>
                                        <div class="flex space-x-2">
                                            <span
                                                class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded"
                                            >
                                                Crear:
                                                {{
                                                    rolPorModulo
                                                        .permisos_totales.crear
                                                }}
                                            </span>
                                            <span
                                                class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded"
                                            >
                                                Editar:
                                                {{
                                                    rolPorModulo
                                                        .permisos_totales.editar
                                                }}
                                            </span>
                                            <span
                                                class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded"
                                            >
                                                Eliminar:
                                                {{
                                                    rolPorModulo
                                                        .permisos_totales
                                                        .eliminar
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Roles List -->
                            <div class="space-y-3">
                                <div
                                    v-for="rolAsignado in rolPorModulo.roles"
                                    :key="rolAsignado.id"
                                    class="border rounded-lg p-4 hover:bg-gray-50"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <div
                                            class="flex items-center space-x-4"
                                        >
                                            <span class="text-2xl">{{
                                                getMenuItemIcon(
                                                    rolAsignado.menu_item,
                                                )
                                            }}</span>
                                            <div>
                                                <div
                                                    class="font-medium text-gray-900"
                                                >
                                                    {{ rolAsignado.rol.nombre }}
                                                </div>
                                                <div
                                                    class="text-sm text-gray-500"
                                                >
                                                    {{
                                                        rolAsignado.menu_item
                                                            .etiqueta
                                                    }}
                                                    <span
                                                        v-if="
                                                            rolAsignado
                                                                .menu_item
                                                                .ruta_url
                                                        "
                                                        class="text-gray-400"
                                                    >
                                                        ({{
                                                            rolAsignado
                                                                .menu_item
                                                                .ruta_url
                                                        }})
                                                    </span>
                                                </div>
                                                <div
                                                    class="text-xs text-gray-400 mt-1"
                                                >
                                                    Asignado:
                                                    {{
                                                        formatFechaCorta(
                                                            rolAsignado.fecha_asignacion,
                                                        )
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                        <div
                                            class="flex items-center space-x-3"
                                        >
                                            <div
                                                class="flex items-center space-x-2"
                                            >
                                                <span
                                                    :class="
                                                        getPermissionBadgeClass(
                                                            rolAsignado.permisos
                                                                .per_crear,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{
                                                        getPermissionIcon(
                                                            rolAsignado.permisos
                                                                .per_crear,
                                                        )
                                                    }}
                                                    Crear
                                                </span>
                                                <span
                                                    :class="
                                                        getPermissionBadgeClass(
                                                            rolAsignado.permisos
                                                                .per_editar,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{
                                                        getPermissionIcon(
                                                            rolAsignado.permisos
                                                                .per_editar,
                                                        )
                                                    }}
                                                    Editar
                                                </span>
                                                <span
                                                    :class="
                                                        getPermissionBadgeClass(
                                                            rolAsignado.permisos
                                                                .per_eliminar,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{
                                                        getPermissionIcon(
                                                            rolAsignado.permisos
                                                                .per_eliminar,
                                                        )
                                                    }}
                                                    Eliminar
                                                </span>
                                            </div>
                                            <div class="text-right">
                                                <div
                                                    class="text-xs text-gray-500"
                                                >
                                                    {{
                                                        getPermissionCount(
                                                            rolAsignado.permisos,
                                                        )
                                                    }}
                                                    de 3
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-if="
                        !tieneRolesModulo || filteredRolesPorModulo.length === 0
                    "
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg"
                >
                    <div class="p-12 text-center">
                        <div class="text-gray-400">
                            <svg
                                class="mx-auto h-12 w-12"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"
                                />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">
                            No se encontraron roles asignados
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{
                                tieneRolesModulo
                                    ? "No hay roles que coincidan con los filtros seleccionados."
                                    : "No tienes roles asignados actualmente."
                            }}
                        </p>
                        <div v-if="search || selectedModulo" class="mt-6">
                            <button
                                @click="clearFilters"
                                class="inline-flex items-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 active:bg-purple-900 focus:outline-none focus:border-purple-900 focus:ring focus:ring-purple-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Limpiar Filtros
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Permission Summary -->
                <div
                    class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg"
                >
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Resumen de Permisos
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center">
                                <div
                                    :class="
                                        tienePermisosCrear
                                            ? 'bg-green-100 text-green-800'
                                            : 'bg-gray-100 text-gray-800'
                                    "
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{
                                        tienePermisosCrear ? "✅" : "❌"
                                    }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">
                                    Crear
                                </h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{
                                        tienePermisosCrear
                                            ? `${stats.permisos_crear} permisos`
                                            : "Sin permisos"
                                    }}
                                </p>
                            </div>
                            <div class="text-center">
                                <div
                                    :class="
                                        tienePermisosEditar
                                            ? 'bg-yellow-100 text-yellow-800'
                                            : 'bg-gray-100 text-gray-800'
                                    "
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{
                                        tienePermisosEditar ? "✅" : "❌"
                                    }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">
                                    Editar
                                </h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{
                                        tienePermisosEditar
                                            ? `${stats.permisos_editar} permisos`
                                            : "Sin permisos"
                                    }}
                                </p>
                            </div>
                            <div class="text-center">
                                <div
                                    :class="
                                        tienePermisosEliminar
                                            ? 'bg-red-100 text-red-800'
                                            : 'bg-gray-100 text-gray-800'
                                    "
                                    class="inline-flex items-center justify-center w-16 h-16 rounded-full mb-3"
                                >
                                    <span class="text-2xl">{{
                                        tienePermisosEliminar ? "✅" : "❌"
                                    }}</span>
                                </div>
                                <h4 class="text-lg font-medium text-gray-900">
                                    Eliminar
                                </h4>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{
                                        tienePermisosEliminar
                                            ? `${stats.permisos_eliminar} permisos`
                                            : "Sin permisos"
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Total de Permisos
                                    </h4>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Tienes {{ totalPermisos }} permisos
                                        activos en
                                        {{ stats.modulos_acceso }} módulos
                                    </p>
                                </div>
                                <div class="text-right">
                                    <div
                                        class="text-2xl font-bold text-gray-900"
                                    >
                                        {{ totalPermisos }}
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        Permisos totales
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div
                    class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg"
                >
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Acciones Rápidas
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <Link
                                :href="getRoute('profile.index')"
                                class="flex items-center justify-center px-4 py-3 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm font-medium"
                            >
                                <svg
                                    class="w-4 h-4 mr-2"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                    />
                                </svg>
                                Volver a Mi Perfil
                            </Link>
                            <Link
                                :href="getRoute('profile.edit')"
                                class="flex items-center justify-center px-4 py-3 bg-blue-100 text-blue-700 rounded-md hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium"
                            >
                                <svg
                                    class="w-4 h-4 mr-2"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Editar Información
                            </Link>
                            <Link
                                :href="getRoute('profile.change-password')"
                                class="flex items-center justify-center px-4 py-3 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                            >
                                <svg
                                    class="w-4 h-4 mr-2"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"
                                    />
                                </svg>
                                Cambiar Contraseña
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
