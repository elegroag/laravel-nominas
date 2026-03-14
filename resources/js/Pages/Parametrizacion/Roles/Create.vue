<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

const form = useForm({
    codigo: "",
    nombre: "",
    descripcion: "",
});

const submit = () => {
    form.post(getRoute("parametrizacion.roles.store"), {
        onSuccess: () => {
            form.reset();
        },
    });
};

const cancel = () => {
    form.reset();
    router.get(getRoute("parametrizacion.roles.index"));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};
</script>

<template>
    <Head title="Crear Rol" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('parametrizacion.roles.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Roles
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Crear Nuevo Rol
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Código -->
                            <div class="mb-6">
                                <label
                                    for="codigo"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Código <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="codigo"
                                    v-model="form.codigo"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{
                                        'border-red-500': form.errors.codigo,
                                    }"
                                    placeholder="Ej: ADMIN, CONTADOR, EMPLEADO"
                                    required
                                />
                                <p
                                    v-if="form.errors.codigo"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ form.errors.codigo }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Código único para identificar el rol. Use
                                    mayúsculas.
                                </p>
                            </div>

                            <!-- Nombre -->
                            <div class="mb-6">
                                <label
                                    for="nombre"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Nombre del Rol
                                    <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="nombre"
                                    v-model="form.nombre"
                                    type="text"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{
                                        'border-red-500': form.errors.nombre,
                                    }"
                                    placeholder="Ej: Administrador, Contador, Empleado"
                                    required
                                />
                                <p
                                    v-if="form.errors.nombre"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ form.errors.nombre }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Nombre descriptivo del rol que se mostrará
                                    en la interfaz.
                                </p>
                            </div>

                            <!-- Descripción -->
                            <div class="mb-6">
                                <label
                                    for="descripcion"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Descripción
                                </label>
                                <textarea
                                    id="descripcion"
                                    v-model="form.descripcion"
                                    rows="4"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{
                                        'border-red-500':
                                            form.errors.descripcion,
                                    }"
                                    placeholder="Describe las responsabilidades y permisos de este rol..."
                                ></textarea>
                                <p
                                    v-if="form.errors.descripcion"
                                    class="mt-1 text-sm text-red-600"
                                >
                                    {{ form.errors.descripcion }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Descripción detallada de las funciones y
                                    responsabilidades del rol.
                                </p>
                            </div>

                            <!-- Actions -->
                            <div
                                class="flex items-center justify-end space-x-4 pt-6 border-t"
                            >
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
                                    <span v-if="form.processing"
                                        >Guardando...</span
                                    >
                                    <span v-else>Crear Rol</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Help Information -->
                <div
                    class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4"
                >
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg
                                class="h-5 w-5 text-blue-400"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">
                                Información sobre Roles
                            </h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>
                                        El código debe ser único y se usa para
                                        identificar el rol internamente
                                    </li>
                                    <li>
                                        Los roles determinan qué módulos y
                                        funciones puede acceder un usuario
                                    </li>
                                    <li>
                                        Después de crear el rol, podrás asignar
                                        permisos específicos
                                    </li>
                                    <li>
                                        No puedes eliminar un rol que tenga
                                        usuarios o permisos asignados
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
