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

interface Empresa {
    id: number;
    razon_social: string;
}

interface Props {
    empleados: Empleado[];
    roles: Rol[];
    empresas: Empresa[];
}

const props = defineProps<Props>();

const form = useForm({
    empleado_id: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    rol_id: '',
    activo: true,
    empresas: [] as number[],
});

const submit = () => {
    form.post(getRoute('usuarios.store'), {
        onSuccess: () => {
            form.reset();
        },
    });
};

const cancel = () => {
    form.reset();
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

// Watch para actualizar email cuando se selecciona un empleado
const actualizarEmailDesdeEmpleado = () => {
    if (empleadoSeleccionado.value && empleadoSeleccionado.value.email) {
        form.email = empleadoSeleccionado.value.email;
    }
};

// Watch para generar username automáticamente
const generarUsername = () => {
    if (empleadoSeleccionado.value) {
        const nombres = empleadoSeleccionado.value.primer_nombre.toLowerCase();
        const apellido = empleadoSeleccionado.value.primer_apellido.toLowerCase();
        const username = `${nombres}.${apellido}`.replace(/\s+/g, '');
        form.username = username;
    }
};

// Watch para actualizar username cuando cambia el empleado
const watchEmpleado = () => {
    actualizarEmailDesdeEmpleado();
    generarUsername();
};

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

const getPasswordStrength = (password: string) => {
    if (!password) return { strength: 0, text: '', color: '' };
    
    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    const strengthMap = [
        { strength: 0, text: 'Muy débil', color: 'text-red-600' },
        { strength: 1, text: 'Débil', color: 'text-orange-600' },
        { strength: 2, text: 'Regular', color: 'text-yellow-600' },
        { strength: 3, text: 'Buena', color: 'text-blue-600' },
        { strength: 4, text: 'Fuerte', color: 'text-green-600' },
        { strength: 5, text: 'Muy fuerte', color: 'text-green-700' },
    ];

    return strengthMap[Math.min(strength, 5)];
};

const passwordStrength = computed(() => getPasswordStrength(form.password));
</script>

<template>
    <Head title="Crear Usuario" />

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
                    Crear Nuevo Usuario
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <!-- Empleado Selection -->
                            <div class="mb-6">
                                <label for="empleado_id" class="block text-sm font-medium text-gray-700 mb-2">
                                    Empleado Asociado
                                </label>
                                <select
                                    id="empleado_id"
                                    v-model.number="form.empleado_id"
                                    @change="watchEmpleado"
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

                            <!-- Password -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div>
                                    <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                        Contraseña <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        type="password"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.password }"
                                        placeholder="Mínimo 8 caracteres"
                                        required
                                    />
                                    <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.password }}
                                    </p>
                                    <!-- Password Strength Indicator -->
                                    <div v-if="form.password" class="mt-2">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs text-gray-500">Fortaleza:</span>
                                            <span :class="passwordStrength.color" class="text-xs font-medium">
                                                {{ passwordStrength.text }}
                                            </span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                                            <div
                                                :class="passwordStrength.color.replace('text', 'bg')"
                                                class="h-1.5 rounded-full transition-all duration-300"
                                                :style="{ width: `${(passwordStrength.strength / 5) * 100}%` }"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-2">
                                        Confirmar Contraseña <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="password_confirmation"
                                        v-model="form.password_confirmation"
                                        type="password"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{ 'border-red-500': form.errors.password_confirmation }"
                                        placeholder="Repetir contraseña"
                                        required
                                    />
                                    <p v-if="form.errors.password_confirmation" class="mt-1 text-sm text-red-600">
                                        {{ form.errors.password_confirmation }}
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

                            <!-- Multi-Empresa Assignment -->
                            <div class="mb-6">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Empresas Adicionales
                                </label>
                                <div class="space-y-2">
                                    <div
                                        v-for="empresa in empresas"
                                        :key="empresa.id"
                                        class="flex items-center"
                                    >
                                        <input
                                            type="checkbox"
                                            :id="`empresa_${empresa.id}`"
                                            v-model="form.empresas"
                                            :value="empresa.id"
                                            class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                        />
                                        <label
                                            :for="`empresa_${empresa.id}`"
                                            class="ml-2 block text-sm text-gray-900"
                                        >
                                            {{ empresa.razon_social }}
                                        </label>
                                    </div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    Seleccione las empresas adicionales donde este usuario tendrá el rol asignado.
                                </p>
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
                                    <span v-if="form.processing">Guardando...</span>
                                    <span v-else>Crear Usuario</span>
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
                                Información sobre Creación de Usuarios
                            </h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>El username debe ser único en todo el sistema</li>
                                    <li>La contraseña debe tener al menos 8 caracteres</li>
                                    <li>Se recomienda usar mayúsculas, minúsculas, números y caracteres especiales</li>
                                    <li>El rol principal determina los permisos básicos del usuario</li>
                                    <li>Las empresas adicionales permiten acceso multi-tenant</li>
                                    <li>Los usuarios inactivos no pueden iniciar sesión pero conservan sus datos</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
