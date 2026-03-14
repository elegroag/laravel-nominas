<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Role {
    id: number;
    codigo: string;
    nombre: string;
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
    nivel: number;
    tiene_hijos: boolean;
    ruta_completa_jerarquia: string;
    per_crear: boolean;
    per_editar: boolean;
    per_eliminar: boolean;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    menu_items: MenuItem[];
}

interface Props {
    rol: {
        id: number;
        codigo: string;
        nombre: string;
        descripcion: string | null;
        es_admin: boolean;
        es_contador: boolean;
        es_empleado: boolean;
    };
    roles: Role[];
    menuItemsPorModulo: Modulo[];
}

const props = defineProps<Props>();

const form = useForm({
    permisos: [] as Array<{
        menu_item_id: number;
        per_crear: boolean;
        per_editar: boolean;
        per_eliminar: boolean;
    }>,
});

// Inicializar permisos existentes
props.menuItemsPorModulo.forEach(modulo => {
    modulo.menu_items.forEach(menuItem => {
        form.permisos.push({
            menu_item_id: menuItem.id,
            per_crear: menuItem.per_crear,
            per_editar: menuItem.per_editar,
            per_eliminar: menuItem.per_eliminar,
        });
    });
});

const submit = () => {
    // Filtrar permisos que tienen al menos un permiso activo
    const permisosActivos = form.permisos.filter(p => p.per_crear || p.per_editar || p.per_eliminar);
    
    form.permisos = permisosActivos;
    form.put(getRoute('parametrizacion.role-menu-items.update', { id: props.rol.id }));
};

