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
const showPagarModal = ref(false)

// Métodos
const aprobarLiquidacion = () => {
    router.put(`/liquidaciones-definitivas/api/${props.liquidacion.id}/aprobar`, {}, {
        onSuccess: () => {
            showAprobarModal.value = false
            router.reload()
        }
    })
}

const pagarLiquidacion = () => {
    router.put(`/liquidaciones-definitivas/api/${props.liquidacion.id}/pagar`, {}, {
        onSuccess: () => {
            showPagarModal.value = false
            router.reload()
        }
    })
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
        'CALCULADA': 'text-blue-600 bg-blue-50',
        'APROBADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

const getCausaRetiroLabel = (causa: string) => {
    const causas: { [key: string]: string } = {
        'VOLUNTARIO': 'Voluntario',
        'DESPIDO_SIN_JUSTA_CAUSA': 'Despido sin justa causa',
        'DESPIDO_CON_JUSTA_CAUSA': 'Despido con justa causa',
        'TERMINACION_UNILATERAL': 'Terminación unilateral',
        'TERMINACION_MUTUO_ACUERDO': 'Terminación mutuo acuerdo',
        'JUBILACION': 'Jubilación',
        'MUERTE': 'Muerte',
        'INCAPACIDAD_PERMANENTE': 'Incapacidad permanente',
    }
    return causas[causa] || causa
}

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpleadoInfo = (liquidacion: any) => {
    return `${liquidacion.contrato?.empleado?.primer_nombre || ''} ${liquidacion.contrato?.empleado?.primer_apellido || ''} (${liquidacion.contrato?.empleado?.num_doc || ''})`
}

const getEmpresaInfo = (liquidacion: any) => {
    return liquidacion.contrato?.empresa?.razon_social || 'N/A'
}

const diasTrabajados = computed(() => {
    if (!props.liquidacion.contrato?.fecha_ingreso || !props.liquidacion.fecha_retiro) {
        return 0
    }
    const inicio = new Date(props.liquidacion.contrato.fecha_ingreso)
    const fin = new Date(props.liquidacion.fecha_retiro)
    return Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
})

const aniosTrabajados = computed(() => {
    return Math.floor(diasTrabajados.value / 365.25)
})

const mesesTrabajados = computed(() => {
    return Math.floor((diasTrabajados.value % 365.25) / 30.44)
})

const puedeAprobar = computed(() => {
    return props.liquidacion.estado === 'CALCULADA'
})

const puedePagar = computed(() => {
    return props.liquidacion.estado === 'APROBADA'
})

const estaPaga = computed(() => {
    return props.liquidacion.estado === 'PAGADA'
})

const porcentajesConceptos = computed(() => {
    const total = props.liquidacion.total_neto
    if (total === 0) return {}
    
    return {
        cesantias: Math.round((props.liquidacion.total_cesantias / total) * 100),
        intereses: Math.round((props.liquidacion.total_intereses / total) * 100),
        prima: Math.round((props.liquidacion.total_prima / total) * 100),
        vacaciones: Math.round((props.liquidacion.total_vacaciones / total) * 100),
        indemnizacion: Math.round(((props.liquidacion.total_indemnizacion || 0) / total) * 100),
    }
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/liquidaciones-definitivas"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Liquidaciones Definitivas
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles de la Liquidación Definitiva
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa de la liquidación de fin de contrato
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/liquidaciones-definitivas/${liquidacion.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="estaPaga" class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">✅</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Liquidación Pagada
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Esta liquidación ha sido completamente pagada al empleado.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="puedePagar" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Liquidación Aprobada
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Esta liquidación está aprobada y lista para ser pagada.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="puedeAprobar" class="mt-6 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Liquidación Calculada
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p>
                            Esta liquidación está calculada y requiere aprobación antes del pago.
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
                            Información de la Liquidación
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empleado
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpleadoInfo(liquidacion) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empresa
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpresaInfo(liquidacion) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Causa de Retiro
                                </dt>
                                <dd class="mt-1">
                                    <span class="text-sm text-gray-900">
                                        {{ getCausaRetiroLabel(liquidacion.causa_retiro) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Fecha de Retiro
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ new Date(liquidacion.fecha_retiro).toLocaleDateString('es-CO') }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tiempo Trabajado
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ aniosTrabajados }} años, {{ mesesTrabajados }} meses ({{ diasTrabajados }} días)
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

                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Contrato
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    ID #{{ liquidacion.contrato_id }} - 
                                    {{ liquidacion.contrato?.cargo?.nombre || 'No asignado' }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Resumen Financiero -->
            <div>
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Resumen Financiero
                        </h3>

                        <div class="space-y-4">
                            <!-- Total Neto -->
                            <div class="flex justify-between items-center pt-4 border-t">
                                <dt class="text-lg font-medium text-gray-900">Total Neto:</dt>
                                <dd class="text-2xl font-bold text-green-600">
                                    {{ formatCurrency(liquidacion.total_neto) }}
                                </dd>
                            </div>

                            <!-- Acciones según estado -->
                            <div v-if="puedeAprobar" class="pt-4 border-t">
                                <PrimaryButton @click="showAprobarModal = true" class="w-full">
                                    📋 Aprobar Liquidación
                                </PrimaryButton>
                            </div>

                            <div v-else-if="puedePagar" class="pt-4 border-t">
                                <PrimaryButton @click="showPagarModal = true" class="w-full">
                                    💰 Marcar como Pagada
                                </PrimaryButton>
                            </div>

                            <div v-else-if="estaPaga" class="pt-4 border-t">
                                <div class="text-center">
                                    <span class="text-green-600 text-lg">✅ Pagada</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Desglose de Prestaciones -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Desglose de Prestaciones Sociales
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Cesantías -->
                        <div class="border rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="text-sm font-medium text-gray-900">Cesantías</h4>
                                <span class="text-xs text-gray-500">{{ porcentajesConceptos.cesantias }}%</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatCurrency(liquidacion.total_cesantias) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                1 mes por año trabajado
                            </p>
                        </div>

                        <!-- Intereses de Cesantías -->
                        <div class="border rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="text-sm font-medium text-gray-900">Intereses de Cesantías</h4>
                                <span class="text-xs text-gray-500">{{ porcentajesConceptos.intereses }}%</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatCurrency(liquidacion.total_intereses) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                12% anual sobre cesantías
                            </p>
                        </div>

                        <!-- Prima de Servicios -->
                        <div class="border rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="text-sm font-medium text-gray-900">Prima de Servicios</h4>
                                <span class="text-xs text-gray-500">{{ porcentajesConceptos.prima }}%</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatCurrency(liquidacion.total_prima) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                1 mes por año trabajado
                            </p>
                        </div>

                        <!-- Vacaciones -->
                        <div class="border rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="text-sm font-medium text-gray-900">Vacaciones</h4>
                                <span class="text-xs text-gray-500">{{ porcentajesConceptos.vacaciones }}%</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatCurrency(liquidacion.total_vacaciones) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                15 días hábiles por año
                            </p>
                        </div>

                        <!-- Indemnización -->
                        <div class="border rounded-lg p-4">
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="text-sm font-medium text-gray-900">Indemnización</h4>
                                <span class="text-xs text-gray-500">{{ porcentajesConceptos.indemnizacion }}%</span>
                            </div>
                            <p class="text-2xl font-bold text-gray-900">
                                {{ formatCurrency(liquidacion.total_indemnizacion || 0) }}
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                Según causa de retiro
                            </p>
                        </div>

                        <!-- Gráfico de Porcentajes -->
                        <div class="border rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-900 mb-3">Distribución</h4>
                            <div class="space-y-2">
                                <div v-for="(porcentaje, concepto) in porcentajesConceptos" :key="concepto" class="flex items-center">
                                    <span class="text-xs text-gray-600 w-24 capitalize">{{ concepto }}:</span>
                                    <div class="flex-1 mx-2">
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div 
                                                class="h-2 rounded-full bg-blue-500"
                                                :style="`width: ${porcentaje}%`"
                                            ></div>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-900 w-8 text-right">{{ porcentaje }}%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Contrato -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información del Contrato
                    </h3>

                    <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Salario Base
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ formatCurrency(liquidacion.contrato?.salario_base || 0) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Fecha de Ingreso
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ liquidacion.contrato?.fecha_ingreso ? new Date(liquidacion.contrato.fecha_ingreso).toLocaleDateString('es-CO') : 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Tipo de Contrato
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ liquidacion.contrato?.tipo_contrato?.nombre || 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Estado del Contrato
                            </dt>
                            <dd class="mt-1">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                    liquidacion.contrato?.estado === 'ACTIVO' 
                                        ? 'text-green-600 bg-green-50' 
                                        : 'text-gray-600 bg-gray-50'
                                }`">
                                    {{ liquidacion.contrato?.estado || 'N/A' }}
                                </span>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Ciudad
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ liquidacion.contrato?.ciudad || 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Departamento
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ liquidacion.contrato?.departamento || 'N/A' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Modal de Aprobación -->
        <div v-if="showAprobarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Aprobar Liquidación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea aprobar esta liquidación por {{ formatCurrency(liquidacion.total_neto) }}?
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

        <!-- Modal de Pago -->
        <div v-if="showPagarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Marcar como Pagada</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea marcar esta liquidación como pagada por {{ formatCurrency(liquidacion.total_neto) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showPagarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="pagarLiquidacion">
                            Marcar como Pagada
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
