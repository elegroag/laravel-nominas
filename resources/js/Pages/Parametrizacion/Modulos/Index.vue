<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Module {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    orden: number;
    activo: boolean;
    nombre_con_icono: string;
    total_items: number;
    total_items_activos: number;
    estilo_color: string;
    tiene_icono: boolean;
    tiene_color: boolean;
    tiene_items: boolean;
    tiene_items_activos: boolean;
    es_activo: boolean;
    es_inactivo: boolean;
    created_at: string;
    updated_at: string;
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
    modulos: {
        data: Module[];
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
    filters: {
        search?: string;
        estado?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const estado = ref(props.filters.estado || "");

// Computed properties
const hasModulos = computed(() => props.modulos.data.length > 0);

// Methods
const searchModulos = () => {
    router.get(
        getRoute("parametrizacion.modulos.index"),
        {
            search: search.value || undefined,
            estado: estado.value || undefined,
            page: props.modulos.meta.current_page,
        },
        { preserveState: true },
    );
};

const clearSearch = () => {
    search.value = "";
    estado.value = "";
    searchModulos();
};

const deleteModule = (module: Module) => {
    if (confirm(`¿Está seguro de eliminar el módulo "${module.nombre}"?`)) {
        router.delete(
            getRoute("parametrizacion.modulos.destroy", { id: module.id }),
        );
    }
};

const toggleStatus = (module: Module) => {
    router.post(
        getRoute("parametrizacion.modulos.toggle-status", { id: module.id }),
    );
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

const getModuleBadgeClass = (module: Module) => {
    return module.es_activo
        ? "bg-green-100 text-green-800"
        : "bg-gray-100 text-gray-800";
};

const getModuleBadgeText = (module: Module) => {
    return module.es_activo ? "Activo" : "Inactivo";
};

const getModuleIcon = (module: Module) => {
    if (module.tiene_icono) {
        return module.icono;
    }
    return "📦";
};

const getModuleColor = (module: Module) => {
    return module.estilo_color;
};
</script>

<template>
    <Head title="Módulos" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Módulos del Sistema
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Header Actions -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    Gestión de Módulos
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Administra los módulos principales del
                                    sistema
                                </p>
                            </div>
                            <Link
                                :href="
                                    getRoute('parametrizacion.modulos.create')
                                "
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Nuevo Módulo
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div class="flex items-center space-x-4">
                            <div class="flex-1">
                                <input
                                    v-model="search"
                                    @keyup.enter="searchModulos"
                                    type="text"
                                    placeholder="Buscar por nombre, icono o color..."
                                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                            <select
                                v-model="estado"
                                @change="searchModulos"
                                class="px-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                            >
                                <option value="">Todos los estados</option>
                                <option value="activo">Activos</option>
                                <option value="inactivo">Inactivos</option>
                            </select>
                            <button
                                @click="searchModulos"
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

                <!-- Modules Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Lista de Módulos
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.modulos.meta.total }} módulo(s)
                                    encontrado(s)
                                </span>
                            </div>
                        </div>

                        <div v-if="hasModulos" class="divide-y divide-gray-200">
                            <div
                                v-for="modulo in props.modulos.data"
                                :key="modulo.id"
                                class="px-6 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div
                                            class="flex items-center space-x-3"
                                        >
                                            <div
                                                class="flex items-center space-x-2"
                                            >
                                                <span
                                                    v-if="modulo.tiene_color"
                                                    class="inline-block w-4 h-4 rounded"
                                                    :style="{
                                                        backgroundColor:
                                                            getModuleColor(
                                                                modulo,
                                                            ),
                                                    }"
                                                ></span>
                                                <span class="text-2xl">{{
                                                    getModuleIcon(modulo)
                                                }}</span>
                                            </div>
                                            <div>
                                                <h4
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{
                                                        modulo.nombre_con_icono
                                                    }}
                                                </h4>
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    Orden: {{ modulo.orden }} |
                                                    <span class="font-medium">{{
                                                        modulo.total_items
                                                    }}</span>
                                                    items totales,
                                                    <span class="font-medium">{{
                                                        modulo.total_items_activos
                                                    }}</span>
                                                    activos
                                                </p>
                                            </div>
                                            <span
                                                :class="
                                                    getModuleBadgeClass(modulo)
                                                "
                                                class="px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getModuleBadgeText(modulo) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.modulos.show',
                                                        modulo.id,
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver
                                            </Link>
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.modulos.edit',
                                                        modulo.id,
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                Editar
                                            </Link>
                                            <button
                                                @click="toggleStatus(modulo)"
                                                :class="
                                                    modulo.es_activo
                                                        ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200'
                                                        : 'bg-green-100 text-green-700 hover:bg-green-200'
                                                "
                                                class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium focus:outline-none focus:ring-2"
                                            >
                                                {{
                                                    modulo.es_activo
                                                        ? "Desactivar"
                                                        : "Activar"
                                                }}
                                            </button>
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.modulos.show',
                                                        modulo.id,
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Eliminar
                                            </Link>
                                        </div>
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
                                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                    />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron módulos
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay módulos registrados o no coinciden con la
                                búsqueda.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="
                                        getRoute(
                                            'parametrizacion.modulos.create',
                                        )
                                    "
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                >
                                    Crear Primer Módulo
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="hasModulos && props.modulos.meta.last_page > 1"
                        class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <Link
                                    :href="props.modulos.links.prev?.url"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    :href="props.modulos.links.next?.url"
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
                                            props.modulos.meta.from
                                        }}</span>
                                        a
                                        <span class="font-medium">{{
                                            props.modulos.meta.to
                                        }}</span>
                                        de
                                        <span class="font-medium">{{
                                            props.modulos.meta.total
                                        }}</span>
                                        resultados
                                    </p>
                                </div>
                                <div>
                                    <nav
                                        class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px"
                                    >
                                        <template
                                            v-for="link in props.modulos.links"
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
    </AuthenticatedLayout>
</template>
