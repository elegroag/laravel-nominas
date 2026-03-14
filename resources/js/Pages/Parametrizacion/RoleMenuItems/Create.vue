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
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    menu_items: MenuItem[];
}

interface Props {
    roles: Role[];
    menuItemsPorModulo: Modulo[];
    rolIdSeleccionado?: string;
}

const props = defineProps<Props>();

const form = useForm({
    rol_id: props.rolIdSeleccionado ? Number(props.rolIdSeleccionado) : '',
    permisos: [] as Array<{
        menu_item_id: number;
        per_crear: boolean;
        per_editar: boolean;
        per_eliminar: boolean;
    }>,
});

const submit = () => {
    // Filtrar permisos que tienen al menos un permiso activo
    const permisosActivos = form.permisos.filter(p => p.per_crear || p.per_editar || p.per_eliminar);
    
    form.permisos = permisosActivos;
    form.post(getRoute('parametrizacion.role-menu-items.store'), {
        onSuccess: () => {
            form.reset();
        },
    });
};

const cancel = () => {
    form.reset();
    router.get(getRoute('parametrizacion.role-menu-items.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const rolSeleccionado = computed(() => {
    return props.roles.find(rol => rol.id === form.rol_id);
});

const totalMenuItems = computed(() => {
    return props.menuItemsPorModulo.reduce((total, modulo) => total + modulo.menu_items.length, 0);
});

const permisosSeleccionados = computed(() => {
    return form.permisos.filter(p => p.per_crear || p.per_editar || p.per_eliminar).length;
});

// Watch para inicializar permisos cuando cambia el rol
watch(() => form.rol_id, (newRolId) => {
    if (newRolId) {
        // Inicializar permisos para todos los menu items
        form.permisos = [];
        props.menuItemsPorModulo.forEach(modulo => {
            modulo.menu_items.forEach(menuItem => {
                form.permisos.push({
                    menu_item_id: menuItem.id,
                    per_crear: false,
                    per_editar: false,
                    per_eliminar: false,
                });
            });
        });
    } else {
        form.permisos = [];
    }
});

// Helper functions
const getRoleIcon = (rol: Role) => {
    if (rol.es_admin) return '👑';
    if (rol.es_contador) return '🧮';
    if (rol.es_empleado) return '👤';
    return '👥';
};

const getRoleBadgeClass = (rol: Role) => {
    if (rol.es_admin) return 'bg-red-100 text-red-800';
    if (rol.es_contador) return 'bg-blue-100 text-blue-800';
    if (rol.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRoleBadgeText = (rol: Role) => {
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

const getPermissionClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-50 border-green-500 text-green-700' 
        : 'bg-gray-50 border-gray-300 text-gray-500';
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
</script>

<template>
    <Head title="Asignar Permisos" />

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
                    Asignar Permisos a Rol
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Selección de Rol -->
                            <div class="mb-6">
                                <label for="rol_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Rol <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="rol_id"
                                    v-model.number="form.rol_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.rol_id }"
                                    required
                                >
                                    <option value="">Seleccionar rol...</option>
                                    <option
                                        v-for="rol in roles"
                                        :key="rol.id"
                                        :value="rol.id"
                                    >
                                        {{ getRoleIcon(rol) }} {{ rol.nombre }} ({{ rol.codigo }})
                                    </option>
                                </select>
                                <p v-if="form.errors.rol_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.rol_id }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Seleccione el rol al que se le asignarán los permisos.
                                </p>
                            </div>

                            <!-- Información del Rol Seleccionado -->
                            <div v-if="rolSeleccionado" class="mb-6 p-4 bg-blue-50 rounded-lg">
                                <h4 class="text-sm font-medium text-blue-800 mb-2">Información del Rol</h4>
                                <div class="flex items-center space-x-3">
                                    <span class="text-2xl">{{ getRoleIcon(rolSeleccionado) }}</span>
                                    <div>
                                        <div class="font-medium text-blue-900">
                                            {{ rolSeleccionado.nombre }}
                                        </div>
                                        <div class="text-sm text-blue-700">
                                            Código: {{ rolSeleccionado.codigo }}
                                        </div>
                                        <span
                                            :class="getRoleBadgeClass(rolSeleccionado)"
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                        >
                                            {{ getRoleBadgeText(rolSeleccionado) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Estadísticas de Permisos -->
                            <div v-if="form.permisos.length > 0" class="mb-6 p-4 bg-gray-50 rounded-lg">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-700">
                                        Resumen de Permisos
                                    </h4>
                                    <div class="text-sm text-gray-600">
                                        {{ permisosSeleccionados }} de {{ totalMenuItems }} items con permisos
                                    </div>
                                </div>
                                <div class="mt-2 w-full bg-gray-200 rounded-full h-2">
                                    <div
                                        class="bg-blue-600 h-2 rounded-full"
                                        :style="{ width: `${(permisosSeleccionados / totalMenuItems) * 100}%` }"
                                    ></div>
                                </div>
                            </div>

                            <!-- Permisos por Módulo -->
                            <div v-if="form.permisos.length > 0" class="space-y-6">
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

                            <!-- Mensaje cuando no hay rol seleccionado -->
                            <div v-else class="text-center py-12">
                                <div class="text-gray-400">
                                    <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <h3 class="mt-2 text-sm font-medium text-gray-900">
                                    Seleccione un rol
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Para asignar permisos, primero seleccione un rol de la lista.
                                </p>
                            </div>

                            <!-- Actions -->
                            <div v-if="form.permisos.length > 0" class="flex items-center justify-end space-x-4 pt-6 border-t">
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
                                    :disabled="form.processing || permisosSeleccionados === 0"
                                >
                                    <span v-if="form.processing">Guardando...</span>
                                    <span v-else>Asignar Permisos ({{ permisosSeleccionados }})</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Help Information -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">
                                Guía de Asignación de Permisos
                            </h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li><strong>C</strong>: Permiso de Crear - Permite crear nuevos registros</li>
                                    <li><strong>E</strong>: Permiso de Editar - Permite modificar registros existentes</li>
                                    <li><strong>D</strong>: Permiso de Eliminar - Permite eliminar registros</li>
                                    <li><strong>✓</strong>: Todo/Nada - Activa o desactiva todos los permisos del item</li>
                                    <li>Los botones de módulo aplican el permiso a todos los items del módulo</li>
                                    <li>Las cabeceras no suelen necesitar permisos, solo agrupan items</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
