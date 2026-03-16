<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Permiso {
    id: number;
    menu_item_id: number;
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
    permisos_texto: string;
    menu_item: {
        id: number;
        etiqueta: string;
        ruta_url: string | null;
        icono: string | null;
        es_cabecera: boolean;
    };
    created_at: string;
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
    created_at: string;
    updated_at: string;
}

interface Stats {
    total_roles: number;
    roles_activos: number;
    total_permisos: number;
    permisos_activos: number;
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

interface Props {
    roles: {
        data: Role[];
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
    stats: Stats;
    filters: {
        search?: string;
        activo?: string;
        tipo?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const activo = ref(props.filters.activo || "");
const tipo = ref(props.filters.tipo || "");

// Computed properties
const hasRoles = computed(() => props.roles.data.length > 0);

// Methods
const searchRoles = () => {
    router.get(
        getRoute("parametrizacion.role-menu-items.index"),
        {
            search: search.value || undefined,
            activo: activo.value || undefined,
            tipo: tipo.value || undefined,
            page: props.roles.meta.current_page,
        },
        { preserveState: true },
    );
};

const clearSearch = () => {
    search.value = "";
    activo.value = "";
    tipo.value = "";
    searchRoles();
};

const deleteRolePermissions = (role: Role) => {
    if (
        confirm(
            `¿Está seguro de eliminar todos los permisos del rol "${role.nombre_con_codigo}"?`,
        )
    ) {
        router.delete(
            getRoute("parametrizacion.role-menu-items.destroy", {
                id: role.id,
            }),
        );
    }
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const getRoleBadgeClass = (role: Role) => {
    if (role.es_admin) return "bg-red-100 text-red-800";
    if (role.es_contador) return "bg-blue-100 text-blue-800";
    if (role.es_empleado) return "bg-green-100 text-green-800";
    return "bg-gray-100 text-gray-800";
};

const getRoleBadgeText = (role: Role) => {
    if (role.es_admin) return "Administrador";
    if (role.es_contador) return "Contador";
    if (role.es_empleado) return "Empleado";
    return "General";
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission
        ? "bg-green-100 text-green-800"
        : "bg-gray-100 text-gray-600";
};

const getPermissionText = (hasPermission: boolean) => {
    return hasPermission ? "Sí" : "No";
};

const getPermissionIcon = (permission: Permiso) => {
    if (permission.menu_item.icono) {
        return permission.menu_item.icono;
    }
    if (permission.menu_item.es_cabecera) {
        return "fas fa-heading";
    }
    return "fas fa-link";
};

const hasActivePermissions = (role: Role) => {
    return role.menu_items.some(
        (p) => p.per_crear || p.per_editar || p.per_eliminar,
    );
};
</script>

<template>
    <Head title="Permisos de Roles" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Permisos de Roles
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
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
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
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
                                    Total Roles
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
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.roles_activos }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Roles Activos
                                </div>
                            </div>
                        </div>
                    </div>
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
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.total_permisos }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Total Permisos
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6"
                    >
                        <div class="flex items-center">
                            <div
                                class="flex-shrink-0 bg-orange-100 rounded-lg p-3"
                            >
                                <svg
                                    class="h-6 w-6 text-orange-600"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ stats.permisos_activos }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Permisos Activos
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Header Actions -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    Gestión de Permisos por Rol
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Administra los permisos de acceso para cada
                                    rol del sistema
                                </p>
                            </div>
                            <Link
                                :href="
                                    getRoute(
                                        'parametrizacion.role-menu-items.create',
                                    )
                                "
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Asignar Permisos
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <input
                                    v-model="search"
                                    @keyup.enter="searchRoles"
                                    type="text"
                                    placeholder="Buscar por código, nombre o descripción..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="activo"
                                    @change="searchRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los estados</option>
                                    <option value="1">Activos</option>
                                    <option value="0">Inactivos</option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="tipo"
                                    @change="searchRoles"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los tipos</option>
                                    <option value="admin">
                                        Administradores
                                    </option>
                                    <option value="contador">Contadores</option>
                                    <option value="empleado">Empleados</option>
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <button
                                    @click="searchRoles"
                                    class="px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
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

