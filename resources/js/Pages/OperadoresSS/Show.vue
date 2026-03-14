<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    operador: any
}

const props = defineProps<Props>()

// Estado
const showToggleStatusModal = ref(false)

// Métodos
const toggleStatus = () => {
    router.put(`/operadores-ss/api/${props.operador.id}/toggle-status`, {}, {
        onSuccess: () => {
            showToggleStatusModal.value = false
            router.reload()
        }
    })
}

const confirmToggleStatus = () => {
    showToggleStatusModal.value = true
}

// Computed
const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getTipoColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getEstadoLabel = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo'
}

const getEstadoColor = (activo: boolean) => {
    return activo ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'
}

const getAfiliacionesCount = computed(() => {
    return props.operador.afiliaciones_ss_count || 0
})

const getAfiliacionesActivas = computed(() => {
    return props.operador.afiliaciones_activas_count || 0
})

const getAfiliacionesInactivas = computed(() => {
    return getAfiliacionesCount.value - getAfiliacionesActivas.value
})

const getProgresoAfiliaciones = computed(() => {
    const total = getAfiliacionesCount.value
    if (total === 0) return 0
    return Math.round((getAfiliacionesActivas.value / total) * 100)
})

const getProgresoColor = (progreso: number) => {
    if (progreso >= 80) return 'bg-green-500'
    if (progreso >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}

const getFechaCreacion = computed(() => {
    return new Date(props.operador.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.operador.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getFechaActualizacion = computed(() => {
    return props.operador.updated_at ? new Date(props.operador.updated_at).toLocaleString('es-CO') : 'N/A'
})

const getDiasDesdeActualizacion = computed(() => {
    if (!props.operador.updated_at) return null
    const actualizacion = new Date(props.operador.updated_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - actualizacion.getTime()) / (1000 * 60 * 60 * 24))
})

const estaActivo = computed(() => {
    return props.operador.activo
})

const tieneAfiliaciones = computed(() => {
    return getAfiliacionesCount.value > 0
})

const getUltimasAfiliaciones = computed(() => {
    return props.operador.afiliaciones_ss?.slice(0, 5) || []
})

const getDescripcionTipo = (tipo: string) => {
    const descripciones: { [key: string]: string } = {
        'PENSION': 'Fondos de pensiones para jubilación y pensiones',
        'SALUD': 'Entidades de salud y medicina prepagada',
        'ARL': 'Administradoras de riesgos laborales',
        'CAJA_COMPENSACION': 'Cajas de compensación familiar',
    }
    return descripciones[tipo] || ''
}

const getContactoCompleto = computed(() => {
    const contacto = []
    if (props.operador.telefono) contacto.push(props.operador.telefono)
    if (props.operador.email) contacto.push(props.operador.email)
    return contacto.join(' / ') || 'No especificado'
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/operadores-ss"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Operadores de Seguridad Social
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles del Operador de Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa del operador y sus afiliaciones
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/operadores-ss/${operador.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="!estaActivo" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">🔴</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Operador Inactivo
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Este operador está inactivo y no puede recibir nuevas afiliaciones.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">🟢</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Operador Activo
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Este operador está activo y puede recibir nuevas afiliaciones.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información General -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Información Básica -->
            <div class="lg:col-span-2">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información del Operador
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Nombre del Operador
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ operador.nombre }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    NIT
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ operador.nit }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Código
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ operador.codigo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tipo de Operador
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(operador.tipo)}`">
                                        {{ getTipoLabel(operador.tipo) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(operador.activo)}`">
                                        {{ getEstadoLabel(operador.activo) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Contacto
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getContactoCompleto }}
                                </dd>
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Dirección
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ operador.direccion || 'No especificada' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Fecha de Creación
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getFechaCreacion }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Antigüedad
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getDiasDesdeCreacion }} días
                                </dd>
                            </div>

                            <div v-if="getFechaActualizacion !== 'N/A'">
                                <dt class="text-sm font-medium text-gray-500">
                                    Última Actualización
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getFechaActualizacion }}
                                </dd>
                            </div>

                            <div v-if="getDiasDesdeActualizacion !== null">
                                <dt class="text-sm font-medium text-gray-500">
                                    Días desde Actualización
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getDiasDesdeActualizacion }} días
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Estadísticas y Acciones -->
            <div>
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Estadísticas de Afiliaciones
                        </h3>

                        <div class="space-y-4">
                            <!-- Total de Afiliaciones -->
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-900">
                                    {{ getAfiliacionesCount }}
                                </div>
                                <div class="text-sm text-gray-500">Total de Afiliaciones</div>
                            </div>

                            <!-- Afiliaciones Activas -->
                            <div class="flex justify-between items-center">
                                <dt class="text-sm font-medium text-gray-600">Afiliaciones Activas</dt>
                                <dd class="text-sm font-medium text-green-600">
                                    {{ getAfiliacionesActivas }}
                                </dd>
                            </div>

                            <!-- Afiliaciones Inactivas -->
                            <div class="flex justify-between items-center">
                                <dt class="text-sm font-medium text-gray-600">Afiliaciones Inactivas</dt>
                                <dd class="text-sm font-medium text-red-600">
                                    {{ getAfiliacionesInactivas }}
                                </dd>
                            </div>

                            <!-- Barra de Progreso -->
                            <div v-if="tieneAfiliaciones">
                                <div class="flex justify-between text-sm mb-2">
                                    <span class="font-medium text-gray-700">Progreso de Activas</span>
                                    <span class="font-medium text-gray-700">{{ getProgresoAfiliaciones }}%</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-3">
                                    <div 
                                        :class="`h-3 rounded-full ${getProgresoColor(getProgresoAfiliaciones)}`"
                                        :style="`width: ${getProgresoAfiliaciones}%`"
                                    ></div>
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="pt-4 border-t">
                                <PrimaryButton @click="confirmToggleStatus" class="w-full">
                                    {{ operador.activo ? '🔴 Desactivar' : '🟢 Activar' }}
                                </PrimaryButton>
                                <p class="mt-2 text-sm text-gray-500 text-center">
                                    {{ operador.activo ? 'Desactivar para impedir nuevas afiliaciones' : 'Activar para permitir afiliaciones' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Tipo -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información del Tipo de Operador
                    </h3>

                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <span :class="`inline-flex px-3 py-2 text-lg font-semibold rounded-full ${getTipoColor(operador.tipo)}`">
                                {{ getTipoLabel(operador.tipo) }}
                            </span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">
                                {{ getDescripcionTipo(operador.tipo) }}
                            </p>
                            <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-gray-50 p-4 rounded-md">
                                    <h4 class="text-sm font-medium text-gray-900 mb-2">Características</h4>
                                    <ul class="text-sm text-gray-600 space-y-1">
                                        <li v-if="operador.tipo === 'PENSION'">• Administración de pensiones de jubilación</li>
                                        <li v-if="operador.tipo === 'PENSION'">• Fondos de pensiones obligatorios</li>
                                        <li v-if="operador.tipo === 'SALUD'">• Planes de salud y medicina prepagada</li>
                                        <li v-if="operador.tipo === 'SALUD'">• Servicios médicos y hospitalarios</li>
                                        <li v-if="operador.tipo === 'ARL'">• Cobertura de riesgos laborales</li>
                                        <li v-if="operador.tipo === 'ARL'">• Prevención de accidentes laborales</li>
                                        <li v-if="operador.tipo === 'CAJA_COMPENSACION'">• Subsidios familiares</li>
                                        <li v-if="operador.tipo === 'CAJA_COMPENSACION'">• Programas de bienestar social</li>
                                    </ul>
                                </div>
                                <div class="bg-blue-50 p-4 rounded-md">
                                    <h4 class="text-sm font-medium text-blue-900 mb-2">Aplicación en el Sistema</h4>
                                    <ul class="text-sm text-blue-700 space-y-1">
                                        <li>• Afiliaciones de empleados</li>
                                        <li>• Liquidaciones de seguridad social</li>
                                        <li>• Reportes de aportes</li>
                                        <li>• Cálculos de contribuciones</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Últimas Afiliaciones -->
        <div v-if="tieneAfiliaciones" class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            Últimas Afiliaciones
                        </h3>
                        <Link href="/afiliaciones-ss" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver todas →
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Empleado
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Contrato
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Fecha Inicio
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Estado
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="afiliacion in getUltimasAfiliaciones" :key="afiliacion.id">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ afiliacion.contrato?.empleado?.primer_nombre }} {{ afiliacion.contrato?.empleado?.primer_apellido }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ afiliacion.contrato?.empleado?.num_doc }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        #{{ afiliacion.contrato_id }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ new Date(afiliacion.fecha_inicio).toLocaleDateString('es-CO') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                            afiliacion.fecha_fin ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'
                                        }`">
                                            {{ afiliacion.fecha_fin ? 'Inactiva' : 'Activa' }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sin Afiliaciones -->
        <div v-else class="mt-8">
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                <div class="text-gray-400 text-lg mb-2">👥</div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">
                    Sin Afiliaciones
                </h3>
                <p class="text-sm text-gray-500">
                    Este operador aún no tiene afiliaciones registradas en el sistema.
                </p>
                <div class="mt-6">
                    <Link href="/afiliaciones-ss/create">
                        <PrimaryButton>
                            Crear Afiliación
                        </PrimaryButton>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Modal de Cambiar Estado -->
        <div v-if="showToggleStatusModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">
                        {{ operador.activo ? 'Desactivar' : 'Activar' }} Operador
                    </h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea {{ operador.activo ? 'desactivar' : 'activar' }} el operador 
                        "{{ operador.nombre }}"?
                        <br><br>
                        <strong>Tipo:</strong> {{ getTipoLabel(operador.tipo) }}<br>
                        <strong>Código:</strong> {{ operador.codigo }}<br>
                        <strong>Afiliaciones:</strong> {{ getAfiliacionesCount }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showToggleStatusModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="toggleStatus">
                            {{ operador.activo ? 'Desactivar' : 'Activar' }}
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
