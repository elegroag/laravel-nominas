<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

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
    created_at: string;
    updated_at: string;
}

interface Props {
    roles: {
        data: Role[];
        links: any[];
        meta: {
            current_page: number;
            from: number;
            last_page: number;
            per_page: number;
            to: number;
            total: number;
        };
    };
    filters: {
        search?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || '');

// Computed properties
const hasRoles = computed(() => props.roles.data.length > 0);

// Methods
const searchRoles = () => {
    router.get(
        route('parametrizacion.roles.index'),
        { search: search.value },
        { preserveState: true }
    );
};

const clearSearch = () => {
    search.value = '';
    searchRoles();
};

const deleteRole = (role: Role) => {
    if (confirm(`¿Está seguro de eliminar el rol "${role.nombre_con_codigo}"?`)) {
        router.delete(route('parametrizacion.roles.destroy', role.id));
    }
};

const getRoleBadgeClass = (role: Role) => {
    if (role.es_admin) return 'bg-red-100 text-red-800';
    if (role.es_contador) return 'bg-blue-100 text-blue-800';
    if (role.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRoleBadgeText = (role: Role) => {
    if (role.es_admin) return 'Administrador';
    if (role.es_contador) return 'Contador';
    if (role.es_empleado) return 'Empleado';
    return 'General';
};
</script>

<template>
    <Head title="Roles" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Roles del Sistema
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Header Actions -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    Gestión de Roles
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Administra los roles y permisos del sistema
                                </p>
                            </div>
                            <Link
                                :href="route('parametrizacion.roles.create')"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Nuevo Rol
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center space-x-4">
                            <div class="flex-1">
                                <input
                                    v-model="search"
                                    @keyup.enter="searchRoles"
                                    type="text"
                                    placeholder="Buscar por código, nombre o descripción..."
                                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                            <button
                                @click="searchRoles"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                Buscar
                            </button>
                            <button
                                @click="clearSearch"
                                class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500"
                            >
                                Limpiar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Roles Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Lista de Roles
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.roles.meta.total }} rol(es) encontrado(s)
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
                                        <div class="flex items-center space-x-3">
                                            <div>
                                                <h4 class="text-lg font-medium text-gray-900">
                                                    {{ role.nombre_con_codigo }}
                                                </h4>
                                                <p class="text-sm text-gray-500">
                                                    {{ role.descripcion_corta }}
                                                </p>
                                            </div>
                                            <span
                                                :class="getRoleBadgeClass(role)"
                                                class="px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getRoleBadgeText(role) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="text-right mr-4">
                                            <div class="text-sm text-gray-500">
                                                <span class="font-medium">{{ role.total_usuarios }}</span> usuario(s)
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <span class="font-medium">{{ role.total_permisos }}</span> permiso(s)
                                            </div>
                                        </div>
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="route('parametrizacion.roles.show', role.id)"
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver
                                            </Link>
                                            <Link
                                                :href="route('parametrizacion.roles.edit', role.id)"
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                Editar
                                            </Link>
                                            <button
                                                @click="deleteRole(role)"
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
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron roles
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay roles registrados o no coinciden con la búsqueda.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="route('parametrizacion.roles.create')"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                >
                                    Crear Primer Rol
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="hasRoles && props.roles.meta.last_page > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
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
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Mostrando
                                        <span class="font-medium">{{ props.roles.meta.from }}</span>
                                        a
                                        <span class="font-medium">{{ props.roles.meta.to }}</span>
                                        de
                                        <span class="font-medium">{{ props.roles.meta.total }}</span>
                                        resultados
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                        <template v-for="link in props.roles.links" :key="link.label">
                                            <Link
                                                v-if="link.url"
                                                :href="link.url"
                                                :class="{
                                                    'bg-blue-50 border-blue-500 text-blue-600': link.active,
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
