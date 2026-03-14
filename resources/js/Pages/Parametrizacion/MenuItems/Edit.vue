<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface MenuItem {
    id: number;
    modulo_id: number;
    padre_id: number | null;
    etiqueta: string;
    descripcion: string | null;
    controller: string | null;
    action: string | null;
    ruta_url: string | null;
    icono: string | null;
    es_cabecera: boolean;
    orden: number;
    activo: boolean;
}

interface Modulo {
    id: number;
    nombre: string;
    icono: string | null;
}

interface Padre {
    id: number;
    etiqueta: string;
    modulo_id: number;
    nivel: number;
    modulo: {
        id: number;
        nombre: string;
    };
}

interface Props {
    menuItem: MenuItem;
    modulos: Modulo[];
    padres: Padre[];
    moduloIdSeleccionado?: string;
}

const props = defineProps<Props>();

const form = useForm({
    modulo_id: props.menuItem.modulo_id,
    padre_id: props.menuItem.padre_id || '',
    etiqueta: props.menuItem.etiqueta,
    descripcion: props.menuItem.descripcion || '',
    controller: props.menuItem.controller || '',
    action: props.menuItem.action || '',
    ruta_url: props.menuItem.ruta_url || '',
    icono: props.menuItem.icono || '',
    es_cabecera: props.menuItem.es_cabecera,
    orden: props.menuItem.orden,
    activo: props.menuItem.activo,
});

const submit = () => {
    form.put(getRoute('parametrizacion.menu-items.update', props.menuItem.id));
};