                <!-- Roles Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Lista de Roles y Permisos
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.roles.meta.total }} rol(es)
                                    encontrado(s)
                                </span>
                            </div>
                        </div>

                        <div v-if="hasRoles" class="divide-y divide-gray-200">
                            <div
                                v-for="role in props.roles.data"
                                :key="role.id"
                                class="px-6 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div
                                            class="flex items-center space-x-3"
                                        >
                                            <div>
                                                <h4
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{ role.nombre_con_codigo }}
                                                </h4>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    {{
                                                        role.descripcion ||
                                                        "Sin descripción"
                                                    }}
                                                </p>
                                                <div
                                                    class="flex items-center space-x-4 mt-1"
                                                >
                                                    <span
                                                        :class="
                                                            getRoleBadgeClass(
                                                                role,
                                                            )
                                                        "
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{
                                                            getRoleBadgeText(
                                                                role,
                                                            )
                                                        }}
                                                    </span>
                                                    <span
                                                        :class="
                                                            role.activo
                                                                ? 'bg-green-100 text-green-800'
                                                                : 'bg-gray-100 text-gray-800'
                                                        "
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{
                                                            role.activo
                                                                ? "Activo"
                                                                : "Inactivo"
                                                        }}
                                                    </span>
                                                    <span
                                                        class="text-xs text-gray-500"
                                                    >
                                                        {{
                                                            role.total_usuarios
                                                        }}
                                                        usuario(s)
                                                    </span>
                                                    <span
                                                        class="text-xs text-gray-500"
                                                    >
                                                        {{
                                                            role.total_permisos
                                                        }}
                                                        permiso(s)
                                                    </span>
                                                    <span
                                                        v-if="
                                                            hasActivePermissions(
                                                                role,
                                                            )
                                                        "
                                                        class="text-xs text-green-600 font-medium"
                                                    >
                                                        {{
                                                            role.total_permisos_activos
                                                        }}
                                                        activo(s)
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.role-menu-items.show',
                                                        { id: role.id },
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver Permisos
                                            </Link>
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.role-menu-items.edit',
                                                        { id: role.id },
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                Editar Permisos
                                            </Link>
                                            <button
                                                @click="
                                                    deleteRolePermissions(role)
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-red-100 text-red-700 rounded-md text-xs font-medium hover:bg-red-200 focus:outline-none focus:ring-2 focus:ring-red-500"
                                                :disabled="
                                                    role.total_permisos === 0
                                                "
                                            >
                                                Eliminar Permisos
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Recent Permissions Preview -->
                                <div
                                    v-if="role.menu_items.length > 0"
                                    class="mt-4 pl-4"
                                >
                                    <div class="text-sm text-gray-600 mb-2">
                                        Permisos recientes:
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <div
                                            v-for="permission in role.menu_items.slice(
                                                0,
                                                5,
                                            )"
                                            :key="permission.id"
                                            class="inline-flex items-center px-2 py-1 bg-gray-100 rounded text-xs"
                                        >
                                            <span class="mr-1">
                                                <i
                                                    :class="
                                                        getPermissionIcon(
                                                            permission,
                                                        )
                                                    "
                                                ></i>
                                            </span>
                                            {{ permission.menu_item.etiqueta }}
                                            <span class="ml-1 text-gray-500">
                                                ({{
                                                    permission.permisos_texto
                                                }})
                                            </span>
                                        </div>
                                        <span
                                            v-if="role.menu_items.length > 5"
                                            class="text-xs text-gray-500"
                                        >
                                            +{{ role.menu_items.length - 5 }}
                                            más
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="px-6 py-12 text-center">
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
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"
                                    />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron roles
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay roles disponibles para mostrar.
                            </p>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="hasRoles && props.roles.meta.last_page > 1"
                            class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6"
                        >
                            <div class="flex items-center justify-between">
                                <div
                                    class="flex-1 flex justify-between sm:hidden"
                                >
                                    <Link
                                        :href="props.roles.links.prev?.url"
                                        class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Anterior
                                    </Link>
                                    <Link
                                        :href="props.roles.links.next?.url"
                                        class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                    >
                                        Siguiente
                                    </Link>
                                </div>
                                <div
                                    class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p class="text-sm text-gray-700">
                                            Mostrando
                                            <span class="font-medium">{{
                                                props.roles.meta.from
                                            }}</span>
                                            a
                                            <span class="font-medium">{{
                                                props.roles.meta.to
                                            }}</span>
                                            de
                                            <span class="font-medium">{{
                                                props.roles.meta.total
                                            }}</span>
                                            resultados
                                        </p>
                                    </div>
                                    <div>
                                        <nav
                                            class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px"
                                        >
                                            <template
                                                v-for="link in props.roles.links
                                                    .links"
                                                :key="link.label"
                                            >
                                                <Link
                                                    v-if="link.url"
                                                    :href="link.url"
                                                    :class="{
                                                        'bg-blue-50 border-blue-500 text-blue-600':
                                                            link.active,
                                                        'bg-white border-gray-300 text-gray-500 hover:bg-gray-50':
                                                            !link.active,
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
        </div>
    </AuthenticatedLayout>
</template>
