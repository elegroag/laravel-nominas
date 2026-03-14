<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    deduccion: any
}

const props = defineProps<Props>()

// Estado
const showCuotasModal = ref(false)

// Métodos
const actualizarCuotas = () => {
    const nuevasCuotas = prompt('Ingrese el número de cuotas pagadas:', props.deduccion.cuotas_pagadas)
    
    if (nuevasCuotas !== null) {
        router.put(`/deducciones-empleado/api/${props.deduccion.id}/cuotas`, {
            cuotas_pagadas: parseInt(nuevasCuotas)
        }, {
            onSuccess: () => {
                router.reload()
            }
        })
    }
}

// Computed
const getEstadoLabel = (activa: boolean) => {
    return activa ? 'Activa' : 'Inactiva'
}

const getEstadoColor = (activa: boolean) => {
    return activa ? 'text-green-600 bg-green-50' : 'text-gray-600 bg-gray-50'
}

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getProgresoCuotas = (actual: number, total: number) => {
    if (!total) return 100
    return Math.round((actual / total) * 100)
}

const getProgresoColor = (progreso: number) => {
    if (progreso >= 100) return 'bg-green-500'
    if (progreso >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}

const estaCompletada = computed(() => {
    return props.deduccion.num_cuotas && props.deduccion.cuotas_pagadas >= props.deduccion.num_cuotas
})

const valorTotal = computed(() => {
    if (!props.deduccion.num_cuotas) return null
    return props.deduccion.valor_cuota * props.deduccion.num_cuotas
})

const valorPagado = computed(() => {
    return props.deduccion.valor_cuota * props.deduccion.cuotas_pagadas
})

const valorPendiente = computed(() => {
    if (!props.deduccion.num_cuotas) return null
    return props.deduccion.valor_cuota * (props.deduccion.num_cuotas - props.deduccion.cuotas_pagadas)
})

const diasTranscurridos = computed(() => {
    const inicio = new Date(props.deduccion.fecha_inicio)
    const fin = props.deduccion.fecha_fin ? new Date(props.deduccion.fecha_fin) : new Date()
    return Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
})

const mesesTranscurridos = computed(() => {
    return Math.floor(diasTranscurridos.value / 30)
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/deducciones-empleado"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Deducciones de Empleado
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles de la Deducción
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa de la deducción del empleado
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/deducciones-empleado/${deduccion.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta si está completada -->
        <div v-if="estaCompletada" class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">✅</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Deducción Completada
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Esta deducción ha sido completamente pagada. 
                            Todas las cuotas han sido cubiertas.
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
                            Información de la Deducción
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empleado
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ deduccion.contrato?.empleado?.primer_nombre }} {{ deduccion.contrato?.empleado?.primer_apellido }}
                                </dd>
                                <dd class="text-xs text-gray-500">
                                    {{ deduccion.contrato?.empleado?.num_doc }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tipo de Deducción
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ deduccion.tipo_deduccion?.nombre }}
                                </dd>
                                <dd class="text-xs text-gray-500">
                                    {{ deduccion.tipo_deduccion?.codigo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor de Cuota
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 font-semibold">
                                    {{ formatCurrency(deduccion.valor_cuota) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(deduccion.activa)}`">
                                        {{ getEstadoLabel(deduccion.activa) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Período
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ new Date(deduccion.fecha_inicio).toLocaleDateString('es-CO') }}
                                </dd>
                                <dd v-if="deduccion.fecha_fin" class="text-xs text-gray-500">
                                    al {{ new Date(deduccion.fecha_fin).toLocaleDateString('es-CO') }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tiempo Transcurrido
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ mesesTranscurridos }} meses ({{ diasTranscurridos }} días)
                                </dd>
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Descripción
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ deduccion.descripcion || 'Sin descripción' }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Estadísticas -->
            <div>
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Estadísticas de Cuotas
                        </h3>

                        <div v-if="deduccion.num_cuotas" class="space-y-4">
                            <!-- Progreso -->
                            <div>
                                <div class="flex justify-between text-sm">
                                    <dt class="font-medium text-gray-500">Progreso</dt>
                                    <dd class="text-gray-900 font-semibold">
                                        {{ getProgresoCuotas(deduccion.cuotas_pagadas, deduccion.num_cuotas) }}%
                                    </dd>
                                </div>
                                <div class="mt-2 w-full bg-gray-200 rounded-full h-3">
                                    <div 
                                        :class="`h-3 rounded-full ${getProgresoColor(getProgresoCuotas(deduccion.cuotas_pagadas, deduccion.num_cuotas))}`"
                                        :style="`width: ${getProgresoCuotas(deduccion.cuotas_pagadas, deduccion.num_cuotas)}%`"
                                    ></div>
                                </div>
                            </div>

                            <!-- Cuotas -->
                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Cuotas Pagadas
                                </dt>
                                <dd class="text-sm text-gray-900 font-semibold">
                                    {{ deduccion.cuotas_pagadas }}/{{ deduccion.num_cuotas }}
                                </dd>
                            </div>

                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor Total
                                </dt>
                                <dd class="text-sm text-gray-900 font-semibold">
                                    {{ formatCurrency(valorTotal) }}
                                </dd>
                            </div>

                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor Pagado
                                </dt>
                                <dd class="text-sm text-green-600 font-semibold">
                                    {{ formatCurrency(valorPagado) }}
                                </dd>
                            </div>

                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor Pendiente
                                </dt>
                                <dd class="text-sm text-orange-600 font-semibold">
                                    {{ formatCurrency(valorPendiente) }}
                                </dd>
                            </div>

                            <!-- Acción de Actualizar Cuotas -->
                            <div class="pt-4 border-t">
                                <PrimaryButton @click="actualizarCuotas" class="w-full">
                                    Actualizar Cuotas Pagadas
                                </PrimaryButton>
                            </div>
                        </div>

                        <div v-else class="text-center py-8">
                            <div class="text-gray-400 text-lg mb-2">♾️</div>
                            <p class="text-gray-500">
                                Deducción indefinida (sin número fijo de cuotas)
                            </p>
                            <div class="mt-4 space-y-2">
                                <div class="flex justify-between text-sm">
                                    <dt class="font-medium text-gray-500">Valor mensual</dt>
                                    <dd class="text-gray-900 font-semibold">
                                        {{ formatCurrency(deduccion.valor_cuota) }}
                                    </dd>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <dt class="font-medium text-gray-500">Meses transcurridos</dt>
                                    <dd class="text-gray-900 font-semibold">
                                        {{ mesesTranscurridos }}
                                    </dd>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <dt class="font-medium text-gray-500">Total acumulado</dt>
                                    <dd class="text-gray-900 font-semibold">
                                        {{ formatCurrency(deduccion.valor_cuota * mesesTranscurridos) }}
                                    </dd>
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
                                ID de Contrato
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ deduccion.contrato?.id }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Cargo
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ deduccion.contrato?.cargo?.nombre || 'No asignado' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Salario Base
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ formatCurrency(deduccion.contrato?.salario_base || 0) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Fecha de Ingreso
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ deduccion.contrato?.fecha_ingreso ? new Date(deduccion.contrato.fecha_ingreso).toLocaleDateString('es-CO') : 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Estado del Contrato
                            </dt>
                            <dd class="mt-1">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                    deduccion.contrato?.estado === 'ACTIVO' 
                                        ? 'text-green-600 bg-green-50' 
                                        : 'text-gray-600 bg-gray-50'
                                }`">
                                    {{ deduccion.contrato?.estado || 'N/A' }}
                                </span>
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">
                                Empresa
                            </dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ deduccion.contrato?.empresa?.razon_social || 'N/A' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Información Adicional -->
        <div class="mt-8 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Información sobre esta deducción
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p v-if="deduccion.tipo_deduccion?.es_ley">
                            Esta es una deducción obligatoria por ley. Se aplica automáticamente según la normativa vigente.
                        </p>
                        <p v-else>
                            Esta es una deducción voluntaria solicitada por el empleado.
                        </p>
                        <p class="mt-2" v-if="deduccion.tipo_deduccion?.tope_pct">
                            El tope máximo permitido para este tipo de deducción es del {{ deduccion.tipo_deduccion.tope_pct }}% del salario base.
                        </p>
                        <p class="mt-2">
                            Esta deducción {{ deduccion.activa ? 'está activa' : 'está inactiva' }} y {{ estaCompletada ? 'ha sido completada' : 'continúa vigente' }}.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
