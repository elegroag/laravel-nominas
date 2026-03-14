<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Empleado {
    id: number;
    tipo_documento: string;
    numero_documento: string;
    nombre_completo: string;
    primer_nombre: string;
    segundo_nombre: string;
    primer_apellido: string;
    segundo_apellido: string;
    email: string;
    telefono: string;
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
    username: string;
    email: string;
    activo: boolean;
    ultimo_acceso: string | null;
    nombre_completo: string;
    tipo_documento: string | null;
    numero_documento: string | null;
    email_empleado: string | null;
    telefono: string | null;
    rol_principal: Rol;
    total_roles: number;
    total_auditorias: number;
    tiene_empleado: boolean;
    es_activo: boolean;
    es_inactivo: boolean;
    tiene_acceso_reciente: boolean;
    created_at: string;
    updated_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationLinks {
    prev?: PaginationLink;
    next?: PaginationLink;
    links: PaginationLink[];
}

interface Stats {
    total_usuarios: number;
    usuarios_activos: number;
    usuarios_inactivos: number;
    usuarios_con_acceso_reciente: number;
    usuarios_sin_empleado: number;
    usuarios_sin_rol: number;
}

interface Props {
    usuarios: {
        data: Usuario[];
        links: PaginationLinks;
        meta: {
            current_page: number;
            from: number;
            last_page: number;
            per_page: number;
            to: number;
            total: number;
        };
    };
    roles: Rol[];
    empresas: Array<{
        id: number;
        razon_social: string;
    }>;
    stats: Stats;
    filters: {
        search?: string;
        activo?: string;
        rol_id?: string;
        empresa_id?: string;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || '');
const activo = ref(props.filters.activo || '');
const rolId = ref(props.filters.rol_id || '');
const empresaId = ref(props.filters.empresa_id || '');

// Computed properties
const hasUsuarios = computed(() => props.usuarios.data.length > 0);

// Methods
const searchUsuarios = () => {
    router.get(
        getRoute('usuarios.index'),
        { 
            search: search.value || undefined,
            activo: activo.value || undefined,
            rol_id: rolId.value || undefined,
            empresa_id: empresaId.value || undefined,
            page: props.usuarios.meta.current_page
        },
        { preserveState: true }
    );
};

const clearSearch = () => {
    search.value = '';
    activo.value = '';
    rolId.value = '';
    empresaId.value = '';
    searchUsuarios();
};

const deleteUsuario = (usuario: Usuario) => {
    if (confirm(`¿Está seguro de eliminar el usuario "${usuario.username}"?`)) {
        router.delete(getRoute('usuarios.destroy', { id: usuario.id }));
    }
};

const toggleStatus = (usuario: Usuario) => {
    router.post(getRoute('usuarios.toggle-status', { id: usuario.id }));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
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

const getStatusBadgeClass = (activo: boolean) => {
    return activo 
        ? 'bg-green-100 text-green-800' 
        : 'bg-gray-100 text-gray-800';
};

const getStatusText = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo';
};

const getUsuarioIcon = (usuario: Usuario) => {
    if (usuario.tiene_empleado) return '👤';
    return '👥';
};

const getAccesoIcon = (usuario: Usuario) => {
    if (usuario.tiene_acceso_reciente) return '🟢';
    if (usuario.ultimo_acceso) return '🟡';
    return '🔴';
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
    <Head title="Usuarios" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Gestión de Usuarios
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.total_usuarios }}</div>
                                <div class="text-sm text-gray-500">Total Usuarios</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_activos }}</div>
                                <div class="text-sm text-gray-500">Usuarios Activos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-gray-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_inactivos }}</div>
                                <div class="text-sm text-gray-500">Usuarios Inactivos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-orange-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_con_acceso_reciente }}</div>
                                <div class="text-sm text-gray-500">Acceso Reciente</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_sin_empleado }}</div>
                                <div class="text-sm text-gray-500">Sin Empleado</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ stats.usuarios_sin_rol }}</div>
                                <div class="text-sm text-gray-500">Sin Rol</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Header Actions -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6 bg-white border-b border-gray-200">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-medium text-gray-900">
                                    Lista de Usuarios
                                </h3>
                                <p class="mt-1 text-sm text-gray-500">
                                    Administra los usuarios del sistema y sus accesos
                                </p>
                            </div>
                            <Link
                                :href="getRoute('usuarios.create')"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                            >
                                Nuevo Usuario
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                            <div>
                                <input
                                    v-model="search"
                                    @keyup.enter="searchUsuarios"
                                    type="text"
                                    placeholder="Buscar por username, email, nombre..."
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="activo"
                                    @change="searchUsuarios"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los estados</option>
                                    <option value="1">Activos</option>
                                    <option value="0">Inactivos</option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="rolId"
                                    @change="searchUsuarios"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todos los roles</option>
                                    <option
                                        v-for="rol in roles"
                                        :key="rol.id"
                                        :value="rol.id"
                                    >
                                        {{ rol.nombre }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="empresaId"
                                    @change="searchUsuarios"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                >
                                    <option value="">Todas las empresas</option>
                                    <option
                                        v-for="empresa in empresas"
                                        :key="empresa.id"
                                        :value="empresa.id"
                                    >
                                        {{ empresa.razon_social }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex space-x-2">
                                <button
                                    @click="searchUsuarios"
                                    class="px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                >
                                    Buscar
                                </button>
                                <button
                                    @click="clearSearch"
                                    class="px-3 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm"
                                >
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="min-w-full divide-y divide-gray-200">
                        <div class="bg-gray-50 px-6 py-3">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-medium text-gray-900">
                                    Usuarios del Sistema
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ props.usuarios.meta.total }} usuario(s) encontrado(s)
                                </span>
                            </div>
                        </div>

                        <div v-if="hasUsuarios" class="divide-y divide-gray-200">
                            <div
                                v-for="usuario in props.usuarios.data"
                                :key="usuario.id"
                                class="px-6 py-4 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3">
                                            <span class="text-2xl">{{ getUsuarioIcon(usuario) }}</span>
                                            <div>
                                                <h4 class="text-lg font-medium text-gray-900">
                                                    {{ usuario.username }}
                                                </h4>
                                                <p class="text-sm text-gray-500">
                                                    {{ usuario.email }}
                                                </p>
                                                <div class="flex items-center space-x-4 mt-1">
                                                    <span
                                                        :class="getStatusBadgeClass(usuario.activo)"
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{ getStatusText(usuario.activo) }}
                                                    </span>
                                                    <span
                                                        :class="getRolBadgeClass(usuario.rol_principal)"
                                                        class="px-2 py-1 text-xs font-medium rounded-full"
                                                    >
                                                        {{ getRolBadgeText(usuario.rol_principal) }}
                                                    </span>
                                                    <span class="text-xs text-gray-500">
                                                        {{ getAccesoIcon(usuario) }} {{ formatLastAccess(usuario.ultimo_acceso) }}
                                                    </span>
                                                    <span v-if="usuario.total_roles > 1" class="text-xs text-blue-600">
                                                        +{{ usuario.total_roles - 1 }} rol(es)
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Employee Information -->
                                        <div v-if="usuario.tiene_empleado" class="mt-2 ml-11">
                                            <div class="text-sm text-gray-600">
                                                <span class="font-medium">{{ usuario.nombre_completo }}</span>
                                                <span v-if="usuario.numero_documento" class="ml-2">
                                                    ({{ usuario.tipo_documento }}: {{ usuario.numero_documento }})
                                                </span>
                                                <span v-if="usuario.telefono" class="ml-2">
                                                    📞 {{ usuario.telefono }}
                                                </span>
                                            </div>
                                        </div>
                                        <div v-else class="mt-2 ml-11">
                                            <div class="text-sm text-orange-600">
                                                ⚠️ Sin empleado asignado
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <div class="flex space-x-2">
                                            <Link
                                                :href="getRoute('usuarios.show', { id: usuario.id })"
                                                class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-md text-xs font-medium hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                            >
                                                Ver
                                            </Link>
                                            <Link
                                                :href="getRoute('usuarios.edit', { id: usuario.id })"
                                                class="inline-flex items-center px-3 py-1.5 bg-blue-100 text-blue-700 rounded-md text-xs font-medium hover:bg-blue-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                            >
                                                Editar
                                            </Link>
                                            <button
                                                @click="toggleStatus(usuario)"
                                                :class="[
                                                    'inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium',
                                                    usuario.activo 
                                                        ? 'bg-orange-100 text-orange-700 hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500'
                                                        : 'bg-green-100 text-green-700 hover:bg-green-200 focus:outline-none focus:ring-2 focus:ring-green-500'
                                                ]"
                                            >
                                                {{ usuario.activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                            <button
                                                @click="deleteUsuario(usuario)"
                                                class="inline-flex items-center px-3 py-1.5 bg-red-100 text-red-700 rounded-md text-xs font-medium hover:bg-red-200 focus:outline-none focus:ring-2 focus:ring-red-500"
                                            >
                                                Eliminar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="px-6 py-12 text-center">
                            <div class="text-gray-400">
                                <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No se encontraron usuarios
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No hay usuarios registrados o no coinciden con la búsqueda.
                            </p>
                            <div class="mt-6">
                                <Link
                                    :href="getRoute('usuarios.create')"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 active:bg-blue-900 focus:outline-none focus:border-blue-900 focus:ring focus:ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150"
                                >
                                    Crear Primer Usuario
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="hasUsuarios && props.usuarios.meta.last_page > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <Link
                                    :href="props.usuarios.links.prev?.url"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    :href="props.usuarios.links.next?.url"
                                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Siguiente
                                </Link>
                            </div>
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Mostrando
                                        <span class="font-medium">{{ props.usuarios.meta.from }}</span>
                                        a
                                        <span class="font-medium">{{ props.usuarios.meta.to }}</span>
                                        de
                                        <span class="font-medium">{{ props.usuarios.meta.total }}</span>
                                        resultados
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                        <template v-for="link in props.usuarios.links.links" :key="link.label">
                                            <Link
                                                v-if="link.url"
                                                :href="link.url"
                                                :class="{
                                                    'bg-blue-50 border-blue-500 text-blue-600': link.active,
                                                    'bg-white border-gray-300 text-gray-500 hover:bg-gray-50': !link.active
                                                }"
                                                class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                                v-html="link.label"
                                            />
                                            <span
                                                v-else
                                                class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-gray-100 text-sm font-medium text-gray-700"
                                                v-html="link.label"
                                            />
                                        </template>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
