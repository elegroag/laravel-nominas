<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Hijo {
    id: number;
    etiqueta: string;
    descripcion: string | null;
    ruta_url: string | null;
    icono: string | null;
    orden: number;
    activo: boolean;
    es_cabecera: boolean;
    etiqueta_con_icono: string;
}

interface Permiso {
    rol_id: number;
    rol_nombre: string;
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
    permisos_texto: string;
}

interface MenuItem {
    id: number;
    modulo_id: number;
    modulo: {
        id: number;
        nombre: string;
        icono: string | null;
        color: string | null;
    };
    padre_id: number | null;
    padre: {
        id: number;
        etiqueta: string;
        modulo_id: number;
    } | null;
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
    ruta_completa_jerarquia: string;
    hijos: Hijo[];
    permisos: Permiso[];
    created_at: string;
    updated_at: string;
}

interface Props {
    menuItem: MenuItem;
}

const props = defineProps<Props>();

// Computed properties
const hasHijos = computed(() => props.menuItem.hijos.length > 0);
const hasPermisos = computed(() => props.menuItem.permisos.length > 0);
const tieneRutaCompleta = computed(() => props.menuItem.ruta_completa || (props.menuItem.controller && props.menuItem.action));

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const getMenuItemIcon = (menuItem: MenuItem) => {
    if (menuItem.icono) {
        return menuItem.icono;
    }
    if (menuItem.es_cabecera) {
        return 'fas fa-heading';
    }
    return 'fas fa-link';
};

const getModuloIcon = (modulo: MenuItem['modulo']) => {
    return modulo.icono || '📦';
};

const getModuloColor = (modulo: MenuItem['modulo']) => {
    return modulo.color || '#000';
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-600';
};

const getPermissionText = (hasPermission: boolean) => {
    return hasPermission ? 'Sí' : 'No';
};

const getMenuItemBadgeClass = (menuItem: MenuItem) => {
    if (!menuItem.activo) return 'bg-gray-100 text-gray-800';
    if (menuItem.es_cabecera) return 'bg-purple-100 text-purple-800';
    if (menuItem.es_hoja) return 'bg-green-100 text-green-800';
    return 'bg-blue-100 text-blue-800';
};

const getMenuItemBadgeText = (menuItem: MenuItem) => {
    if (!menuItem.activo) return 'Inactivo';
    if (menuItem.es_cabecera) return 'Cabecera';
    if (menuItem.es_hoja) return 'Ítem';
    return 'Padre';
};

const getIndentation = (level: number) => {
    return level * 24;
};
</script>

<template>
    <Head :title="`Item de Menú - ${menuItem.etiqueta}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('parametrizacion.menu-items.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Items de Menú
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detalles del Item de Menú: {{ menuItem.etiqueta_con_icono }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- MenuItem Information -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-medium text-gray-900">
                                Información General
                            </h3>
                            <div class="flex space-x-2">
                                <Link
                                    :href="getRoute('parametrizacion.menu-items.edit', menuItem.id)"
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
                                    <span class="text-3xl">
                                        <i :class="getMenuItemIcon(menuItem)"></i>
                                    </span>
                                    <div>
                                        <div class="text-xl font-semibold">
                                            {{ menuItem.etiqueta }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            ID: {{ menuItem.id }}
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Módulo</label>
                                    <div class="mt-1 flex items-center space-x-2">
                                        <span class="text-lg">{{ getModuloIcon(menuItem.modulo) }}</span>
                                        <div>
                                            <div class="font-medium" :style="{ color: getModuloColor(menuItem.modulo) }">
                                                {{ menuItem.modulo.nombre }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                ID: {{ menuItem.modulo.id }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Jerarquía</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.ruta_completa_jerarquia }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Descripción</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.descripcion || 'Sin descripción' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Technical Information -->
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Estado</label>
                                    <div class="mt-1">
                                        <span
                                            :class="getMenuItemBadgeClass(menuItem)"
                                            class="px-2 py-1 text-xs font-medium rounded-full"
                                        >
                                            {{ getMenuItemBadgeText(menuItem) }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Orden</label>
                                    <p class="mt-1 text-sm text-gray-900">{{ menuItem.orden }}</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Nivel</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        Nivel {{ menuItem.nivel }} 
                                        <span class="text-gray-500">
                                            ({{ menuItem.es_raiz ? 'Raíz' : menuItem.es_hoja ? 'Hoja' : 'Padre' }})
                                        </span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Ruta</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.ruta_url || `${menuItem.controller}@${menuItem.action}` || 'Sin ruta' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Icono</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.icono || 'Sin icono' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Technical Details -->
                        <div class="mt-6 pt-6 border-t">
                            <h4 class="text-md font-medium text-gray-900 mb-3">Detalles Técnicos</h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Controller</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.controller || 'No especificado' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Action</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.action || 'No especificado' }}
                                    </p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Ruta Completa</label>
                                    <p class="mt-1 text-sm text-gray-900">
                                        {{ menuItem.ruta_completa || 'Generada automáticamente' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Children Tree -->
                <div v-if="hasHijos" class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Items Hijos ({{ menuItem.hijos.length }})
                        </h3>
                        
                        <div class="space-y-2">
                            <div
                                v-for="hijo in menuItem.hijos"
                                :key="hijo.id"
                                class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <span class="text-lg">
                                            <i :class="hijo.icono || (hijo.es_cabecera ? 'fas fa-heading' : 'fas fa-link')"></i>
                                        </span>
                                        <div>
                                            <h4 class="text-md font-medium text-gray-900">
                                                {{ hijo.etiqueta_con_icono }}
                                            </h4>
                                            <p v-if="hijo.descripcion" class="text-sm text-gray-500">
                                                {{ hijo.descripcion }}
                                            </p>
                                            <div class="flex items-center space-x-4 mt-1">
                                                <span
                                                    :class="hijo.activo 
                                                        ? 'bg-green-100 text-green-800' 
                                                        : 'bg-gray-100 text-gray-800'"
                                                    class="px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{ hijo.activo ? 'Activo' : 'Inactivo' }}
                                                </span>
                                                <span
                                                    :class="hijo.es_cabecera 
                                                        ? 'bg-purple-100 text-purple-800' 
                                                        : 'bg-blue-100 text-blue-800'"
                                                    class="px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{ hijo.es_cabecera ? 'Cabecera' : 'Ítem' }}
                                                </span>
                                                <span class="text-xs text-gray-500">
                                                    Orden: {{ hijo.orden }}
                                                </span>
                                                <span v-if="hijo.ruta_url" class="text-xs text-blue-600">
                                                    <i class="fas fa-external-link-alt"></i> {{ hijo.ruta_url }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <Link
                                            :href="getRoute('parametrizacion.menu-items.show', hijo.id)"
                                            class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                        >
                                            Ver
                                        </Link>
                                        <span class="text-xs text-gray-400">
                                            #{{ hijo.id }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permissions -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Permisos Asignados ({{ menuItem.permisos.length }})
                        </h3>

                        <div v-if="hasPermisos" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Rol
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
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-for="permiso in menuItem.permisos" :key="permiso.rol_id">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                            {{ permiso.rol_nombre }}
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
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-else class="text-center py-8">
                            <div class="text-gray-400">
                                <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">Sin permisos asignados</h3>
                            <p class="mt-1 text-sm text-gray-500">Este item de menú no tiene permisos configurados.</p>
                            <div class="mt-6">
                                <Link
                                    :href="getRoute('parametrizacion.role-menu-items.index', menuItem.id)"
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
