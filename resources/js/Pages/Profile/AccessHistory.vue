<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AppLayout.vue';

interface Acceso {
    id: number;
    ip_address: string;
    user_agent: string;
    fecha_acceso: string;
    exitoso: boolean;
    session_duration?: string;
}

interface Pagination {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
}

interface Props {
    historial: Acceso[];
    pagination: Pagination;
}

const props = defineProps<Props>();

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const formatFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatFechaCorta = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-ES', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getStatusBadgeClass = (exitoso: boolean) => {
    return exitoso 
        ? 'bg-green-100 text-green-800' 
        : 'bg-red-100 text-red-800';
};

const getStatusText = (exitoso: boolean) => {
    return exitoso ? 'Exitoso' : 'Fallido';
};

const getStatusIcon = (exitoso: boolean) => {
    return exitoso ? '✅' : '❌';
};

const getUserAgentInfo = (userAgent: string) => {
    // Simple user agent parsing
    if (userAgent.includes('Chrome')) return 'Chrome';
    if (userAgent.includes('Firefox')) return 'Firefox';
    if (userAgent.includes('Safari')) return 'Safari';
    if (userAgent.includes('Edge')) return 'Edge';
    return 'Otro';
};

const getOSInfo = (userAgent: string) => {
    if (userAgent.includes('Windows')) return 'Windows';
    if (userAgent.includes('Mac')) return 'macOS';
    if (userAgent.includes('Linux')) return 'Linux';
    if (userAgent.includes('Android')) return 'Android';
    if (userAgent.includes('iOS')) return 'iOS';
    return 'Otro';
};

const getDeviceType = (userAgent: string) => {
    if (userAgent.includes('Mobile') || userAgent.includes('Android') || userAgent.includes('iPhone')) {
        return 'Móvil';
    }
    if (userAgent.includes('Tablet') || userAgent.includes('iPad')) {
        return 'Tablet';
    }
    return 'Escritorio';
};

// Computed properties
const tieneHistorial = computed(() => props.historial.length > 0);
const totalAccesos = computed(() => props.pagination.total);
const accesosExitosos = computed(() => props.historial.filter(a => a.exitoso).length);
const accesosFallidos = computed(() => props.historial.filter(a => !a.exitoso).length);
const tasaExito = computed(() => {
    if (props.historial.length === 0) return 0;
    return Math.round((accesosExitosos.value / props.historial.length) * 100);
});

// Methods for pagination
const getPageUrl = (page: number) => {
    return getRoute('profile.access-history', { page });
};
</script>

