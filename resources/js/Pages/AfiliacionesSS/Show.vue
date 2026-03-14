<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    afiliacion: any
}

const props = defineProps<Props>()

// Estado
const showFinalizarModal = ref(false)
const showTransferirModal = ref(false)

// Métodos
const finalizarAfiliacion = () => {
    router.put(`/afiliaciones-ss/api/${props.afiliacion.id}/finalizar`, {}, {
        onSuccess: () => {
            showFinalizarModal.value = false
            router.reload()
        }
    })
}

const transferirAfiliacion = () => {
    router.put(`/afiliaciones-ss/api/${props.afiliacion.id}/transferir`, {}, {
        onSuccess: () => {
            showTransferirModal.value = false
            router.reload()
        }
    })
}

const confirmFinalizar = () => {
    showFinalizarModal.value = true
}

const confirmTransferir = () => {
    showTransferirModal.value = true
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

const getEstadoLabel = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'Inactiva' : 'Activa'
}

const getEstadoColor = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'
}

const getEmpleadoInfo = (afiliacion: any) => {
    return `${afiliacion.contrato?.empleado?.primer_nombre || ''} ${afiliacion.contrato?.empleado?.primer_apellido || ''} (${afiliacion.contrato?.empleado?.num_doc || ''})`
}

const getOperadorInfo = (afiliacion: any) => {
    return `${afiliacion.operador_ss?.nombre || 'N/A'} (${getTipoLabel(afiliacion.operador_ss?.tipo || '')})`
}

const getDuracion = computed(() => {
    if (!props.afiliacion.fecha_inicio) return 'N/A'
    
    const inicio = new Date(props.afiliacion.fecha_inicio)
    const fin = props.afiliacion.fecha_fin ? new Date(props.afiliacion.fecha_fin) : new Date()
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
    const meses = Math.floor(dias / 30.44)
    const anios = Math.floor(meses / 12)
    
    if (anios > 0) {
        return `${anios} años, ${meses % 12} meses`
    } else if (meses > 0) {
        return `${meses} meses`
    } else {
        return `${dias} días`
    }
})

const estaActiva = computed(() => {
    return !props.afiliacion.fecha_fin
})

const puedeFinalizar = computed(() => {
    return estaActiva.value
})

const puedeTransferir = computed(() => {
    return estaActiva.value
})

const getLiquidacionesCount = computed(() => {
    return props.afiliacion.liquidaciones_ss_count || 0
})

