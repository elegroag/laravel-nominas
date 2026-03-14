<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Empleado {
    id: number;
    tipo_doc: string;
    num_doc: string;
    primer_nombre: string;
    segundo_nombre: string;
    primer_apellido: string;
    segundo_apellido: string;
    email: string;
}

interface Rol {
    id: number;
    nombre: string;
    codigo: string;
    es_admin: boolean;
    es_contador: boolean;
    es_empleado: boolean;
}

interface Usuario {
    id: number;
    empleado_id: number | null;
    username: string;
    email: string;
    rol_id: number;
    activo: boolean;
    empleado: {
        id: number;
        nombre_completo: string;
        tipo_documento: string;
        numero_documento: string;
    } | null;
    rol_principal: {
        id: number;
        nombre: string;
        codigo: string;
    } | null;
    ultimo_acceso: string | null;
    created_at: string;
}

interface Props {
    usuario: Usuario;
    empleados: Empleado[];
    roles: Rol[];
}

const props = defineProps<Props>();

const form = useForm({
    empleado_id: props.usuario.empleado_id?.toString() || '',
    username: props.usuario.username,
    email: props.usuario.email,
    rol_id: props.usuario.rol_id?.toString() || '',
    activo: props.usuario.activo,
});

const submit = () => {
    form.put(getRoute('usuarios.update', { id: props.usuario.id }));
};

