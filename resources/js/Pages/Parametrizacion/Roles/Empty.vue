<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};
</script>

<template>
    <Head title="Crear Primer Rol" />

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
                    Crear Primer Rol
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-8 text-center">
                        <!-- Icon -->
                        <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 mb-6">
                            <svg class="h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>

                        <!-- Content -->
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Configura tu primer rol
                        </h3>
                        <p class="text-gray-500 mb-8 max-w-md mx-auto">
                            Los roles te permiten organizar los permisos y accesos de los usuarios en el sistema. 
                            Comienza creando un rol administrador para gestionar el sistema.
                        </p>

                        <!-- Action -->
                        <div class="space-y-4">
                            <Link
                                :href="getRoute('parametrizacion.roles.create')"
                                class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                Crear Primer Rol
                            </Link>
                            
                            <div class="text-sm text-gray-500">
                                O 
                                <Link
                                    :href="getRoute('parametrizacion.roles.index')"
                                    class="text-blue-600 hover:text-blue-800 font-medium"
                                >
                                    volver al listado
                                </Link>
                            </div>
                        </div>

                        <!-- Help Tips -->
                        <div class="mt-12 text-left max-w-2xl mx-auto">
                            <h4 class="text-md font-medium text-gray-900 mb-4">
                                💡 Tips para configurar roles:
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h5 class="font-medium text-gray-800 mb-2">Rol Administrador</h5>
                                    <p class="text-sm text-gray-600">
                                        Código: <code class="bg-gray-200 px-1 rounded">ADMIN</code><br>
                                        Acceso completo a todos los módulos y funciones del sistema.
                                    </p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h5 class="font-medium text-gray-800 mb-2">Rol Contador</h5>
                                    <p class="text-sm text-gray-600">
                                        Código: <code class="bg-gray-200 px-1 rounded">CONTADOR</code><br>
                                        Acceso a módulos de nóminas, reportes y finanzas.
                                    </p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h5 class="font-medium text-gray-800 mb-2">Rol Empleado</h5>
                                    <p class="text-sm text-gray-600">
                                        Código: <code class="bg-gray-200 px-1 rounded">EMPLEADO</code><br>
                                        Acceso limitado a consultar su información personal.
                                    </p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-4">
                                    <h5 class="font-medium text-gray-800 mb-2">Personalizados</h5>
                                    <p class="text-sm text-gray-600">
                                        Crea roles específicos según las necesidades de tu organización.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
