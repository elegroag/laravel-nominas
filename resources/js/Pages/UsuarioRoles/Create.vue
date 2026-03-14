<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Usuario {
    id: number;
    username: string;
    email: string;
    nombre_completo: string;
    empleado?: {
        id: number;
        nombre_completo: string;
    };
    rol?: {
        id: number;
        nombre: string;
        codigo: string;
    };
}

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
    es_cabecera: boolean;
    orden: number;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    menu_items: MenuItem[];
}

interface Props {
    usuarios: Usuario[];
    roles: Rol[];
    modulos: Modulo[];
}

const props = defineProps<Props>();

const form = useForm({
    usuario_id: '',
    rol_id: '',
    menu_item_id: '',
    per_crear: false,
    per_editar: false,
    per_eliminar: false,
});

const submit = () => {
    form.post(getRoute('usuario-roles.store'), {
        onSuccess: () => {
            form.reset();
        },
    });
};

const cancel = () => {
    form.reset();
    router.get(getRoute('usuario-roles.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const usuarioSeleccionado = computed(() => {
    return props.usuarios.find(usuario => usuario.id === Number(form.usuario_id));
});

const rolSeleccionado = computed(() => {
    return props.roles.find(rol => rol.id === Number(form.rol_id));
});

const menuItemSeleccionado = computed(() => {
    for (const modulo of props.modulos) {
        const item = modulo.menu_items.find(item => item.id === Number(form.menu_item_id));
        if (item) return item;
    }
    return null;
});

const moduloSeleccionado = computed(() => {
    if (!menuItemSeleccionado.value) return null;
    return props.modulos.find(modulo => 
        modulo.menu_items.some(item => item.id === menuItemSeleccionado.value?.id)
    );
});

const tienePermisosSeleccionados = computed(() => {
    return form.per_crear || form.per_editar || form.per_eliminar;
});

const countPermisosSeleccionados = computed(() => {
    let count = 0;
    if (form.per_crear) count++;
    if (form.per_editar) count++;
    if (form.per_eliminar) count++;
    return count;
});

// Helper functions
const getRolIcon = (rol: Rol) => {
    if (rol.es_admin) return '👑';
    if (rol.es_contador) return '🧮';
    if (rol.es_empleado) return '👤';
    return '👥';
};

const getRolBadgeClass = (rol: Rol) => {
    if (rol.es_admin) return 'bg-red-100 text-red-800';
    if (rol.es_contador) return 'bg-blue-100 text-blue-800';
    if (rol.es_empleado) return 'bg-green-100 text-green-800';
    return 'bg-gray-100 text-gray-800';
};

const getRolBadgeText = (rol: Rol) => {
    if (rol.es_admin) return 'Administrador';
    if (rol.es_contador) return 'Contador';
    if (rol.es_empleado) return 'Empleado';
    return 'General';
};

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || '📁';
};

const getModuloStyle = (modulo: Modulo) => {
    if (modulo.color) {
        return {
            backgroundColor: modulo.color + '20',
            borderColor: modulo.color,
            color: modulo.color
        };
    }
    return {};
};

const getMenuItemIcon = (menuItem: MenuItem) => {
    return menuItem.icono || '📄';
};

const getPermissionIcon = (hasPermission: boolean) => {
    return hasPermission ? '✅' : '❌';
};