<template>
    <Head title="Historial de Acceso" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('profile.index')"
                    class="text-gray-600 hover:text-gray-800 mr-4"
                >
                    ← Volver a Mi Perfil
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Historial de Acceso
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ totalAccesos }}</div>
                                <div class="text-sm text-gray-500">Total de Accesos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ accesosExitosos }}</div>
                                <div class="text-sm text-gray-500">Accesos Exitosos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-red-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ accesosFallidos }}</div>
                                <div class="text-sm text-gray-500">Accesos Fallidos</div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 bg-purple-100 rounded-lg p-3">
                                <svg class="h-6 w-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                            </div>
                            <div class="ml-4">
                                <div class="text-lg font-semibold text-gray-900">{{ tasaExito }}%</div>
                                <div class="text-sm text-gray-500">Tasa de Éxito</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Access History Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-medium text-gray-900">
                                Historial de Accesos
                            </h3>
                            <span class="text-sm text-gray-500">
                                Mostrando {{ historial.length }} de {{ totalAccesos }} registros
                            </span>
                        </div>

                        <div v-if="tieneHistorial" class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Estado
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Fecha y Hora
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Dirección IP
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Navegador
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Sistema Operativo
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Dispositivo
                                        </th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            Duración
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr
                                        v-for="acceso in historial"
                                        :key="acceso.id"
                                        class="hover:bg-gray-50"
                                    >
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div
                                                    :class="getStatusBadgeClass(acceso.exitoso)"
                                                    class="w-8 h-8 rounded-full flex items-center justify-center mr-3"
                                                >
                                                    <span class="text-sm">
                                                        {{ getStatusIcon(acceso.exitoso) }}
                                                    </span>
                                                </div>
                                                <span
                                                    :class="getStatusBadgeClass(acceso.exitoso)"
                                                    class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                                >
                                                    {{ getStatusText(acceso.exitoso) }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <div>
                                                <div class="font-medium">{{ formatFechaCorta(acceso.fecha_acceso) }}</div>
                                                <div class="text-gray-500">{{ formatFecha(acceso.fecha_acceso) }}</div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ acceso.ip_address }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <div class="flex items-center">
                                                <span class="mr-2">
                                                    {{ getUserAgentInfo(acceso.user_agent) }}
                                                </span>
                                                <div class="text-xs text-gray-500">
                                                    {{ getDeviceType(acceso.user_agent) }}
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ getOSInfo(acceso.user_agent) }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <span
                                                :class="{
                                                    'bg-blue-100 text-blue-800': getDeviceType(acceso.user_agent) === 'Escritorio',
                                                    'bg-green-100 text-green-800': getDeviceType(acceso.user_agent) === 'Móvil',
                                                    'bg-purple-100 text-purple-800': getDeviceType(acceso.user_agent) === 'Tablet'
                                                }"
                                                class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full"
                                            >
                                                {{ getDeviceType(acceso.user_agent) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            <span v-if="acceso.session_duration" class="font-medium">
                                                {{ acceso.session_duration }}
                                            </span>
                                            <span v-else class="text-gray-500">
                                                N/A
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="text-center py-12">
                            <div class="text-gray-400">
                                <svg class="mx-auto h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                No hay historial de accesos
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                No se encontraron registros de acceso en el período seleccionado.
                            </p>
                        </div>
                    </div>

                    <!-- Pagination -->
                    <div v-if="pagination.last_page > 1" class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <Link
                                    v-if="pagination.current_page > 1"
                                    :href="getPageUrl(pagination.current_page - 1)"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Anterior
                                </Link>
                                <Link
                                    v-if="pagination.current_page < pagination.last_page"
                                    :href="getPageUrl(pagination.current_page + 1)"
                                    class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Siguiente
                                </Link>
                            </div>
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Mostrando página
                                        <span class="font-medium">{{ pagination.current_page }}</span>
                                        de
                                        <span class="font-medium">{{ pagination.last_page }}</span>
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                        <Link
                                            v-if="pagination.current_page > 1"
                                            :href="getPageUrl(pagination.current_page - 1)"
                                            class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                        >
                                            Anterior
                                        </Link>
                                        <template v-for="page in Math.min(pagination.last_page, 5)" :key="page">
                                            <Link
                                                v-if="page === pagination.current_page"
                                                class="relative inline-flex items-center px-4 py-2 border border-purple-500 bg-purple-50 text-sm font-medium text-purple-600"
                                            >
                                                {{ page }}
                                            </Link>
                                            <Link
                                                v-else
                                                :href="getPageUrl(page)"
                                                class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"
                                            >
                                                {{ page }}
                                            </Link>
                                        </template>
                                        <Link
                                            v-if="pagination.current_page < pagination.last_page"
                                            :href="getPageUrl(pagination.current_page + 1)"
                                            class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                        >
                                            Siguiente
                                        </Link>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Information -->
                <div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-blue-800">
                                Información de Seguridad
                            </h3>
                            <div class="mt-2 text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>El historial de accesos registra todos los intentos de inicio de sesión</li>
                                    <li>Se incluye la dirección IP, navegador y dispositivo utilizado</li>
                                    <li>Los accesos fallidos podrían indicar intentos de acceso no autorizado</li>
                                    <li>Si detectas actividad sospechosa, contacta al administrador del sistema</li>
                                    <li>La duración de la sesión se calcula desde el inicio hasta el cierre</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Acciones Rápidas</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <Link
                                :href="getRoute('profile.index')"
                                class="flex items-center justify-center px-4 py-3 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                Volver a Mi Perfil
                            </Link>
                            <Link
                                :href="getRoute('profile.change-password')"
                                class="flex items-center justify-center px-4 py-3 bg-orange-100 text-orange-700 rounded-md hover:bg-orange-200 focus:outline-none focus:ring-2 focus:ring-orange-500 text-sm font-medium"
                            >
                                <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                Cambiar Contraseña
                            </Link>
                            <Link
                                :href="getRoute('profile.roles-and-permissions')"
                                class="flex items-center justify-center px-4 py-3 bg-purple-100 text-purple-700 rounded-md hover:bg-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500 text-sm font-medium"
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
