<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface MenuItem {
    id: number;
    modulo_id: number;
    modulo_nombre: string;
    padre_id: number | null;
    padre_etiqueta: string | null;
    etiqueta: string;
    descripcion: string | null;
    controller: string | null;
    action: string | null;
    ruta_url: string | null;
    icono: string | null;
    es_cabecera: boolean;
    orden: number;
    activo: boolean;
    etiqueta_con_icono: string;
    ruta_completa: string;
    nivel: number;
    es_hoja: boolean;
    tiene_hijos: boolean;
    es_raiz: boolean;
    tiene_icono: boolean;
    tiene_ruta: boolean;
    total_hijos: number;
    total_permisos: number;
    created_at: string;
    updated_at: string;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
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
    menuItems: {
        data: MenuItem[];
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
    modulos: Modulo[];
    filters: {
        search?: string;
        modulo_id?: string;
        activo?: string;
        tipo?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const moduloId = ref(props.filters.modulo_id || "");
const activo = ref(props.filters.activo || "");
const tipo = ref(props.filters.tipo || "");

// Computed properties
const hasMenuItems = computed(() => props.menuItems.data.length > 0);

// Methods
const searchMenuItems = () => {
    router.get(
        getRoute("parametrizacion.menu-items.index"),
        {
            search: search.value || undefined,
            modulo_id: moduloId.value || undefined,
            activo: activo.value || undefined,
            tipo: tipo.value || undefined,
            page: props.menuItems.meta.current_page,
        },
        { preserveState: true },
    );
};

const clearSearch = () => {
    search.value = "";
    moduloId.value = "";
    activo.value = "";
    tipo.value = "";
    searchMenuItems();
};

const deleteMenuItem = (menuItem: MenuItem) => {
    if (confirm(`¿Está seguro de eliminar el item "${menuItem.etiqueta}"?`)) {
        router.delete(
            getRoute("parametrizacion.menu-items.destroy", { id: menuItem.id }),
        );
    }
};

const toggleStatus = (menuItem: MenuItem) => {
    router.post(
        getRoute("parametrizacion.menu-items.toggle-status", {
            id: menuItem.id,
        }),
    );
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const getMenuItemBadgeClass = (menuItem: MenuItem) => {
    if (!menuItem.activo) return "bg-gray-100 text-gray-800";
    if (menuItem.es_cabecera) return "bg-purple-100 text-purple-800";
    if (menuItem.es_hoja) return "bg-green-100 text-green-800";
    return "bg-blue-100 text-blue-800";
};

const getMenuItemBadgeText = (menuItem: MenuItem) => {
    if (!menuItem.activo) return "Inactivo";
    if (menuItem.es_cabecera) return "Cabecera";
    if (menuItem.es_hoja) return "Ítem";
    return "Padre";
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    if (menuItem.icono) {
        return menuItem.icono;
    }
    if (menuItem.es_cabecera) {
        return "fas fa-heading";
    }
    return "fas fa-link";
};

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || "📦";
};

const getIndentation = (level: number) => {
    return level * 24;
};

const getTreeIcon = (menuItem: MenuItem) => {
    if (menuItem.es_hoja) return "├── ";
    if (menuItem.nivel === 0) return "📁 ";
    return "├── ";
};
</script>

<template>
    <Head title="Items de Menú" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Items de Menú del Sistema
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
                                    Gestión de Items de Menú
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Administra los items de menú jerárquicos del
                                    sistema
                                </p>
                            </div>
                            <Link
                                :href="
                                    getRoute(
                                        'parametrizacion.menu-items.create',
                                    )
                                "
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Nuevo Item
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <div
                            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4"
                        >
                            <div>
                                <input
                                    v-model="search"
                                    @keyup.enter="searchMenuItems"
                                    type="text"
                                    placeholder="Buscar por etiqueta, descripción..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="moduloId"
                                    @change="searchMenuItems"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los módulos</option>
                                    <option
                                        v-for="modulo in modulos"
                                        :key="modulo.id"
                                        :value="modulo.id"
                                    >
                                        {{ getModuloIcon(modulo) }}
                                        {{ modulo.nombre }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="activo"
                                    @change="searchMenuItems"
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
                                    @change="searchMenuItems"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los tipos</option>
                                    <option value="cabecera">Cabeceras</option>
                                    <option value="item">Items</option>
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <button
                                    @click="searchMenuItems"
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

                <!-- Menu Items Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Lista de Items de Menú
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.menuItems.meta.total }} item(s)
                                    encontrado(s)
                                </span>
                            </div>
                        </div>

                        <div
                            v-if="hasMenuItems"
                            class="divide-y divide-gray-200"
                        >
                            <div
                                v-for="menuItem in props.menuItems.data"
                                :key="menuItem.id"
                                class="px-6 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div
                                            class="flex items-center space-x-3"
                                        >
                                            <!-- Indentación por nivel -->
                                            <div
                                                class="flex items-center"
                                                :style="{
                                                    marginLeft: `${getIndentation(menuItem.nivel)}px`,
                                                }"
                                            >
                                                <span class="text-lg">
                                                    <i
                                                        :class="
                                                            getMenuItemIcon(
                                                                menuItem,
                                                            )
                                                        "
                                                    ></i>
                                                </span>
                                                <div>
                                                    <h4
                                                        class="text-lg font-medium text-gray-900"
                                                    >
                                                        {{
                                                            menuItem.etiqueta_con_icono
                                                        }}
                                                    </h4>
                                                    <p
                                                        class="text-sm text-gray-500"
                                                    >
                                                        {{
                                                            getTreeIcon(
                                                                menuItem,
                                                            )
                                                        }}
                                                        {{
                                                            menuItem.modulo_nombre
                                                        }}
                                                        <span
                                                            v-if="
                                                                menuItem.padre_etiqueta
                                                            "
                                                        >
                                                            >
                                                            {{
                                                                menuItem.padre_etiqueta
                                                            }}</span
                                                        >
                                                        | Orden:
                                                        {{ menuItem.orden }}
                                                        <span
                                                            v-if="
                                                                menuItem.ruta_url
                                                            "
                                                        >
                                                            |
                                                            {{
                                                                menuItem.ruta_url
                                                            }}</span
                                                        >
                                                    </p>
                                                    <p
                                                        v-if="
                                                            menuItem.descripcion
                                                        "
                                                        class="text-sm text-gray-400"
                                                    >
                                                        {{
                                                            menuItem.descripcion
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                            <span
                                                :class="
                                                    getMenuItemBadgeClass(
                                                        menuItem,
                                                    )
                                                "
                                                class="px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{
                                                    getMenuItemBadgeText(
                                                        menuItem,
                                                    )
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="text-right mr-4">
                                            <div class="text-sm text-gray-500">
                                                <span class="font-medium">{{
                                                    menuItem.total_hijos
                                                }}</span>
                                                hijo(s)
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <span class="font-medium">{{
                                                    menuItem.total_permisos
                                                }}</span>
                                                permiso(s)
                                            </div>
                                        </div>
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.menu-items.show',
                                                        { id: menuItem.id },
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver
                                            </Link>
                                            <Link
                                                :href="
                                                    getRoute(
                                                        'parametrizacion.menu-items.edit',
                                                        { id: menuItem.id },
                                                    )
                                                "
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                Editar
                                            </Link>
                                            <button
                                                @click="toggleStatus(menuItem)"
                                                :class="
                                                    menuItem.activo
                                                        ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200'
                                                        : 'bg-green-100 text-green-700 hover:bg-green-200'
                                                "
                                                class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium focus:outline-none focus:ring-2"
                                            >
                                                {{
                                                    menuItem.activo
                                                        ? "Desactivar"
                                                        : "Activar"
                                                }}
                                            </button>
                                            <button
                                                @click="
                                                    deleteMenuItem(menuItem)
                                                "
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
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron items de menú
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay items de menú registrados o no coinciden
                                con la búsqueda.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="
                                        getRoute(
                                            'parametrizacion.menu-items.create',
                                        )
                                    "
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                >
                                    Crear Primer Item
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="
                            hasMenuItems && props.menuItems.meta.last_page > 1
                        "
                        class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <Link
                                    :href="props.menuItems.links.prev?.url"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    :href="props.menuItems.links.next?.url"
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
                                            props.menuItems.meta.from
                                        }}</span>
                                        a
                                        <span class="font-medium">{{
                                            props.menuItems.meta.to
                                        }}</span>
                                        de
                                        <span class="font-medium">{{
                                            props.menuItems.meta.total
                                        }}</span>
                                        resultados
                                    </p>
                                </div>
                                <div>
                                    <nav
                                        class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px"
                                    >
                                        <template
                                            v-for="link in props.menuItems.links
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
    </AuthenticatedLayout>
</template>