const getPermissionBadgeClass = (hasPermission: boolean) => {
    return hasPermission 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

// Watch para limpiar menu_item_id cuando cambia el módulo
const watchMenuItem = () => {
    if (form.menu_item_id && !menuItemSeleccionado.value) {
        form.menu_item_id = '';
    }
};

// Métodos para selección
const selectMenuItem = (menuItem: MenuItem, modulo: Modulo) => {
    form.menu_item_id = menuItem.id.toString();
};

const clearSelection = () => {
    form.menu_item_id = '';
};

// Métodos para permisos
const togglePermiso = (permiso: string) => {
    form[permiso] = !form[permiso];
};

const selectAllPermisos = () => {
    form.per_crear = true;
    form.per_editar = true;
    form.per_eliminar = true;
};

const clearAllPermisos = () => {
    form.per_crear = false;
    form.per_editar = false;
    form.per_eliminar = false;
};
</script>

<template>
    <Head title="Crear Asignación de Rol" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('usuario-roles.index')"
                    class="text-purple-600 hover:text-purple-800 mr-4"
                >
                    ← Volver a Roles de Usuario
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Crear Nueva Asignación de Rol
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Usuario Selection -->
                            <div class="mb-6">
                                <label for="usuario_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Usuario <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="usuario_id"
                                    v-model.number="form.usuario_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                    :class="{ 'border-red-500': form.errors.usuario_id }"
                                    required
                                >
                                    <option value="">Seleccionar usuario...</option>
                                    <option
                                        v-for="usuario in usuarios"
                                        :key="usuario.id"
                                        :value="usuario.id"
                                    >
                                        {{ usuario.username }} - {{ usuario.email }}
                                        <span v-if="usuario.nombre_completo !== usuario.username">
                                            ({{ usuario.nombre_completo }})
                                        </span>
                                    </option>
                                </select>
                                <p v-if="form.errors.usuario_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.usuario_id }}
                                </p>
                            </div>

                            <!-- Usuario Information Preview -->
                            <div v-if="usuarioSeleccionado" class="mb-6 p-4 bg-blue-50 rounded-lg">
                                <h4 class="text-sm font-medium text-blue-800 mb-2">Usuario Seleccionado</h4>
                                <div class="flex items-center space-x-3">
                                    <span class="text-2xl">👤</span>
                                    <div>
                                        <div class="font-medium text-blue-900">
                                            {{ usuarioSeleccionado.username }}
                                        </div>
                                        <div class="text-sm text-blue-700">
                                            {{ usuarioSeleccionado.email }}
                                        </div>
                                        <div v-if="usuarioSeleccionado.nombre_completo !== usuarioSeleccionado.username" class="text-sm text-blue-700">
                                            {{ usuarioSeleccionado.nombre_completo }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Rol Selection -->
                            <div class="mb-6">
                                <label for="rol_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Rol <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="rol_id"
                                    v-model.number="form.rol_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-purple-500 focus:border-purple-500"
                                    :class="{ 'border-red-500': form.errors.rol_id }"
                                    required
                                >
                                    <option value="">Seleccionar rol...</option>
                                    <option
                                        v-for="rol in roles"
                                        :key="rol.id"
                                        :value="rol.id"
                                    >
                                        {{ getRolIcon(rol) }} {{ rol.nombre }} ({{ rol.codigo }})
                                    </option>
                                </select>
                                <p v-if="form.errors.rol_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.rol_id }}
                                </p>
                            </div>

                            <!-- Role Preview -->
                            <div v-if="rolSeleccionado" class="mb-6 p-4 bg-purple-50 rounded-lg">
                                <h4 class="text-sm font-medium text-purple-800 mb-2">Rol Seleccionado</h4>
                                <div class="flex items-center space-x-3">
                                    <span class="text-2xl">{{ getRolIcon(rolSeleccionado) }}</span>
                                    <div>
                                        <div class="font-medium text-purple-900">
                                            {{ rolSeleccionado.nombre }}
                                        </div>
                                        <div class="text-sm text-purple-700">
                                            Código: {{ rolSeleccionado.codigo }}
                                        </div>
                                        <span
                                            :class="getRolBadgeClass(rolSeleccionado)"
                                            class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full mt-1"
                                        >
                                            {{ getRolBadgeText(rolSeleccionado) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Menu Item Selection -->
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Ítem de Menú <span class="text-red-500">*</span>
                                </label>
                                
                                <!-- Modules Tabs -->
                                <div class="border-b border-gray-200 mb-4">
                            <nav class="-mb-px flex space-x-8">
                                <button
                                    v-for="modulo in modulos"
                                    :key="modulo.id"
                                    @click="clearSelection"
                                    class="py-2 px-1 border-b-2 font-medium text-sm"
                                    :class="{
                                        'border-purple-500 text-purple-600': moduloSeleccionado?.id === modulo.id,
                                        'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': moduloSeleccionado?.id !== modulo.id
                                    }"
                                >
                                    <span class="mr-2">{{ getModuloIcon(modulo) }}</span>
                                    {{ modulo.nombre }}
                                </button>
                            </nav>
                        </div>

                        <!-- Menu Items Grid -->
                        <div class="space-y-4">
                            <div
                                v-for="modulo in modulos"
                                :key="modulo.id"
                                class="border rounded-lg p-4"
                                :class="{
                                    'border-purple-500 bg-purple-50': moduloSeleccionado?.id === modulo.id,
                                    'border-gray-200': moduloSeleccionado?.id !== modulo.id
                                }"
                            >
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-sm font-medium text-gray-900 flex items-center">
                                        <span class="mr-2">{{ getModuloIcon(modulo) }}</span>
                                        {{ modulo.nombre }}
                                    </h4>
                                    <div
                                        v-if="modulo.color"
                                        :style="getModuloStyle(modulo)"
                                        class="px-2 py-1 text-xs font-medium rounded-full border"
                                    >
                                        {{ modulo.nombre }}
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    <div
                                        v-for="menuItem in modulo.menu_items"
                                        :key="menuItem.id"
                                        @click="selectMenuItem(menuItem, modulo)"
                                        class="p-3 border rounded-md cursor-pointer transition-colors"
                                        :class="{
                                            'border-purple-500 bg-purple-100': form.menu_item_id === menuItem.id.toString(),
                                            'border-gray-200 hover:border-gray-300 hover:bg-gray-50': form.menu_item_id !== menuItem.id.toString()
                                        }"
                                    >
                                        <div class="flex items-center space-x-2">
                                            <span class="text-lg">{{ getMenuItemIcon(menuItem) }}</span>
                                            <div class="flex-1">
                                                <div class="font-medium text-gray-900">
                                                    {{ menuItem.etiqueta }}
                                                </div>
                                                <div v-if="menuItem.ruta_url" class="text-sm text-gray-500">
                                                    {{ menuItem.ruta_url }}
                                                </div>
                                            </div>
                                            <div
                                                v-if="form.menu_item_id === menuItem.id.toString()"
                                                class="text-purple-600"
                                            >
                                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p v-if="form.errors.menu_item_id" class="mt-1 text-sm text-red-600">
                            {{ form.errors.menu_item_id }}
                        </p>
                    </div>

                    <!-- Selected Menu Item Preview -->
                    <div v-if="menuItemSeleccionado && moduloSeleccionado" class="mb-6 p-4 bg-green-50 rounded-lg">
                        <h4 class="text-sm font-medium text-green-800 mb-2">Ítem de Menú Seleccionado</h4>
                        <div class="flex items-center space-x-3">
                            <span class="text-2xl">{{ getMenuItemIcon(menuItemSeleccionado) }}</span>
                            <div>
                                <div class="font-medium text-green-900">
                                    {{ menuItemSeleccionado.etiqueta }}
                                </div>
                                <div class="text-sm text-green-700">
                                    Módulo: {{ moduloSeleccionado.nombre }}
                                </div>
                                <div v-if="menuItemSeleccionado.ruta_url" class="text-sm text-green-700">
                                    Ruta: {{ menuItemSeleccionado.ruta_url }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Permissions Selection -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Permisos <span class="text-red-500">*</span>
                        </label>
                        
                        <div class="space-y-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <label class="flex items-center">
                                        <input
                                            type="checkbox"
                                            v-model="form.per_crear"
                                            class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                                        />
                                        <span class="ml-2 text-sm text-gray-700">Crear</span>
                                        <span class="text-xs text-gray-500">Permite crear nuevos registros</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input
                                            type="checkbox"
                                            v-model="form.per_editar"
                                            class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                                        />
                                        <span class="ml-2 text-sm text-gray-700">Editar</span>
                                        <span class="text-xs text-gray-500">Permite modificar registros existentes</span>
                                    </label>
                                    <label class="flex items-center">
                                        <input
                                            type="checkbox"
                                            v-model="form.per_eliminar"
                                            class="h-4 w-4 text-purple-600 focus:ring-purple-500 border-gray-300 rounded"
                                        />
                                        <span class="ml-2 text-sm text-gray-700">Eliminar</span>
                                        <span class="text-xs text-gray-500">Permite eliminar registros</span>
                                    </label>
                                </div>
                                <div class="flex space-x-2">
                                    <button
                                        type="button"
                                        @click="selectAllPermisos"
                                        class="px-3 py-1 bg-green-100 text-green-700 rounded-md text-xs font-medium hover:bg-green-200"
                                    >
                                        Seleccionar todos
                                    </button>
                                    <button
                                        type="button"
                                        @click="clearAllPermisos"
                                        class="px-3 py-1 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200"
                                    >
                                        Limpiar todos
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="!tienePermisosSeleccionados" class="mt-2 text-sm text-red-600">
                            Debe seleccionar al menos un permiso
                        </div>
                        
                        <div v-else class="mt-2 text-sm text-green-600">
                            {{ countPermisosSeleccionados }} permiso(s) seleccionado(s)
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
                            class="px-4 py-2 bg-purple-600 text-white rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-500 disabled:opacity-25"
                            :disabled="form.processing || !tienePermisosSeleccionados"
                        >
                            <span v-if="form.processing">Guardando...</span>
                            <span v-else>Crear Asignación</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Help Information -->
        <div class="mt-6 bg-purple-50 border border-purple-200 rounded-lg p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-purple-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-purple-800">
                        Información sobre Asignación de Roles
                    </h3>
                    <div class="mt-2 text-sm text-purple-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Seleccione un usuario existente del sistema</li>
                            <li>Asigne un rol que determinará los permisos base del usuario</li>
                            <li>Elija un ítem de menú específico dentro de un módulo</li>
                            <li>Configure los permisos específicos para ese ítem (crear, editar, eliminar)</li>
                            <li>Los permisos son específicos para cada ítem de menú</li>
                            <li>Un usuario puede tener múltiples asignaciones de roles</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</AuthenticatedLayout>
</template>
