<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    liquidacion: any
}

const props = defineProps<Props>()

// Estado
const showAprobarModal = ref(false)

// Métodos
const aprobarLiquidacion = () => {
    router.put(`/liquidaciones-ss/api/${props.liquidacion.id}/aprobar`, {}, {
        onSuccess: () => {
            showAprobarModal.value = false
            router.reload()
        }
    })
}

const confirmAprobar = () => {
    showAprobarModal.value = true
}

// Computed
const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'CALCULADA': 'Calculada',
        'APROBADA': 'Aprobada',
        'PAGADA': 'Pagada',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string) => {
    const colores: { [key: string]: string } = {
        'CALCULADA': 'text-gray-600 bg-gray-50',
        'APROBADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

const getAfiliacionInfo = (liquidacion: any) => {
    const afiliacion = liquidacion.afiliacion_ss
    if (!afiliacion) return 'N/A'
    
    const empleado = afiliacion.contrato?.empleado
    const operador = afiliacion.operador_ss
    
    const empleadoInfo = empleado 
        ? `${empleado.primer_nombre} ${empleado.primer_apellido} (${empleado.num_doc})`
        : 'Empleado N/A'
    
    const operadorInfo = operador 
        ? `${operador.nombre} (${operador.tipo})`
        : 'Operador N/A'
    
    return `${empleadoInfo} - ${operadorInfo}`
}

const getPeriodoInfo = (liquidacion: any) => {
    const inicio = new Date(liquidacion.fecha_inicio).toLocaleDateString('es-CO')
    const fin = new Date(liquidacion.fecha_fin).toLocaleDateString('es-CO')
    return `${inicio} al ${fin}`
}

const getDuracion = computed(() => {
    if (!props.liquidacion.fecha_inicio || !props.liquidacion.fecha_fin) return 'N/A'
    
    const inicio = new Date(props.liquidacion.fecha_inicio)
    const fin = new Date(props.liquidacion.fecha_fin)
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24)) + 1
    
    if (dias < 30) return `${dias} días`
    if (dias < 365) return `${Math.floor(dias / 30)} meses`
    return `${Math.floor(dias / 365)} años`
})

const estaCalculada = computed(() => {
    return props.liquidacion.estado === 'CALCULADA'
})

const estaAprobada = computed(() => {
    return props.liquidacion.estado === 'APROBADA'
})

const estaPagada = computed(() => {
    return props.liquidacion.estado === 'PAGADA'
})

const puedeAprobar = computed(() => {
    return estaCalculada.value
})