const cancel = () => {
    router.get(getRoute('parametrizacion.role-menu-items.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const totalMenuItems = computed(() => {
    return props.menuItemsPorModulo.reduce((total, modulo) => total + modulo.menu_items.length, 0);
});

const permisosSeleccionados = computed(() => {
    return form.permisos.filter(p => p.per_crear || p.per_editar || p.per_eliminar).length;
});

const permisosIniciales = computed(() => {
    return props.menuItemsPorModulo.reduce((total, modulo) => {
        return total + modulo.menu_items.filter(item => 
            item.per_crear || item.per_editar || item.per_eliminar
        ).length;
    }, 0);
});

// Helper functions
const getRoleIcon = (rol: Props['rol']) => {
    if (rol.es_admin) return '👑';
    if (rol.es_contador) return '🧮';
    if (rol.es_empleado) return '👤';
    return '👥';
};

const getRoleBadgeClass = (rol: Props['rol']) => {
    if (rol.es_admin) return 'bg-red-100 text-red-800';
    if (rol.es_contador) return 'bg-blue-100 text-blue-800';
    if (rol.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRoleBadgeText = (rol: Props['rol']) => {
    if (rol.es_admin) return 'Administrador';
    if (rol.es_contador) return 'Contador';
    if (rol.es_empleado) return 'Empleado';
    return 'General';
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    if (menuItem.icono) return menuItem.icono;
    if (menuItem.es_cabecera) return 'fas fa-heading';
    return 'fas fa-link';
};

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || '📦';
};

const getModuloColor = (modulo: Modulo) => {
    return modulo.color || '#000';
};

const getIndentation = (nivel: number) => {
    return nivel * 24;
};

// Funciones para manejo de permisos
const togglePermission = (menuItemId: number, permission: 'per_crear' | 'per_editar' | 'per_eliminar') => {
    const permiso = form.permisos.find(p => p.menu_item_id === menuItemId);
    if (permiso) {
        permiso[permission] = !permiso[permission];
    }
};

const toggleAllPermissions = (menuItemId: number) => {
    const permiso = form.permisos.find(p => p.menu_item_id === menuItemId);
    if (permiso) {
        const hasAny = permiso.per_crear || permiso.per_editar || permiso.per_eliminar;
        permiso.per_crear = !hasAny;
        permiso.per_editar = !hasAny;
        permiso.per_eliminar = !hasAny;
    }
};

const toggleModuloPermissions = (moduloId: number, permission: 'per_crear' | 'per_editar' | 'per_eliminar') => {
    const modulo = props.menuItemsPorModulo.find(m => m.id === moduloId);
    if (modulo) {
        modulo.menu_items.forEach(menuItem => {
            togglePermission(menuItem.id, permission);
        });
    }
};

const toggleAllModuloPermissions = (moduloId: number) => {
    const modulo = props.menuItemsPorModulo.find(m => m.id === moduloId);
    if (modulo) {
        modulo.menu_items.forEach(menuItem => {
            toggleAllPermissions(menuItem.id);
        });
    }
};

const hasAnyPermission = (menuItemId: number) => {
    const permiso = form.permisos.find(p => p.menu_item_id === menuItemId);
    return permiso ? (permiso.per_crear || permiso.per_editar || permiso.per_eliminar) : false;
};

const hasAllPermissions = (menuItemId: number) => {
    const permiso = form.permisos.find(p => p.menu_item_id === menuItemId);
    return permiso ? (permiso.per_crear && permiso.per_editar && permiso.per_eliminar) : false;
};

const getModuloStats = (modulo: Modulo) => {
    const totalItems = modulo.menu_items.length;
    const itemsWithPermissions = modulo.menu_items.filter(item => hasAnyPermission(item.id)).length;
    const itemsWithAllPermissions = modulo.menu_items.filter(item => hasAllPermissions(item.id)).length;
    
    return { totalItems, itemsWithPermissions, itemsWithAllPermissions };
};

const hasChanges = computed(() => {
    return permisosSeleccionados.value !== permisosIniciales.value;
});
</script>

<template>
    <Head title="Editar Permisos" />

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
                    Editar Permisos: {{ rol.nombre }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Información del Rol -->
                            <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                                <h4 class="text-sm font-medium text-blue-800 mb-2">Información del Rol</h4>
                                <div class="flex items-center space-x-3">
                                    <span class="text-2xl">{{ getRoleIcon(rol) }}</span>
                                    <div>
                                        <div class="font-medium text-blue-900">
                                            {{ rol.nombre }}
                                        </div>
                                        <div class="text-sm text-blue-700">
                                            Código: {{ rol.codigo }}
                                        </div>
                                        <div v-if="rol.descripcion" class="text-sm text-blue-600">
                                            {{ rol.descripcion }}
                                        </div>
                                        <span
                                            :class="getRoleBadgeClass(rol)"
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                        >
                                            {{ getRoleBadgeText(rol) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Estadísticas de Permisos -->
                            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-700">
                                        Resumen de Permisos
                                    </h4>
                                    <div class="text-sm text-gray-600">
                                        {{ permisosSeleccionados }} de {{ totalMenuItems }} items con permisos
                                        <span v-if="hasChanges" class="text-orange-600 font-medium">
                                            (Cambios pendientes)
                                        </span>
                                    </div>
                                </div>
                                <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
                                    <div
                                        class="bg-blue-600 h-2 rounded-full"
                                        :style="{ width: `${(permisosSeleccionados / totalMenuItems) * 100}%` }"
                                    ></div>
                                </div>
                                <div class="mt-2 text-xs text-gray-500">
                                    Originalmente tenía {{ permisosIniciales }} permisos
                                </div>
                            </div>

                            <!-- Permisos por Módulo -->
                            <div class="space-y-6">
                                <h3 class="text-lg font-medium text-gray-900">Configurar Permisos</h3>
                                
                                <div
                                    v-for="modulo in menuItemsPorModulo"
                                    :key="modulo.id"
                                    class="border border-gray-200 rounded-lg"
                                >
                                    <!-- Header del Módulo -->
                                    <div class="bg-gray-50 px-4 py-3 border-b border-gray-200">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center space-x-3">
                                                <span class="text-lg" :style="{ color: getModuloColor(modulo) }">
                                                    {{ getModuloIcon(modulo) }}
                                                </span>
                                                <div>
                                                    <h4 class="text-md font-medium text-gray-900">
                                                        {{ modulo.nombre }}
                                                    </h4>
                                                    <div class="text-sm text-gray-500">
                                                        {{ getModuloStats(modulo).itemsWithPermissions }}/{{ getModuloStats(modulo).totalItems }} con permisos
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <button
                                                    type="button"
                                                    @click="toggleModuloPermissions(modulo.id, 'per_crear')"
                                                    class="px-2 py-1 text-xs bg-green-100 text-green-700 rounded hover:bg-green-200"
                                                >
                                                    Crear
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="toggleModuloPermissions(modulo.id, 'per_editar')"
                                                    class="px-2 py-1 text-xs bg-blue-100 text-blue-700 rounded hover:bg-blue-200"
                                                >
                                                    Editar
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="toggleModuloPermissions(modulo.id, 'per_eliminar')"
                                                    class="px-2 py-1 text-xs bg-red-100 text-red-700 rounded hover:bg-red-200"
                                                >
                                                    Eliminar
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="toggleAllModuloPermissions(modulo.id)"
                                                    class="px-2 py-1 text-xs bg-purple-100 text-purple-700 rounded hover:bg-purple-200"
                                                >
                                                    Todo/Nada
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Items del Módulo -->
                                    <div class="p-4 space-y-3">
                                        <div
                                            v-for="menuItem in modulo.menu_items"
                                            :key="menuItem.id"
                                            class="flex items-center justify-between p-3 border border-gray-100 rounded hover:bg-gray-50"
                                            :style="{ marginLeft: `${getIndentation(menuItem.nivel)}px` }"
                                        >
                                            <div class="flex items-center space-x-3">
                                                <span class="text-lg">
                                                    <i :class="getMenuItemIcon(menuItem)"></i>
                                                </span>
                                                <div class="flex-1">
                                                    <div class="font-medium text-gray-900">
                                                        {{ menuItem.etiqueta }}
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        {{ menuItem.ruta_url || 'Sin ruta' }}
                                                        <span v-if="menuItem.es_cabecera"> | Cabecera</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                <button
                                                    type="button"
                                                    @click="togglePermission(menuItem.id, 'per_crear')"
                                                    :class="[
                                                        'w-8 h-8 rounded text-xs font-medium border',
                                                        form.permisos.find(p => p.menu_item_id === menuItem.id)?.per_crear
                                                            ? 'bg-green-500 text-white border-green-500'
                                                            : 'bg-white text-gray-500 border-gray-300 hover:bg-gray-50'
                                                    ]"
                                                >
                                                    C
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="togglePermission(menuItem.id, 'per_editar')"
                                                    :class="[
                                                        'w-8 h-8 rounded text-xs font-medium border',
                                                        form.permisos.find(p => p.menu_item_id === menuItem.id)?.per_editar
                                                            ? 'bg-blue-500 text-white border-blue-500'
                                                            : 'bg-white text-gray-500 border-gray-300 hover:bg-gray-50'
                                                    ]"
                                                >
                                                    E
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="togglePermission(menuItem.id, 'per_eliminar')"
                                                    :class="[
                                                        'w-8 h-8 rounded text-xs font-medium border',
                                                        form.permisos.find(p => p.menu_item_id === menuItem.id)?.per_eliminar
                                                            ? 'bg-red-500 text-white border-red-500'
                                                            : 'bg-white text-gray-500 border-gray-300 hover:bg-gray-50'
                                                    ]"
                                                >
                                                    D
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="toggleAllPermissions(menuItem.id)"
                                                    :class="[
                                                        'w-8 h-8 rounded text-xs font-medium border',
                                                        hasAllPermissions(menuItem.id)
                                                            ? 'bg-purple-500 text-white border-purple-500'
                                                            : 'bg-white text-gray-500 border-gray-300 hover:bg-gray-50'
                                                    ]"
                                                >
                                                    ✓
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex items-center justify-end space-x-4 pt-6 border-t">
                                <button
                                    type="button"
                                    @click="cancel"
                                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                    :disabled="form.processing"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:opacity-25"
                                    :disabled="form.processing"
                                >
                                    <span v-if="form.processing">Actualizando...</span>
                                    <span v-else>
                                        Actualizar Permisos
                                        <span v-if="hasChanges" class="ml-1">({{ permisosSeleccionados }})</span>
                                    </span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Role Information -->
                <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-gray-800">
                                Información del Rol
                            </h3>
                            <div class="mt-2 text-sm text-gray-600">
                                <p><strong>ID:</strong> {{ rol.id }}</p>
                                <p><strong>Código:</strong> {{ rol.codigo }}</p>
                                <p><strong>Nombre:</strong> {{ rol.nombre }}</p>
                                <p><strong>Descripción:</strong> {{ rol.descripcion || 'Sin descripción' }}</p>
                                <p><strong>Tipo:</strong> {{ getRoleBadgeText(rol) }}</p>
                                <p class="mt-2">
                                    <strong>Nota:</strong> Los cambios en los permisos afectarán inmediatamente el acceso de los usuarios con este rol.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
