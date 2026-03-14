<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Module {
    id: number;
    nombre: string;
    icono: string | null;
    color: string | null;
    orden: number;
    activo: boolean;
}

interface Props {
    modulo: Module;
}

const props = defineProps<Props>();

const form = useForm({
    nombre: props.modulo.nombre,
    icono: props.modulo.icono || '',
    color: props.modulo.color || '',
    orden: props.modulo.orden,
    activo: props.modulo.activo,
});

const submit = () => {
    form.put(getRoute('parametrizacion.modulos.update', props.modulo.id));
};

const cancel = () => {
    router.get(getRoute('parametrizacion.modulos.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Iconos sugeridos
const iconosSugeridos = [
    'fas fa-calculator', 'fas fa-users', 'fas fa-chart-bar', 'fas fa-file-alt',
    'fas fa-cog', 'fas fa-shield-alt', 'fas fa-home', 'fas fa-building',
    'fas fa-money-bill', 'fas fa-receipt', 'fas fa-payroll', 'fas fa-clock',
    'fas fa-calendar', 'fas fa-database', 'fas fa-lock', 'fas fa-key',
    'fas fa-user-shield', 'fas fa-bell', 'fas fa-envelope', 'fas fa-print'
];

// Colores sugeridos
const coloresSugeridos = [
    '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6',
    '#EC4899', '#14B8A6', '#F97316', '#6366F1', '#84CC16',
    '#06B6D4', '#0EA5E9', '#059669', '#DC2626', '#7C3AED'
];

const seleccionarIcono = (icono: string) => {
    form.icono = icono;
};

const seleccionarColor = (color: string) => {
    form.color = color;
};
</script>

<template>
    <Head title="Editar Módulo" />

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
                    Editar Módulo: {{ modulo.nombre }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Nombre -->
                            <div class="mb-6">
                                <label for="nombre" class="block text-sm font-medium text-gray-700 mb-2">
                                    Nombre del Módulo <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="nombre"
                                    v-model="form.nombre"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.nombre }"
                                    placeholder="Ej: Nóminas, Usuarios, Reportes"
                                    required
                                />
                                <p v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.nombre }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Nombre único para identificar el módulo en el sistema.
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
                                        placeholder="Ej: fas fa-calculator"
                                    />
                                    <p v-if="form.errors.icono" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.icono }}
                                    </p>
                                    
                                    <!-- Iconos sugeridos -->
                                    <div>
                                        <p class="text-xs text-gray-500 mb-2">Iconos sugeridos (Font Awesome):</p>
                                        <div class="grid grid-cols-6 gap-2">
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
                                    Usa clases de Font Awesome. Ej: fas fa-calculator
                                </p>
                            </div>

                            <!-- Color -->
                            <div class="mb-6">
                                <label for="color" class="block text-sm font-medium text-gray-700 mb-2">
                                    Color del Módulo
                                </label>
                                <div class="space-y-3">
                                    <div class="flex items-center space-x-3">
                                        <input
                                            id="color"
                                            v-model="form.color"
                                            type="text"
                                            class="flex-1 px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors.color }"
                                            placeholder="Ej: #3B82F6"
                                        />
                                        <div
                                            v-if="form.color"
                                            class="w-10 h-10 rounded border-2 border-gray-300"
                                            :style="{ backgroundColor: form.color }"
                                        ></div>
                                    </div>
                                    <p v-if="form.errors.color" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.color }}
                                    </p>
                                    
                                    <!-- Colores sugeridos -->
                                    <div>
                                        <p class="text-xs text-gray-500 mb-2">Colores sugeridos:</p>
                                        <div class="flex flex-wrap gap-2">
                                            <button
                                                v-for="color in coloresSugeridos"
                                                :key="color"
                                                type="button"
                                                @click="seleccionarColor(color)"
                                                :class="[
                                                    'w-8 h-8 rounded border-2',
                                                    form.color === color ? 'border-gray-800' : 'border-gray-300'
                                                ]"
                                                :style="{ backgroundColor: color }"
                                            ></button>
                                        </div>
                                    </div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Color en formato hexadecimal. Ej: #3B82F6
                                </p>
                            </div>

                            <!-- Orden -->
                            <div class="mb-6">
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
                                    Orden de aparición en el menú principal.
                                </p>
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
                                        Módulo activo
                                    </label>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Los módulos inactivos no se mostrarán en el menú principal.
                                </p>
                            </div>

                            <!-- Vista previa -->
                            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                                <h4 class="text-sm font-medium text-gray-700 mb-3">Vista previa:</h4>
                                <div class="flex items-center space-x-3 p-3 bg-white rounded border">
                                    <span v-if="form.icono" class="text-2xl">
                                        <i :class="form.icono"></i>
                                    </span>
                                    <span v-else class="text-2xl">📦</span>
                                    <div>
                                        <div class="font-medium" :style="{ color: form.color || '#000' }">
                                            {{ form.nombre || 'Nombre del módulo' }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            Orden: {{ form.orden }} | {{ form.activo ? 'Activo' : 'Inactivo' }}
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
                                    <span v-else>Actualizar Módulo</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Module Information -->
                <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-gray-800">
                                Información del Módulo
                            </h3>
                            <div class="mt-2 text-sm text-gray-600">
                                <p><strong>ID:</strong> {{ modulo.id }}</p>
                                <p><strong>Nombre Actual:</strong> {{ modulo.nombre }}</p>
                                <p><strong>Orden Actual:</strong> {{ modulo.orden }}</p>
                                <p><strong>Estado Actual:</strong> {{ modulo.activo ? 'Activo' : 'Inactivo' }}</p>
                                <p class="mt-2">
                                    <strong>Nota:</strong> Los cambios en el nombre pueden afectar las referencias existentes en el sistema.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