const cancel = () => {
    router.get(getRoute('usuarios.index'));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Computed properties
const empleadoSeleccionado = computed(() => {
    return props.empleados.find(emp => emp.id === Number(form.empleado_id));
});

const rolSeleccionado = computed(() => {
    return props.roles.find(rol => rol.id === Number(form.rol_id));
});

const tieneEmpleadoSeleccionado = computed(() => {
    return !!form.empleado_id;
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

const getEmpleadoDisplay = (empleado: Empleado) => {
    return `${empleado.primer_nombre} ${empleado.segundo_nombre || ''} ${empleado.primer_apellido} ${empleado.segundo_apellido || ''}`.replace(/\s+/g, ' ').trim();
};

const getEmpleadoIdentificacion = (empleado: Empleado) => {
    return `${empleado.tipo_doc}: ${empleado.num_doc}`;
};

const formatLastAccess = (ultimoAcceso: string | null) => {
    if (!ultimoAcceso) return 'Nunca';
    
    const fecha = new Date(ultimoAcceso);
    const ahora = new Date();
    const dias = Math.floor((ahora.getTime() - fecha.getTime()) / (1000 * 60 * 60 * 24));
    
    if (dias === 0) return 'Hoy';
    if (dias === 1) return 'Ayer';
    if (dias < 7) return `Hace ${dias} días`;
    if (dias < 30) return `Hace ${Math.floor(dias / 7)} semanas`;
    return `Hace ${Math.floor(dias / 30)} meses`;
};
</script>

<template>
    <Head title="Editar Usuario" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('usuarios.index')"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Usuarios
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Editar Usuario: {{ usuario.username }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Current User Information -->
                            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                                <h4 class="text-sm font-medium text-gray-800 mb-2">Información Actual del Usuario</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">
                                            <strong>Username:</strong> {{ usuario.username }}
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <strong>Email:</strong> {{ usuario.email }}
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <strong>Estado:</strong> {{ usuario.activo ? 'Activo' : 'Inactivo' }}
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">
                                            <strong>Último acceso:</strong> {{ formatLastAccess(usuario.ultimo_acceso) }}
                                        </p>
                                        <p class="text-sm text-gray-600">
                                            <strong>Creado:</strong> {{ usuario.created_at }}
                                        </p>
                                        <p v-if="usuario.rol_principal" class="text-sm text-gray-600">
                                            <strong>Rol actual:</strong> {{ usuario.rol_principal.nombre }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Empleado Selection -->
                            <div class="mb-6">
                                <label for="empleado_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Empleado Asociado
                                </label>
                                <select
                                    id="empleado_id"
                                    v-model.number="form.empleado_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                    :class="{ 'border-red-500': form.errors.empleado_id }"
                                >
                                    <option value="">Seleccionar empleado (opcional)...</option>
                                    <option
                                        v-for="empleado in empleados"
                                        :key="empleado.id"
                                        :value="empleado.id"
                                    >
                                        {{ getEmpleadoDisplay(empleado) }} - {{ getEmpleadoIdentificacion(empleado) }}
                                    </option>
                                </select>
                                <p v-if="form.errors.empleado_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.empleado_id }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Seleccione un empleado existente o deje vacío para un usuario sin empleado asociado.
                                </p>
                            </div>

                            <!-- Employee Information Preview -->
                            <div v-if="empleadoSeleccionado" class="mb-6 p-4 bg-blue-50 rounded-lg">
                                <h4 class="text-sm font-medium text-blue-800 mb-2">Información del Empleado Seleccionado</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-blue-700">
                                            <strong>Nombre:</strong> {{ getEmpleadoDisplay(empleadoSeleccionado) }}
                                        </p>
                                        <p class="text-sm text-blue-700">
                                            <strong>Identificación:</strong> {{ getEmpleadoIdentificacion(empleadoSeleccionado) }}
                                        </p>
                                    </div>
                                    <div>
                                        <p v-if="empleadoSeleccionado.email" class="text-sm text-blue-700">
                                            <strong>Email:</strong> {{ empleadoSeleccionado.email }}
                                        </p>
                                        <p v-if="empleadoSeleccionado.telefono" class="text-sm text-blue-700">
                                            <strong>Teléfono:</strong> {{ empleadoSeleccionado.telefono }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Username and Email -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                        Nombre de Usuario <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="username"
                                        v-model="form.username"
                                        type="text"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.username }"
                                        placeholder="Ej: juan.perez"
                                        required
                                    />
                                    <p v-if="form.errors.username" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.username }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Nombre único para iniciar sesión.
                                    </p>
                                </div>
                                <div>
                                    <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                        Correo Electrónico <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.email }"
                                        placeholder="Ej: usuario@ejemplo.com"
                                        required
                                    />
                                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.email }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Correo para notificaciones y recuperación de contraseña.
                                    </p>
                                </div>
                            </div>

                            <!-- Role Selection -->
                            <div class="mb-6">
                                <label for="rol_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Rol Principal <span class="text-red-500">*</span>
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
                                        {{ getRolIcon(rol) }} {{ rol.nombre }} ({{ rol.codigo }})
                                    </option>
                                </select>
                                <p v-if="form.errors.rol_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.rol_id }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Rol principal del usuario para determinar sus permisos.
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

                            <!-- Status -->
                            <div class="mb-6">
                                <div class="flex items-center">
                                    <input
                                        id="activo"
                                        v-model="form.activo"
                                        type="checkbox"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label for="activo" class="ml-2 block text-sm text-gray-900">
                                        Usuario activo
                                    </label>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Los usuarios inactivos no podrán iniciar sesión.
                                </p>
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
                                    <span v-else>Actualizar Usuario</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- User Information -->
                <div class="mt-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-gray-800">
                                Información del Usuario
                            </h3>
                            <div class="mt-2 text-sm text-gray-600">
                                <p><strong>ID:</strong> {{ usuario.id }}</p>
                                <p><strong>Username:</strong> {{ usuario.username }}</p>
                                <p><strong>Email:</strong> {{ usuario.email }}</p>
                                <p><strong>Estado:</strong> {{ usuario.activo ? 'Activo' : 'Inactivo' }}</p>
                                <p><strong>Último acceso:</strong> {{ formatLastAccess(usuario.ultimo_acceso) }}</p>
                                <p><strong>Creado:</strong> {{ usuario.created_at }}</p>
                                <p class="mt-2">
                                    <strong>Nota:</strong> Los cambios en el usuario afectarán inmediatamente su acceso al sistema.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Additional Actions -->
                <div class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Acciones Adicionales</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <Link
                                :href="getRoute('usuarios.show', { id: usuario.id })"
                                class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                Ver Detalles Completos
                            </Link>
                            <Link
                                :href="getRoute('usuarios.reset-password', { id: usuario.id })"
                                class="inline-flex items-center px-4 py-2 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 012 8.657l-3.978-3.978a4 4 0 00-5.657 5.657l-3.978 3.978a6 6 0 008.657 2.002M11 14a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                Restablecer Contraseña
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