const cancel = () => {
    router.get(getRoute('parametrizacion.menu-items.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Iconos sugeridos
const iconosSugeridos = [
    'fas fa-home', 'fas fa-dashboard', 'fas fa-users', 'fas fa-user-shield',
    'fas fa-calculator', 'fas fa-money-bill', 'fas fa-chart-bar', 'fas fa-file-alt',
    'fas fa-file-invoice', 'fas fa-receipt', 'fas fa-print', 'fas fa-download',
    'fas fa-upload', 'fas fa-cog', 'fas fa-tools', 'fas fa-shield-alt',
    'fas fa-key', 'fas fa-lock', 'fas fa-bell', 'fas fa-envelope',
    'fas fa-calendar', 'fas fa-clock', 'fas fa-database', 'fas fa-search',
    'fas fa-plus', 'fas fa-edit', 'fas fa-trash', 'fas fa-eye',
    'fas fa-list', 'fas fa-table', 'fas fa-th', 'fas fa-th-large'
];

// Computed properties
const modulosFiltrados = computed(() => {
    return props.modulos.filter(modulo => modulo.id === form.modulo_id);
});

const padresFiltrados = computed(() => {
    if (!form.modulo_id) return [];
    // Excluir el item actual y sus descendientes
    return props.padres.filter(padre => 
        padre.modulo_id === form.modulo_id && 
        padre.id !== props.menuItem.id
    );
});

const moduloSeleccionado = computed(() => {
    return props.modulos.find(modulo => modulo.id === form.modulo_id);
});

// Watch para actualizar padres cuando cambia el módulo
watch(() => form.modulo_id, (newModuloId) => {
    if (newModuloId) {
        // Limpiar padre si no pertenece al nuevo módulo
        if (form.padre_id) {
            const padreExiste = padresFiltrados.value.some(p => p.id === Number(form.padre_id));
            if (!padreExiste) {
                form.padre_id = '';
            }
        }
    }
});

const seleccionarIcono = (icono: string) => {
    form.icono = icono;
};

const getModuloIcon = (modulo: Modulo) => {
    return modulo.icono || '📦';
};

const getPadreIndentation = (nivel: number) => {
    return '　'.repeat(nivel);
};
</script>

<template>
    <Head title="Editar Item de Menú" />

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
                    Editar Item de Menú: {{ menuItem.etiqueta }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Módulo -->
                            <div class="mb-6">
                                <label for="modulo_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Módulo <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="modulo_id"
                                    v-model.number="form.modulo_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.modulo_id }"
                                    required
                                >
                                    <option value="">Seleccionar módulo...</option>
                                    <option
                                        v-for="modulo in modulos"
                                        :key="modulo.id"
                                        :value="modulo.id"
                                    >
                                        {{ getModuloIcon(modulo) }} {{ modulo.nombre }}
                                    </option>
                                </select>
                                <p v-if="form.errors.modulo_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.modulo_id }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    El módulo al que pertenece este item de menú.
                                </p>
                            </div>

                            <!-- Padre -->
                            <div class="mb-6">
                                <label for="padre_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Item Padre
                                </label>
                                <select
                                    id="padre_id"
                                    v-model.number="form.padre_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.padre_id }"
                                    :disabled="!form.modulo_id"
                                >
                                    <option value="">Sin padre (item raíz)</option>
                                    <option
                                        v-for="padre in padresFiltrados"
                                        :key="padre.id"
                                        :value="padre.id"
                                    >
                                        {{ getPadreIndentation(padre.nivel) }}├── {{ padre.etiqueta }}
                                    </option>
                                </select>
                                <p v-if="form.errors.padre_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.padre_id }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Seleccione un item padre para crear una jerarquía. No se pueden seleccionar descendientes.
                                </p>
                            </div>

                            <!-- Etiqueta -->
                            <div class="mb-6">
                                <label for="etiqueta" class="block text-sm font-medium text-gray-700 mb-2">
                                    Etiqueta <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="etiqueta"
                                    v-model="form.etiqueta"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.etiqueta }"
                                    placeholder="Ej: Usuarios, Reportes, Configuración"
                                    required
                                />
                                <p v-if="form.errors.etiqueta" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.etiqueta }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Nombre que se mostrará en el menú.
                                </p>
                            </div>

                            <!-- Descripción -->
                            <div class="mb-6">
                                <label for="descripcion" class="block text-sm font-medium text-gray-700 mb-2">
                                    Descripción
                                </label>
                                <input
                                    id="descripcion"
                                    v-model="form.descripcion"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.descripcion }"
                                    placeholder="Descripción breve del item de menú"
                                />
                                <p v-if="form.errors.descripcion" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.descripcion }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Descripción opcional para dar contexto sobre el item.
                                </p>
                            </div>

                            <!-- Controller y Action -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label for="controller" class="block text-sm font-medium text-gray-700 mb-2">
                                        Controller
                                    </label>
                                    <input
                                        id="controller"
                                        v-model="form.controller"
                                        type="text"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.controller }"
                                        placeholder="Ej: UserController"
                                    />
                                    <p v-if="form.errors.controller" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.controller }}
                                    </p>
                                </div>
                                <div>
                                    <label for="action" class="block text-sm font-medium text-gray-700 mb-2">
                                        Action
                                    </label>
                                    <input
                                        id="action"
                                        v-model="form.action"
                                        type="text"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.action }"
                                        placeholder="Ej: index, create, edit"
                                    />
                                    <p v-if="form.errors.action" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.action }}
                                    </p>
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500 mb-6">
                                Controller y action para generar la ruta automáticamente.
                            </p>

                            <!-- Ruta URL -->
                            <div class="mb-6">
                                <label for="ruta_url" class="block text-sm font-medium text-gray-700 mb-2">
                                    Ruta URL
                                </label>
                                <input
                                    id="ruta_url"
                                    v-model="form.ruta_url"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.ruta_url }"
                                    placeholder="Ej: /usuarios, /reportes/ventas"
                                />
                                <p v-if="form.errors.ruta_url" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.ruta_url }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Ruta URL manual (opcional si especifica controller y action).
                                </p>
                            </div>

                            <!-- Icono -->
                            <div class="mb-6">
                                <label for="icono" class="block text-sm font-medium text-gray-700 mb-2">
                                    Icono
                                </label>
                                <div class="space-y-3">
                                    <input
                                        id="icono"
                                        v-model="form.icono"
                                        type="text"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.icono }"
                                        placeholder="Ej: fas fa-users"
                                    />
                                    <p v-if="form.errors.icono" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.icono }}
                                    </p>
                                    
                                    <!-- Iconos sugeridos -->
                                    <div>
                                        <p class="text-xs text-gray-500 mb-2">Iconos sugeridos (Font Awesome):</p>
                                        <div class="grid grid-cols-8 gap-2">
                                            <button
                                                v-for="icono in iconosSugeridos"
                                                :key="icono"
                                                type="button"
                                                @click="seleccionarIcono(icono)"
                                                :class="[
                                                    'p-2 border rounded text-center hover:bg-gray-50',
                                                    form.icono === icono ? 'border-blue-500 bg-blue-50' : 'border-gray-300'
                                                ]"
                                            >
                                                <i :class="icono"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Usa clases de Font Awesome. Ej: fas fa-users
                                </p>
                            </div>

                            <!-- Tipo y Orden -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <div class="flex items-center">
                                        <input
                                            id="es_cabecera"
                                            v-model="form.es_cabecera"
                                            type="checkbox"
                                            class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                        />
                                        <label for="es_cabecera" class="ml-2 block text-sm text-gray-900">
                                            Es cabecera (no tiene enlace)
                                        </label>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Las cabeceras solo sirven para agrupar items.
                                    </p>
                                </div>
                                <div>
                                    <label for="orden" class="block text-sm font-medium text-gray-700 mb-2">
                                        Orden <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="orden"
                                        v-model.number="form.orden"
                                        type="number"
                                        min="1"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.orden }"
                                        required
                                    />
                                    <p v-if="form.errors.orden" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.orden }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Orden de aparición en el menú.
                                    </p>
                                </div>
                            </div>

                            <!-- Estado -->
                            <div class="mb-6">
                                <div class="flex items-center">
                                    <input
                                        id="activo"
                                        v-model="form.activo"
                                        type="checkbox"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label for="activo" class="ml-2 block text-sm text-gray-900">
                                        Item activo
                                    </label>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Los items inactivos no se mostrarán en el menú.
                                </p>
                            </div>

                            <!-- Vista previa -->
                            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                                <h4 class="text-sm font-medium text-gray-700 mb-3">Vista previa:</h4>
                                <div class="space-y-2">
                                    <div class="flex items-center space-x-3 p-3 bg-white rounded border">
                                        <span v-if="form.icono" class="text-lg">
                                            <i :class="form.icono"></i>
                                        </span>
                                        <span v-else class="text-lg">📄</span>
                                        <div>
                                            <div class="font-medium">
                                                {{ form.etiqueta || 'Nombre del item' }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ moduloSeleccionado?.nombre || 'Sin módulo' }}
                                                <span v-if="form.padre_id">
                                                    > {{ padresFiltrados.find(p => p.id === Number(form.padre_id))?.etiqueta }}
                                                </span>
                                                | Orden: {{ form.orden }}
                                                | {{ form.activo ? 'Activo' : 'Inactivo' }}
                                                <span v-if="form.es_cabecera"> | Cabecera</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div v-if="form.ruta_url || (form.controller && form.action)" class="text-xs text-gray-500 ml-8">
                                        Ruta: {{ form.ruta_url || `${form.controller}@${form.action}` }}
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
                                    <span v-else>Actualizar Item</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- MenuItem Information -->
                <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-gray-800">
                                Información del Item de Menú
                            </h3>
                            <div class="mt-2 text-sm text-gray-600">
                                <p><strong>ID:</strong> {{ menuItem.id }}</p>
                                <p><strong>Etiqueta Actual:</strong> {{ menuItem.etiqueta }}</p>
                                <p><strong>Módulo Actual:</strong> {{ moduloSeleccionado?.nombre }}</p>
                                <p><strong>Orden Actual:</strong> {{ menuItem.orden }}</p>
                                <p><strong>Estado Actual:</strong> {{ menuItem.activo ? 'Activo' : 'Inactivo' }}</p>
                                <p class="mt-2">
                                    <strong>Nota:</strong> Los cambios en la jerarquía pueden afectar otros items relacionados.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