const getFechaCreacion = computed(() => {
    return new Date(props.liquidacion.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.liquidacion.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getFechaActualizacion = computed(() => {
    return props.liquidacion.updated_at ? new Date(props.liquidacion.updated_at).toLocaleString('es-CO') : 'N/A'
})

const getDiasDesdeActualizacion = computed(() => {
    if (!props.liquidacion.updated_at) return null
    const actualizacion = new Date(props.liquidacion.updated_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - actualizacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getTotalAportes = computed(() => {
    return props.liquidacion.total_aportes || 0
})

const getTotalEmpleado = computed(() => {
    return props.liquidacion.total_empleado || 0
})

const getTotalEmpleador = computed(() => {
    return props.liquidacion.total_empleador || 0
})

const getSalarioBase = computed(() => {
    return props.liquidacion.afiliacion_ss?.contrato?.salario_base || 0
})

const getTipoOperador = computed(() => {
    return props.liquidacion.afiliacion_ss?.operador_ss?.tipo || 'N/A'
})

const getOperadorColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getPorcentajeEmpleado = computed(() => {
    const tipo = getTipoOperador.value
    switch (tipo) {
        case 'PENSION': return 4
        case 'SALUD': return 4
        case 'ARL': return 0
        case 'CAJA_COMPENSACION': return 0
        default: return 0
    }
})

const getPorcentajeEmpleador = computed(() => {
    const tipo = getTipoOperador.value
    switch (tipo) {
        case 'PENSION': return 12
        case 'SALUD': return 8.5
        case 'ARL': return 0.5
        case 'CAJA_COMPENSACION': return 4
        default: return 0
    }
})

const getPorcentajeTotal = computed(() => {
    return getPorcentajeEmpleado.value + getPorcentajeEmpleador.value
})

const getEmpleadoInfo = computed(() => {
    const empleado = props.liquidacion.afiliacion_ss?.contrato?.empleado
    return empleado ? `${empleado.primer_nombre} ${empleado.primer_apellido} (${empleado.num_doc})` : 'N/A'
})

const getContratoInfo = computed(() => {
    const contrato = props.liquidacion.afiliacion_ss?.contrato
    return contrato ? `#${contrato.id} - ${contrato.cargo?.nombre || 'No asignado'}` : 'N/A'
})

const getOperadorInfo = computed(() => {
    const operador = props.liquidacion.afiliacion_ss?.operador_ss
    return operador ? `${operador.nombre} (${operador.tipo})` : 'N/A'
})

const getEmpresaInfo = computed(() => {
    return props.liquidacion.afiliacion_ss?.contrato?.empresa?.razon_social || 'N/A'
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
                    href="/liquidaciones-ss"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Liquidaciones de Seguridad Social
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles de la Liquidación
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa de la liquidación de aportes a seguridad social
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/liquidaciones-ss/${liquidacion.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="estaCalculada" class="mt-6 bg-gray-50 border-l-4 border-gray-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-gray-400 text-xl">📊</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-gray-800">
                        Liquidación Calculada
                    </h3>
                    <div class="mt-2 text-sm text-gray-700">
                        <p>
                            Esta liquidación está calculada y lista para ser aprobada.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="estaAprobada" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">✅</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Liquidación Aprobada
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Esta liquidación está aprobada y lista para generar pagos.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="estaPagada" class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">💰</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Liquidación Pagada
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Esta liquidación ha sido pagada completamente.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información General -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Información de la Liquidación -->
            <div class="lg:col-span-2">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información de la Liquidación
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    ID de la Liquidación
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    #{{ liquidacion.id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(liquidacion.estado)}`">
                                        {{ getEstadoLabel(liquidacion.estado) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empleado
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpleadoInfo }}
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
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getOperadorColor(getTipoOperador)}`">
                                        {{ getOperadorInfo }}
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
                                    {{ getPeriodoInfo(liquidacion) }}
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
                                    Días Trabajados
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ liquidacion.dias_trabajados || 'N/A' }}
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
                            Resumen Financiero
                        </h3>

                        <div class="space-y-4">
                            <!-- Total de Aportes -->
                            <div class="text-center">
                                <div class="text-3xl font-bold text-gray-900">
                                    ${{ getTotalAportes.toLocaleString('es-CO') }}
                                </div>
                                <div class="text-sm text-gray-500">Total de Aportes</div>
                            </div>

                            <!-- Desglose -->
                            <div class="space-y-3">
                                <div class="flex justify-between items-center">
                                    <dt class="text-sm font-medium text-gray-600">Empleado</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        ${{ getTotalEmpleado.toLocaleString('es-CO') }}
                                    </dd>
                                </div>

                                <div class="flex justify-between items-center">
                                    <dt class="text-sm font-medium text-gray-600">Empleador</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        ${{ getTotalEmpleador.toLocaleString('es-CO') }}
                                    </dd>
                                </div>

                                <div class="flex justify-between items-center">
                                    <dt class="text-sm font-medium text-gray-600">Salario Base</dt>
                                    <dd class="text-sm font-medium text-gray-900">
                                        ${{ getSalarioBase.toLocaleString('es-CO') }}
                                    </dd>
                                </div>
                            </div>

                            <!-- Acciones según estado -->
                            <div v-if="puedeAprobar" class="pt-4 border-t">
                                <PrimaryButton @click="confirmAprobar" class="w-full">
                                    ✅ Aprobar Liquidación
                                </PrimaryButton>
                                <p class="mt-2 text-sm text-gray-500 text-center">
                                    Aprobar para generar pagos
                                </p>
                            </div>

                            <div v-else class="pt-4 border-t">
                                <div class="text-center">
                                    <div class="text-gray-600 text-lg mb-2">
                                        {{ estaAprobada ? '✅' : '💰' }}
                                    </div>
                                    <p class="text-sm text-gray-500">
                                        {{ estaAprobada ? 'Liquidación aprobada' : 'Liquidación pagada' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Operador y Porcentajes -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Información del Operador -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información del Operador
                    </h3>

                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <span :class="`inline-flex px-3 py-2 text-lg font-semibold rounded-full ${getOperadorColor(getTipoOperador)}`">
                                {{ getTipoLabel(getTipoOperador) }}
                            </span>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-gray-700">
                                {{ getDescripcionTipo(getTipoOperador) }}
                            </p>
                            <dl class="mt-4 space-y-2">
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Nombre:</dt>
                                    <dd class="text-sm text-gray-900">{{ liquidacion.afiliacion_ss?.operador_ss?.nombre }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">NIT:</dt>
                                    <dd class="text-sm text-gray-900">{{ liquidacion.afiliacion_ss?.operador_ss?.nit }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Código:</dt>
                                    <dd class="text-sm text-gray-900">{{ liquidacion.afiliacion_ss?.operador_ss?.codigo }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Contacto:</dt>
                                    <dd class="text-sm text-gray-900">
                                        {{ liquidacion.afiliacion_ss?.operador_ss?.telefono || 'No especificado' }} / {{ liquidacion.afiliacion_ss?.operador_ss?.email || 'No especificado' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Porcentajes de Aportes -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Porcentajes de Aportes
                    </h3>

                    <div class="space-y-4">
                        <!-- Gráfico de porcentajes -->
                        <div class="relative pt-1">
                            <div class="flex mb-2 items-center justify-between">
                                <div>
                                    <span class="text-xs font-semibold inline-block py-1 px-2 uppercase rounded-full text-purple-600 bg-purple-200">
                                        Empleado: {{ getPorcentajeEmpleado }}%
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs font-semibold inline-block py-1 px-2 uppercase rounded-full text-blue-600 bg-blue-200">
                                        Empleador: {{ getPorcentajeEmpleador }}%
                                    </span>
                                </div>
                            </div>
                            <div class="overflow-hidden h-4 mb-4 text-xs flex rounded-full bg-gray-200">
                                <div style="width:{{ getPorcentajeEmpleado }}%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-purple-500">
                                    {{ getPorcentajeEmpleado }}%
                                </div>
                                <div style="width:{{ getPorcentajeEmpleador }}%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500">
                                    {{ getPorcentajeEmpleador }}%
                                </div>
                            </div>
                        </div>

                        <!-- Detalle de cálculo -->
                        <div class="bg-gray-50 p-4 rounded-md">
                            <h4 class="text-sm font-medium text-gray-900 mb-3">Cálculo Detallado</h4>
                            <div class="space-y-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Salario Base:</span>
                                    <span class="font-medium">${{ getSalarioBase.toLocaleString('es-CO') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Empleado ({{ getPorcentajeEmpleado }}%):</span>
                                    <span class="font-medium">${{ getTotalEmpleado.toLocaleString('es-CO') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Empleador ({{ getPorcentajeEmpleador }}%):</span>
                                    <span class="font-medium">${{ getTotalEmpleador.toLocaleString('es-CO') }}</span>
                                </div>
                                <div class="flex justify-between pt-2 border-t">
                                    <span class="text-gray-900 font-medium">Total ({{ getPorcentajeTotal }}%):</span>
                                    <span class="font-bold text-gray-900">${{ getTotalAportes.toLocaleString('es-CO') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Información del período -->
                        <div class="bg-blue-50 p-4 rounded-md">
                            <h4 class="text-sm font-medium text-blue-900 mb-2">Información del Período</h4>
                            <div class="text-sm text-blue-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li><strong>Período:</strong> {{ getPeriodoInfo(liquidacion) }}</li>
                                    <li><strong>Duración:</strong> {{ getDuracion }}</li>
                                    <li><strong>Días Trabajados:</strong> {{ liquidacion.dias_trabajados || 'N/A' }}</li>
                                    <li><strong>Proporcionalidad:</strong> Aportes calculados proporcionalmente a los días trabajados</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Aprobar Liquidación -->
        <div v-if="showAprobarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Aprobar Liquidación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea aprobar la liquidación "{{ getEmpleadoInfo }}"?
                        <br><br>
                        <strong>Operador:</strong> {{ getOperadorInfo }}<br>
                        <strong>Período:</strong> {{ getPeriodoInfo(liquidacion) }}<br>
                        <strong>Duración:</strong> {{ getDuracion }}<br>
                        <strong>Total Aportes:</strong> ${{ getTotalAportes.toLocaleString('es-CO') }}<br>
                        <strong>Salario Base:</strong> ${{ getSalarioBase.toLocaleString('es-CO') }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showAprobarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="aprobarLiquidacion">
                            Aprobar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
