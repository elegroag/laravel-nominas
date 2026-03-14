<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Empleado {
    id: number;
    nombre_completo: string;
    tipo_documento: string;
    numero_documento: string;
    primer_nombre: string;
    segundo_nombre: string;
    primer_apellido: string;
    segundo_apellido: string;
    email: string;
    telefono: string;
    fecha_nacimiento: string;
    genero: string;
}

interface Usuario {
    id: number;
    username: string;
    email: string;
    empleado: Empleado | null;
}

interface Props {
    usuario: Usuario;
}

const props = defineProps<Props>();

const form = useForm({
    email: props.usuario.email,
    empleado: {
        primer_nombre: props.usuario.empleado?.primer_nombre || '',
        segundo_nombre: props.usuario.empleado?.segundo_nombre || '',
        primer_apellido: props.usuario.empleado?.primer_apellido || '',
        segundo_apellido: props.usuario.empleado?.segundo_apellido || '',
        email: props.usuario.empleado?.email || '',
        telefono: props.usuario.empleado?.telefono || '',
        fecha_nacimiento: props.usuario.empleado?.fecha_nacimiento || '',
        genero: props.usuario.empleado?.genero || '',
    },
});

const submit = () => {
    form.put(getRoute('profile.update'));
};

const cancel = () => {
    router.get(getRoute('profile.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const tieneEmpleado = computed(() => !!props.usuario.empleado);
const nombreCompleto = computed(() => {
    const nombres = [
        form.empleado.primer_nombre,
        form.empleado.segundo_nombre,
    ].filter(Boolean).join(' ');
    const apellidos = [
        form.empleado.primer_apellido,
        form.empleado.segundo_apellido,
    ].filter(Boolean).join(' ');
    return `${nombres} ${apellidos}`.trim();
});

// Helper functions
const getGeneroText = (genero: string) => {
    switch (genero) {
        case 'M': return 'Masculino';
        case 'F': return 'Femenino';
        case 'N': return 'No Binario';
        default: return 'Seleccione una opción';
    }
};

const getGeneroIcon = (genero: string) => {
    switch (genero) {
        case 'M': return '♂️';
        case 'F': return '♀️';
        case 'N': return '⚧';
        default: return '❓';
    }
};
</script>

<template>
    <Head title="Editar Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('profile.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Mi Perfil
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Editar Mi Perfil
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- User Information -->
                            <div class="mb-8">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">
                                    Información de Usuario
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                            Nombre de Usuario
                                        </label>
                                        <input
                                            id="username"
                                            type="text"
                                            :value="usuario.username"
                                            readonly
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-gray-500"
                                        />
                                        <p class="mt-1 text-sm text-gray-500">
                                            El nombre de usuario no se puede modificar
                                        </p>
                                    </div>
                                    <div>
                                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                            Email <span class="text-red-500">*</span>
                                        </label>
                                        <input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors.email }"
                                            required
                                        />
                                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                                            {{ form.errors.email }}
                                        </p>
                                        <p class="mt-1 text-sm text-gray-500">
                                            Este email se usará para notificaciones y acceso al sistema
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Employee Information -->
                            <div v-if="tieneEmpleado" class="mb-8">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">
                                    Información Personal
                                </h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="primer_nombre" class="block text-sm font-medium text-gray-700 mb-2">
                                            Primer Nombre
                                        </label>
                                        <input
                                            id="primer_nombre"
                                            v-model="form.empleado.primer_nombre"
                                            type="text"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.primer_nombre'] }"
                                            maxlength="50"
                                        />
                                        <p v-if="form.errors['empleado.primer_nombre']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.primer_nombre'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="segundo_nombre" class="block text-sm font-medium text-gray-700 mb-2">
                                            Segundo Nombre
                                        </label>
                                        <input
                                            id="segundo_nombre"
                                            v-model="form.empleado.segundo_nombre"
                                            type="text"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.segundo_nombre'] }"
                                            maxlength="50"
                                        />
                                        <p v-if="form.errors['empleado.segundo_nombre']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.segundo_nombre'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="primer_apellido" class="block text-sm font-medium text-gray-700 mb-2">
                                            Primer Apellido
                                        </label>
                                        <input
                                            id="primer_apellido"
                                            v-model="form.empleado.primer_apellido"
                                            type="text"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.primer_apellido'] }"
                                            maxlength="50"
                                        />
                                        <p v-if="form.errors['empleado.primer_apellido']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.primer_apellido'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="segundo_apellido" class="block text-sm font-medium text-gray-700 mb-2">
                                            Segundo Apellido
                                        </label>
                                        <input
                                            id="segundo_apellido"
                                            v-model="form.empleado.segundo_apellido"
                                            type="text"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.segundo_apellido'] }"
                                            maxlength="50"
                                        />
                                        <p v-if="form.errors['empleado.segundo_apellido']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.segundo_apellido'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="email_empleado" class="block text-sm font-medium text-gray-700 mb-2">
                                            Email Personal
                                        </label>
                                        <input
                                            id="email_empleado"
                                            v-model="form.empleado.email"
                                            type="email"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.email'] }"
                                            maxlength="150"
                                        />
                                        <p v-if="form.errors['empleado.email']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.email'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="telefono" class="block text-sm font-medium text-gray-700 mb-2">
                                            Teléfono
                                        </label>
                                        <input
                                            id="telefono"
                                            v-model="form.empleado.telefono"
                                            type="tel"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.telefono'] }"
                                            maxlength="20"
                                        />
                                        <p v-if="form.errors['empleado.telefono']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.telefono'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="fecha_nacimiento" class="block text-sm font-medium text-gray-700 mb-2">
                                            Fecha de Nacimiento
                                        </label>
                                        <input
                                            id="fecha_nacimiento"
                                            v-model="form.empleado.fecha_nacimiento"
                                            type="date"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.fecha_nacimiento'] }"
                                        />
                                        <p v-if="form.errors['empleado.fecha_nacimiento']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.fecha_nacimiento'] }}
                                        </p>
                                    </div>
                                    <div>
                                        <label for="genero" class="block text-sm font-medium text-gray-700 mb-2">
                                            Género
                                        </label>
                                        <select
                                            id="genero"
                                            v-model="form.empleado.genero"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                            :class="{ 'border-red-500': form.errors['empleado.genero'] }"
                                        >
                                            <option value="">Seleccione una opción</option>
                                            <option value="M">Masculino</option>
                                            <option value="F">Femenino</option>
                                            <option value="N">No Binario</option>
                                        </select>
                                        <p v-if="form.errors['empleado.genero']" class="mt-1 text-sm text-red-600">
                                            {{ form.errors['empleado.genero'] }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Name Preview -->
                            <div v-if="nombreCompleto" class="mb-8 p-4 bg-blue-50 rounded-lg">
                                <h4 class="text-sm font-medium text-blue-800 mb-2">Vista Previa del Nombre Completo</h4>
                                <p class="text-lg font-medium text-blue-900">{{ nombreCompleto }}</p>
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
                                    <span v-if="form.processing">Guardando...</span>
                                    <span v-else>Actualizar Perfil</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Information -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">
                                Información sobre la Edición del Perfil
                            </h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Puedes actualizar tu email de acceso al sistema</li>
                                    <li>Los datos personales son opcionales pero recomendados</li>
                                    <li>El nombre de usuario no puede ser modificado por seguridad</li>
                                    <li>Los cambios se aplicarán inmediatamente después de guardar</li>
                                    <li>Tu email de acceso será usado para futuras notificaciones</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Actions -->
                <div class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Otras Acciones</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Link
                                :href="getRoute('profile.change-password')"
                                class="inline-flex items-center px-4 py-2 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                Cambiar Contraseña
                            </Link>
                            <Link
                                :href="getRoute('profile.roles-and-permissions')"
                                class="inline-flex items-center px-4 py-2 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                Ver Mis Permisos
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
