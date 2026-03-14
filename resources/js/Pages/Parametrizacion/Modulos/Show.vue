<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface MenuItem {
    id: number;
    etiqueta: string;
    descripcion: string | null;
    ruta_url: string | null;
    icono: string | null;
    es_cabecera: boolean;
    orden: number;
    activo: boolean;
    padre_etiqueta: string | null;
    tiene_hijos: boolean;
    es_hoja: boolean;
    nivel: number;
    ruta_completa_jerarquia: string;
    hijos_count: number;
}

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
    arbol_items: any[];
    created_at: string;
    updated_at: string;
    menu_items: MenuItem[];
}

interface Props {
    modulo: Module;
}

const props = defineProps<Props>();

// Computed properties
const hasMenuItems = computed(() => props.modulo.menu_items.length > 0);
const hasActiveItems = computed(() => props.modulo.tiene_items_activos);

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Funciones helper
const getModuleIcon = (module: Module) => {
    if (module.tiene_icono) {
        return module.icono;
    }
    return '📦';
};

const getModuleColor = (module: Module) => {
    return module.estilo_color;
};

const getMenuItemIcon = (item: MenuItem) => {
    if (item.icono) {
        return item.icono;
    }
    if (item.es_cabecera) {
        return 'fas fa-heading';
    }
    return 'fas fa-link';
};

const getItemBadgeClass = (item: MenuItem) => {
    if (!item.activo) return 'bg-gray-100 text-gray-800';
    if (item.es_cabecera) return 'bg-purple-100 text-purple-800';
    if (item.es_hoja) return 'bg-green-100 text-green-800';
    return 'bg-blue-100 text-blue-800';
};

const getItemBadgeText = (item: MenuItem) => {
    if (!item.activo) return 'Inactivo';
    if (item.es_cabecera) return 'Cabecera';
    if (item.es_hoja) return 'Ítem';
    return 'Padre';
};

const getItemsByLevel = (items: MenuItem[]) => {
    const grouped: { [key: number]: MenuItem[] } = {};
    items.forEach(item => {
        if (!grouped[item.nivel]) {
            grouped[item.nivel] = [];
        }
        grouped[item.nivel].push(item);
    });
    return grouped;
};
</script>

<template>
    <Head :title="`Módulo - ${modulo.nombre}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('parametrizacion.modulos.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Módulos
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detalles del Módulo: {{ modulo.nombre_con_icono }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Module Information -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información General
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="getRoute('parametrizacion.modulos.edit', modulo.id)"
                                    class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                >
                                    Editar
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Basic Information -->
                            <div class="space-y-4">
                                <div class="flex items-center space-x-3">
                                    <span class="text-3xl">{{ getModuleIcon(modulo) }}</span>
                                    <div>
                                        <div
                                            class="text-xl font-semibold"
                                            :style="{ color: getModuleColor(modulo) }"
                                        >
                                            {{ modulo.nombre }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: {{ modulo.id }}
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Orden</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ modulo.orden }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Icono</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ modulo.icono || 'Sin icono' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Color</label>
                                    <div class="mt-1 flex items-center space-x-2">
                                        <div
                                            v-if="modulo.tiene_color"
                                            class="w-6 h-6 rounded border border-gray-300"
                                            :style="{ backgroundColor: getModuleColor(modulo) }"
                                        ></div>
                                        <span class="text-sm text-gray-900">
                                            {{ modulo.color || 'Sin color' }}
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
                                            :class="modulo.es_activo 
                                                ? 'bg-green-100 text-green-800' 
                                                : 'bg-gray-100 text-gray-800'"
                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                        >
                                            {{ modulo.es_activo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Items de Menú</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ modulo.total_items }} total(es),
                                        {{ modulo.total_items_activos }} activo(s)
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Fecha de Creación</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ modulo.created_at }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Última Actualización</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ modulo.updated_at }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Menu Items Tree -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Items de Menú ({{ modulo.menu_items.length }})
                        </h3>

                        <div v-if="hasMenuItems" class="space-y-4">
                            <!-- Tree View -->
                            <div class="space-y-2">
                                <div
                                    v-for="item in modulo.menu_items"
                                    :key="item.id"
                                    class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
                                    :style="{ marginLeft: `${item.nivel * 24}px` }"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-lg">
                                                <i :class="getMenuItemIcon(item)"></i>
                                            </span>
                                            <div>
                                                <h4 class="text-md font-medium text-gray-900">
                                                    {{ item.etiqueta }}
                                                </h4>
                                                <p v-if="item.descripcion" class="text-sm text-gray-500">
                                                    {{ item.descripcion }}
                                                </p>
                                                <div class="flex items-center space-x-4 mt-1">
                                                    <span
                                                        :class="getItemBadgeClass(item)"
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{ getItemBadgeText(item) }}
                                                    </span>
                                                    <span class="text-xs text-gray-500">
                                                        Orden: {{ item.orden }}
                                                    </span>
                                                    <span v-if="item.padre_etiqueta" class="text-xs text-gray-500">
                                                        Padre: {{ item.padre_etiqueta }}
                                                    </span>
                                                    <span v-if="item.tiene_hijos" class="text-xs text-gray-500">
                                                        {{ item.hijos_count }} hijo(s)
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center space-x-2">
                                            <span
                                                v-if="item.ruta_url"
                                                class="text-xs text-blue-600 hover:text-blue-800"
                                            >
                                                <i class="fas fa-external-link-alt"></i>
                                            </span>
                                            <span class="text-xs text-gray-400">
                                                #{{ item.id }}
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Ruta jerárquica -->
                                    <div v-if="item.nivel > 0" class="mt-2 text-xs text-gray-500">
                                        {{ item.ruta_completa_jerarquia }}
                                    </div>
                                </div>
                            </div>

                            <!-- Statistics Summary -->
                            <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                                <h4 class="text-sm font-medium text-gray-700 mb-3">Resumen de Items:</h4>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                    <div class="text-center">
                                        <div class="text-lg font-semibold text-blue-600">
                                            {{ modulo.total_items }}
                                        </div>
                                        <div class="text-xs text-gray-500">Total</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-semibold text-green-600">
                                            {{ modulo.total_items_activos }}
                                        </div>
                                        <div class="text-xs text-gray-500">Activos</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-semibold text-purple-600">
                                            {{ modulo.menu_items.filter(i => i.es_cabecera).length }}
                                        </div>
                                        <div class="text-xs text-gray-500">Cabeceras</div>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-lg font-semibold text-orange-600">
                                            {{ modulo.menu_items.filter(i => i.es_hoja).length }}
                                        </div>
                                        <div class="text-xs text-gray-500">Hojas</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-8">
                            <div class="text-gray-400">
                                <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">Sin items de menú</h3>
                            <p class="mt-1 text-sm text-gray-500">Este módulo no tiene items de menú configurados.</p>
                            <div class="mt-6">
                                <Link
                                    :href="getRoute('parametrizacion.menu-items.create')"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300"
                                >
                                    Crear Primer Item
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
