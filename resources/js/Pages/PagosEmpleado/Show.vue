<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    pago: any
}

const props = defineProps<Props>()

// Estado
const showProcesarModal = ref(false)
const showConfirmarModal = ref(false)
const showRechazarModal = ref(false)

// Métodos
const procesarPago = () => {
    router.put(`/pagos-empleado/api/${props.pago.id}/procesar`, {}, {
        onSuccess: () => {
            showProcesarModal.value = false
            router.reload()
        }
    })
}

const confirmarPago = () => {
    router.put(`/pagos-empleado/api/${props.pago.id}/confirmar`, {}, {
        onSuccess: () => {
            showConfirmarModal.value = false
            router.reload()
        }
    })
}

const rechazarPago = () => {
    router.put(`/pagos-empleado/api/${props.pago.id}/rechazar`, {}, {
        onSuccess: () => {
            showRechazarModal.value = false
            router.reload()
        }
    })
}

const confirmarProcesar = () => {
    showProcesarModal.value = true
}

const confirmarConfirmar = () => {
    showConfirmarModal.value = true
}

const confirmarRechazar = () => {
    showRechazarModal.value = true
}

// Computed
const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'PENDIENTE': 'Pendiente',
        'PROCESADO': 'Procesado',
        'PAGADO': 'Pagado',
        'RECHAZADO': 'Rechazado',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string) => {
    const colores: { [key: string]: string } = {
        'PENDIENTE': 'text-gray-600 bg-gray-50',
        'PROCESADO': 'text-yellow-600 bg-yellow-50',
        'PAGADO': 'text-green-600 bg-green-50',
        'RECHAZADO': 'text-red-600 bg-red-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpleadoInfo = (pago: any) => {
    return `${pago.liquidacion_empleado?.contrato?.empleado?.primer_nombre || ''} ${pago.liquidacion_empleado?.contrato?.empleado?.primer_apellido || ''} (${pago.liquidacion_empleado?.contrato?.empleado?.num_doc || ''})`
}

const getLiquidacionInfo = (pago: any) => {
    return `Liquidación #${pago.liquidacion_empleado?.liquidacion_id} - ${pago.liquidacion_empleado?.liquidacion?.empresa?.razon_social || 'N/A'}`
}

const getOrdenPagoInfo = (pago: any) => {
    return `Orden #${pago.orden_pago_id} - ${pago.orden_pago?.liquidacion?.empresa?.razon_social || 'N/A'}`
}

const getFechaPago = (pago: any) => {
    return pago.orden_pago?.fecha_pago ? new Date(pago.orden_pago.fecha_pago).toLocaleDateString('es-CO') : 'N/A'
}

const getFechaCreacion = computed(() => {
    return new Date(props.pago.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.pago.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getFechaActualizacion = computed(() => {
    return props.pago.updated_at ? new Date(props.pago.updated_at).toLocaleString('es-CO') : 'N/A'
})

const getDiasDesdeActualizacion = computed(() => {
    if (!props.pago.updated_at) return null
    const actualizacion = new Date(props.pago.updated_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - actualizacion.getTime()) / (1000 * 60 * 60 * 24))
})

const tieneReferencia = computed(() => {
    return props.pago.ref_transaccion && props.pago.ref_transaccion.length > 0
})

const estaPagado = computed(() => {
    return props.pago.estado === 'PAGADO'
})

const estaRechazado = computed(() => {
    return props.pago.estado === 'RECHAZADO'
})

const puedeProcesar = computed(() => {
    return props.pago.estado === 'PENDIENTE'
})

const puedeConfirmar = computed(() => {
    return props.pago.estado === 'PROCESADO'
})

const puedeRechazar = computed(() => {
    return props.pago.estado === 'PROCESADO'
})

const getValorPendiente = computed(() => {
    if (!props.pago.liquidacion_empleado) return 0
    const valorNeto = props.pago.liquidacion_empleado.valor_neto
    const pagado = props.pago.liquidacion_empleado.pagos_empleado
        ?.filter((p: any) => p.estado === 'PAGADO')
        ?.reduce((sum: number, p: any) => sum + p.valor, 0) || 0
    return valorNeto - pagado
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/pagos-empleado"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Pagos de Empleado
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles del Pago de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa del pago individual
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/pagos-empleado/${pago.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="estaPagado" class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">✅</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Pago Completado
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Este pago ha sido completamente confirmado y procesado.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="estaRechazado" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">❌</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Pago Rechazado
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Este pago ha sido rechazado y no será procesado.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="puedeConfirmar" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Pago Procesado
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Este pago está procesado y listo para ser confirmado.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="mt-6 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Pago Pendiente
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p>
                            Este pago está pendiente de procesamiento.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información General -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Información del Pago -->
            <div class="lg:col-span-2">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información del Pago
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    ID del Pago
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    #{{ pago.id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(pago.estado)}`">
                                        {{ getEstadoLabel(pago.estado) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor del Pago
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900 font-semibold">
                                    {{ formatCurrency(pago.valor) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor Pendiente
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ formatCurrency(getValorPendiente) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Referencia
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    <div v-if="tieneReferencia">
                                        {{ pago.ref_transaccion }}
                                    </div>
                                    <div v-else class="text-gray-500">
                                        No asignada
                                    </div>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Fecha de Pago
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getFechaPago(pago) }}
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

            <!-- Acciones -->
            <div>
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Acciones
                        </h3>

                        <div class="space-y-3">
                            <div v-if="puedeProcesar">
                                <PrimaryButton @click="confirmarProcesar" class="w-full">
                                    ⚙️ Procesar Pago
                                </PrimaryButton>
                                <p class="mt-2 text-sm text-gray-500">
                                    Marcar el pago como procesado para confirmación
                                </p>
                            </div>

                            <div v-else-if="puedeConfirmar">
                                <div class="space-y-3">
                                    <PrimaryButton @click="confirmarConfirmar" class="w-full">
                                        ✅ Confirmar Pago
                                    </PrimaryButton>
                                    <p class="mt-2 text-sm text-gray-500">
                                        Confirmar que el pago ha sido realizado exitosamente
                                    </p>

                                    <SecondaryButton @click="confirmarRechazar" class="w-full">
                                        ❌ Rechazar Pago
                                    </SecondaryButton>
                                    <p class="mt-2 text-sm text-gray-500">
                                        Rechazar el pago si hay problemas con la transacción
                                    </p>
                                </div>
                            </div>

                            <div v-else-if="estaPagado" class="text-center">
                                <div class="text-green-600 text-lg mb-2">✅</div>
                                <p class="text-sm text-gray-500">
                                    Pago completado exitosamente
                                </p>
                            </div>

                            <div v-else-if="estaRechazado" class="text-center">
                                <div class="text-red-600 text-lg mb-2">❌</div>
                                <p class="text-sm text-gray-500">
                                    Pago rechazado
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Empleado y Liquidación -->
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
                                {{ getEmpleadoInfo(pago) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Contrato</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                #{{ pago.liquidacion_empleado?.contrato_id }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Cargo</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ pago.liquidacion_empleado?.contrato?.cargo?.nombre || 'N/A' }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ pago.liquidacion_empleado?.liquidacion?.empresa?.razon_social || 'N/A' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Información de la Liquidación -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información de la Liquidación
                    </h3>

                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Liquidación</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ getLiquidacionInfo(pago) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Valor Neto</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ formatCurrency(pago.liquidacion_empleado?.valor_neto || 0) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Valor Pagado</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ formatCurrency(
                                    (pago.liquidacion_empleado?.valor_neto || 0) - getValorPendiente
                                ) }}
                            </dd>
                        </div>

                        <div>
                            <dt class="text-sm font-medium text-gray-500">Orden de Pago</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ getOrdenPagoInfo(pago) }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <!-- Información Bancaria -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Información Bancaria
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <dl class="space-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Banco</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.banco?.nombre || 'N/A' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">Tipo de Cuenta</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.tipo_cuenta || 'N/A' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">Número de Cuenta</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.numero_cuenta || 'N/A' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">Es Principal</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.es_principal ? 'Sí' : 'No' }}
                                </dd>
                            </div>
                        </dl>

                        <dl class="space-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Tipo de Identificación</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.tipo_identificacion || 'N/A' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">Número Identificación</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.numero_identificacion || 'N/A' }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">Fecha de Registro</dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ pago.banco_empleado?.created_at ? new Date(pago.banco_empleado.created_at).toLocaleDateString('es-CO') : 'N/A' }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Procesar Pago -->
        <div v-if="showProcesarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Procesar Pago</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea procesar el pago del empleado 
                        "{{ getEmpleadoInfo(pago) }}" por {{ formatCurrency(pago.valor) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showProcesarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="procesarPago">
                            Procesar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmar Pago -->
        <div v-if="showConfirmarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Confirmar Pago</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea confirmar el pago del empleado 
                        "{{ getEmpleadoInfo(pago) }}" por {{ formatCurrency(pago.valor) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showConfirmarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarPago">
                            Confirmar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Rechazar Pago -->
        <div v-if="showRechazarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Rechazar Pago</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea rechazar el pago del empleado 
                        "{{ getEmpleadoInfo(pago) }}" por {{ formatCurrency(pago.valor) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showRechazarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="rechazarPago" class="bg-red-600 hover:bg-red-700">
                            Rechazar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
