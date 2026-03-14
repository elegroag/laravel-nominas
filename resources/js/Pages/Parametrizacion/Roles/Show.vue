<script setup lang="ts">
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Usuario {
    id: number;
    nombre: string;
    email: string;
}

interface Permiso {
    menu_item_id: number;
    etiqueta: string;
    ruta_url: string;
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
}

interface ModuloPermisos {
    modulo: string;
    items: Permiso[];
}

interface Role {
    id: number;
    codigo: string;
    nombre: string;
    descripcion: string | null;
    nombre_con_codigo: string;
    descripcion_corta: string;
    total_usuarios: number;
    total_permisos: number;
    es_admin: boolean;
    es_contador: boolean;
    es_empleado: boolean;
    usuarios: Usuario[];
    permisos_por_modulo: ModuloPermisos[];
    modulos_permitidos: any[];
    created_at: string;
    updated_at: string;
}

interface Props {
    rol: Role;
}

const props = defineProps<Props>();

// Computed properties
const hasUsuarios = computed(() => props.rol.usuarios.length > 0);
const hasPermisos = computed(() => props.rol.permisos_por_modulo.length > 0);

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

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};
</script>

<template>
    <Head :title="`Rol - ${rol.nombre_con_codigo}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('parametrizacion.roles.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Roles
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detalles del Rol: {{ rol.nombre_con_codigo }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Role Information -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información General
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="
                                        getRoute(
                                            'parametrizacion.roles.edit',
                                            rol.id,
                                        )
                                    "
                                    class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    Editar
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Basic Information -->
                            <div class="space-y-4">
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >ID</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.id }}
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Código</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.codigo }}
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Nombre</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.nombre }}
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Descripción</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{
                                            rol.descripcion || "Sin descripción"
                                        }}
                                    </p>
                                </div>
                            </div>

                            <!-- Statistics -->
                            <div class="space-y-4">
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Tipo de Rol</label
                                    >
                                    <div class="mt-1">
                                        <span
                                            :class="getRoleBadgeClass(rol)"
                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                        >
                                            {{ getRoleBadgeText(rol) }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Usuarios Asignados</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.total_usuarios }} usuario(s)
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Permisos Configurados</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.total_permisos }} permiso(s)
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700"
                                        >Fecha de Creación</label
                                    >
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ rol.created_at }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Usuarios Asignados -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Usuarios Asignados ({{ rol.usuarios.length }})
                        </h3>

                        <div v-if="hasUsuarios" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                        >
                                            Nombre
                                        </th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                        >
                                            Email
                                        </th>
                                        <th
                                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                        >
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="bg-white divide-y divide-gray-200"
                                >
                                    <tr
                                        v-for="usuario in rol.usuarios"
                                        :key="usuario.id"
                                    >
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"
                                        >
                                            {{ usuario.nombre }}
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"
                                        >
                                            {{ usuario.email }}
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"
                                        >
                                            <button
                                                class="text-blue-600 hover:text-blue-900"
                                            >
                                                Ver Perfil
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="text-center py-8">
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
                                Sin usuarios
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Este rol no tiene usuarios asignados.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Permisos por Módulo -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Permisos por Módulo ({{
                                rol.permisos_por_modulo.length
                            }})
                        </h3>

                        <div v-if="hasPermisos" class="space-y-6">
                            <div
                                v-for="modulo in rol.permisos_por_modulo"
                                :key="modulo.modulo"
                                class="border border-gray-200 rounded-lg"
                            >
                                <div
                                    class="bg-gray-50 px-4 py-3 border-b border-gray-200"
                                >
                                    <h4
                                        class="text-md font-medium text-gray-900"
                                    >
                                        {{ modulo.modulo }}
                                    </h4>
                                </div>
                                <div class="p-4">
                                    <div class="overflow-x-auto">
                                        <table
                                            class="min-w-full divide-y divide-gray-200"
                                        >
                                            <thead class="bg-gray-50">
                                                <tr>
                                                    <th
                                                        class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase"
                                                    >
                                                        Menú
                                                    </th>
                                                    <th
                                                        class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase"
                                                    >
                                                        Crear
                                                    </th>
                                                    <th
                                                        class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase"
                                                    >
                                                        Editar
                                                    </th>
                                                    <th
                                                        class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase"
                                                    >
                                                        Eliminar
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody
                                                class="bg-white divide-y divide-gray-200"
                                            >
                                                <tr
                                                    v-for="item in modulo.items"
                                                    :key="item.menu_item_id"
                                                >
                                                    <td
                                                        class="px-4 py-2 text-sm text-gray-900"
                                                    >
                                                        {{ item.etiqueta }}
                                                    </td>
                                                    <td
                                                        class="px-4 py-2 text-center"
                                                    >
                                                        <span
                                                            :class="
                                                                getPermissionBadgeClass(
                                                                    item.per_crear,
                                                                )
                                                            "
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{
                                                                getPermissionText(
                                                                    item.per_crear,
                                                                )
                                                            }}
                                                        </span>
                                                    </td>
                                                    <td
                                                        class="px-4 py-2 text-center"
                                                    >
                                                        <span
                                                            :class="
                                                                getPermissionBadgeClass(
                                                                    item.per_editar,
                                                                )
                                                            "
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{
                                                                getPermissionText(
                                                                    item.per_editar,
                                                                )
                                                            }}
                                                        </span>
                                                    </td>
                                                    <td
                                                        class="px-4 py-2 text-center"
                                                    >
                                                        <span
                                                            :class="
                                                                getPermissionBadgeClass(
                                                                    item.per_eliminar,
                                                                )
                                                            "
                                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                                        >
                                                            {{
                                                                getPermissionText(
                                                                    item.per_eliminar,
                                                                )
                                                            }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-8">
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
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"
                                    />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                Sin permisos
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Este rol no tiene permisos configurados.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="
                                        getRoute(
                                            'parametrizacion.role-menu-items.index',
                                            rol.id,
                                        )
                                    "
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300"
                                >
                                    Configurar Permisos
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