const getFechaCreacion = computed(() => {
    return new Date(props.afiliacion.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.afiliacion.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getFechaActualizacion = computed(() => {
    return props.afiliacion.updated_at ? new Date(props.afiliacion.updated_at).toLocaleString('es-CO') : 'N/A'
})

const getDiasDesdeActualizacion = computed(() => {
    if (!props.afiliacion.updated_at) return null
    const actualizacion = new Date(props.afiliacion.updated_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - actualizacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getPeriodoInfo = computed(() => {
    const inicio = new Date(props.afiliacion.fecha_inicio).toLocaleDateString('es-CO')
    const fin = props.afiliacion.fecha_fin ? new Date(props.afiliacion.fecha_fin).toLocaleDateString('es-CO') : 'Indefinida'
    return `${inicio} al ${fin}`
})

const getContratoInfo = computed(() => {
    return props.afiliacion.contrato ? `#${props.afiliacion.contrato_id} - ${props.afiliacion.contrato.cargo?.nombre || 'No asignado'}` : 'N/A'
})

const getEmpresaInfo = computed(() => {
    return props.afiliacion.contrato?.empresa?.razon_social || 'N/A'
})

const getUltimasLiquidaciones = computed(() => {
    return props.afiliacion.liquidaciones_ss?.slice(0, 5) || []
})

const getDescripcionTipo = (tipo: string) => {
    const descripciones: { [key: string]: string } = {
        'PENSION': 'Fondo de pensiones para jubilación y pensiones',
        'SALUD': 'Entidad de salud y medicina prepagada',
        'ARL': 'Administradora de riesgos laborales',
        'CAJA_COMPENSACION': 'Caja de compensación familiar',
    }
    return descripciones[tipo] || ''
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/afiliaciones-ss"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Afiliaciones de Seguridad Social
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles de la Afiliación
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa de la afiliación a seguridad social
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/afiliaciones-ss/${afiliacion.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="!estaActiva" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">🔴</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Afiliación Inactiva
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Esta afiliación ha sido finalizada y ya no está activa.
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
                        Afiliación Activa
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Esta afiliación está activa y vigente para liquidaciones de seguridad social.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información General -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Información de la Afiliación -->
            <div class="lg:col-span-2">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información de la Afiliación
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    ID de la Afiliación
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    #{{ afiliacion.id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(afiliacion)}`">
                                        {{ getEstadoLabel(afiliacion) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empleado
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpleadoInfo(afiliacion) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Contrato
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getContratoInfo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Operador
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(afiliacion.operador_ss?.tipo)}`">
                                        {{ getOperadorInfo(afiliacion) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empresa
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpresaInfo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Período
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getPeriodoInfo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Duración
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getDuracion }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Liquidaciones
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getLiquidacionesCount }}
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
                            Estadísticas y Acciones
                        </h3>

                        <div class="space-y-4">
                            <!-- Liquidaciones -->
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-900">
                                    {{ getLiquidacionesCount }}
                                </div>
                                <div class="text-sm text-gray-500">Liquidaciones Realizadas</div>
                            </div>

                            <!-- Período -->
                            <div class="flex justify-between items-center">
                                <dt class="text-sm font-medium text-gray-600">Período</dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ getDuracion }}
                                </dd>
                            </div>

                            <!-- Acciones según estado -->
                            <div v-if="estaActiva" class="pt-4 border-t space-y-3">
                                <PrimaryButton @click="confirmFinalizar" class="w-full">
                                    🏁 Finalizar Afiliación
                                </PrimaryButton>
                                <p class="mt-2 text-sm text-gray-500 text-center">
                                    Finalizar la afiliación cuando el empleado se retire
                                </p>

                                <SecondaryButton @click="confirmTransferir" class="w-full">
                                    🔄 Transferir Afiliación
                                </SecondaryButton>
                                <p class="mt-2 text-sm text-gray-500 text-center">
                                    Transferir a otro operador de seguridad social
                                </p>
                            </div>

                            <div v-else class="pt-4 border-t">
                                <div class="text-center">
                                    <div class="text-red-600 text-lg mb-2">🔴</div>
                                    <p class="text-sm text-gray-500">
                                        Afiliación finalizada
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Empleado y Contrato -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Información del Empleado -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información del Empleado
                    </h3>

                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Empleado</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ getEmpleadoInfo(afiliacion) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Contrato</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                #{{ afiliacion.contrato_id }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Cargo</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ afiliacion.contrato?.cargo?.nombre || 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ getEmpresaInfo }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Salario Base</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                ${{ afiliacion.contrato?.salario_base?.toLocaleString('es-CO') || 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Fecha de Ingreso</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ afiliacion.contrato?.fecha_ingreso ? new Date(afiliacion.contrato.fecha_ingreso).toLocaleDateString('es-CO') : 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Estado del Contrato</dt>
                            <dd class="mt-1">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                    afiliacion.contrato?.estado === 'ACTIVO' 
                                        ? 'text-green-600 bg-green-50' 
                                        : 'text-gray-600 bg-gray-50'
                                }`">
                                    {{ afiliacion.contrato?.estado || 'N/A' }}
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Información del Operador -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información del Operador
                    </h3>

                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <span :class="`inline-flex px-3 py-2 text-lg font-semibold rounded-full ${getTipoColor(afiliacion.operador_ss?.tipo)}`">
                                {{ getTipoLabel(afiliacion.operador_ss?.tipo) }}
                            </span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">
                                {{ getDescripcionTipo(afiliacion.operador_ss?.tipo) }}
                            </p>
                            <dl class="mt-4 space-y-2">
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Nombre:</dt>
                                    <dd class="text-sm text-gray-900">{{ afiliacion.operador_ss?.nombre }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">NIT:</dt>
                                    <dd class="text-sm text-gray-900">{{ afiliacion.operador_ss?.nit }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Código:</dt>
                                    <dd class="text-sm text-gray-900">{{ afiliacion.operador_ss?.codigo }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Contacto:</dt>
                                    <dd class="text-sm text-gray-900">
                                        {{ afiliacion.operador_ss?.telefono || 'No especificado' }} / {{ afiliacion.operador_ss?.email || 'No especificado' }}
                                    </dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Dirección:</dt>
                                    <dd class="text-sm text-gray-900">{{ afiliacion.operador_ss?.direccion || 'No especificada' }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Estado:</dt>
                                    <dd class="text-sm text-gray-900">
                                        <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                            afiliacion.operador_ss?.activo ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'
                                        }`">
                                            {{ afiliacion.operador_ss?.activo ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Últimas Liquidaciones -->
        <div v-if="getLiquidacionesCount > 0" class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">
                            Últimas Liquidaciones
                        </h3>
                        <Link href="/liquidaciones-ss" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver todas →
                        </Link>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Período
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Total Aportes
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Estado
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="liquidacion in getUltimasLiquidaciones" :key="liquidacion.id">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ new Date(liquidacion.fecha_inicio).toLocaleDateString('es-CO') }} al {{ new Date(liquidacion.fecha_fin).toLocaleDateString('es-CO') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        ${{ liquidacion.total_aportes?.toLocaleString('es-CO') || '0' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                            liquidacion.estado === 'PAGADA' ? 'text-green-600 bg-green-50' :
                                            liquidacion.estado === 'APROBADA' ? 'text-yellow-600 bg-yellow-50' :
                                            'text-gray-600 bg-gray-50'
                                        }`">
                                            {{ liquidacion.estado }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sin Liquidaciones -->
        <div v-else class="mt-8">
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-8 text-center">
                <div class="text-gray-400 text-lg mb-2">📊</div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">
                    Sin Liquidaciones
                </h3>
                <p class="text-sm text-gray-500">
                    Esta afiliación aún no tiene liquidaciones registradas en el sistema.
                </p>
                <div class="mt-6">
                    <Link href="/liquidaciones-ss/create">
                        <PrimaryButton>
                            Crear Liquidación
                        </PrimaryButton>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Modal de Finalizar Afiliación -->
        <div v-if="showFinalizarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Finalizar Afiliación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea finalizar la afiliación del empleado 
                        "{{ getEmpleadoInfo(afiliacion) }}"?
                        <br><br>
                        <strong>Operador:</strong> {{ getOperadorInfo(afiliacion) }}<br>
                        <strong>Período:</strong> {{ getPeriodoInfo }}<br>
                        <strong>Duración:</strong> {{ getDuracion }}<br>
                        <strong>Liquidaciones:</strong> {{ getLiquidacionesCount }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showFinalizarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="finalizarAfiliacion">
                            Finalizar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Transferir Afiliación -->
        <div v-if="showTransferirModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Transferir Afiliación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea transferir la afiliación del empleado 
                        "{{ getEmpleadoInfo(afiliacion) }}"?
                        <br><br>
                        <strong>Operador Actual:</strong> {{ getOperadorInfo(afiliacion) }}<br>
                        <strong>Período:</strong> {{ getPeriodoInfo }}<br>
                        <strong>Duración:</strong> {{ getDuracion }}<br>
                        <strong>Liquidaciones:</strong> {{ getLiquidacionesCount }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showTransferirModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="transferirAfiliacion">
                            Transferir
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
