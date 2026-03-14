<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    pago: any
    liquidacionesEmpleado: any
    bancosEmpleado: any
    ordenesPago: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    liquidacion_empleado_id: props.pago.liquidacion_empleado_id,
    orden_pago_id: props.pago.orden_pago_id,
    banco_empleado_id: props.pago.banco_empleado_id,
    valor: props.pago.valor,
    ref_transaccion: props.pago.ref_transaccion || '',
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.put(`/pagos-empleado/${props.pago.id}`, {
        onSuccess: () => {
            router.visit(`/pagos-empleado/${props.pago.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/pagos-empleado/${props.pago.id}`)
}

// Computed
const isFormValid = computed(() => {
    return form.liquidacion_empleado_id && form.orden_pago_id && 
           form.banco_empleado_id && form.valor
})

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpleadoInfo = (liquidacionEmpleado: any) => {
    return `${liquidacionEmpleado?.contrato?.empleado?.primer_nombre || ''} ${liquidacionEmpleado?.contrato?.empleado?.primer_apellido || ''} (${liquidacionEmpleado?.contrato?.empleado?.num_doc || ''})`
}

const getLiquidacionInfo = (liquidacionEmpleado: any) => {
    return `Liquidación #${liquidacionEmpleado?.liquidacion_id} - ${liquidacionEmpleado?.liquidacion?.empresa?.razon_social || 'N/A'}`
}

const getOrdenPagoInfo = (ordenPago: any) => {
    return `Orden #${ordenPago?.id} - ${ordenPago?.liquidacion?.empresa?.razon_social || 'N/A'}`
}

const getBancoInfo = (bancoEmpleado: any) => {
    return `${bancoEmpleado?.banco?.nombre || 'N/A'} - ${bancoEmpleado?.numero_cuenta || 'N/A'}`
}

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

const filteredBancosEmpleado = computed(() => {
    if (!form.liquidacion_empleado_id) return []
    
    const liquidacionEmpleado = props.liquidacionesEmpleado.find(
        (le: any) => le.id === parseInt(form.liquidacion_empleado_id)
    )
    
    if (!liquidacionEmpleado) return []
    
    return props.bancosEmpleado.filter(
        (be: any) => be.contrato_id === liquidacionEmpleado.contrato_id
    )
})

const filteredOrdenesPago = computed(() => {
    if (!form.liquidacion_empleado_id) return []
    
    const liquidacionEmpleado = props.liquidacionesEmpleado.find(
        (le: any) => le.id === parseInt(form.liquidacion_empleado_id)
    )
    
    if (!liquidacionEmpleado) return []
    
    return props.ordenesPago.filter(
        (op: any) => op.liquidacion_id === liquidacionEmpleado.liquidacion_id
    )
})

const selectedLiquidacionEmpleado = computed(() => {
    return props.liquidacionesEmpleado.find(
        (le: any) => le.id === parseInt(form.liquidacion_empleado_id)
    )
})

const selectedBancoEmpleado = computed(() => {
    return filteredBancosEmpleado.value.find(
        (be: any) => be.id === parseInt(form.banco_empleado_id)
    )
})

const selectedOrdenPago = computed(() => {
    return filteredOrdenesPago.value.find(
        (op: any) => op.id === parseInt(form.orden_pago_id)
    )
})

const valorMaximo = computed(() => {
    if (!selectedLiquidacionEmpleado.value) return null
    return selectedLiquidacionEmpleado.value.valor_neto
})

const valorPendiente = computed(() => {
    if (!selectedLiquidacionEmpleado.value) return null
    
    // Calcular valor ya pagado (excluyendo el pago actual)
    const pagado = selectedLiquidacionEmpleado.value.pagos_empleado
        ?.filter((p: any) => p.id !== props.pago.id && p.estado === 'PAGADO')
        ?.reduce((sum: number, p: any) => sum + p.valor, 0) || 0
    
    return valorMaximo.value - pagado
})

const estaPagado = computed(() => {
    return props.pago.estado === 'PAGADO'
})

const estaRechazado = computed(() => {
    return props.pago.estado === 'RECHAZADO'
})

const puedeEditarValores = computed(() => {
    return !estaPagado.value && !estaRechazado.value
})

const getFechaCreacion = computed(() => {
    return new Date(props.pago.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.pago.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/pagos-empleado/${pago.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Pago de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información del pago individual
                </p>
            </div>
        </div>

        <!-- Advertencia si está pagado o rechazado -->
        <div v-if="estaPagado" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Advertencia
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Este pago está marcado como pagado. Algunos cambios pueden no tener efecto práctico.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="estaRechazado" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Advertencia
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Este pago está rechazado. Algunos cambios pueden no tener efecto práctico.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Información del Pago (Solo lectura) -->
                        <div class="mb-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información del Pago
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>ID:</strong> #{{ pago.id }}</li>
                                            <li><strong>Estado:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(pago.estado)}`">
                                                    {{ getEstadoLabel(pago.estado) }}
                                                </span>
                                            </li>
                                            <li><strong>Valor Original:</strong> {{ formatCurrency(pago.valor) }}</li>
                                            <li><strong>Referencia:</strong> {{ pago.ref_transaccion || 'No asignada' }}</li>
                                            <li><strong>Fecha de Creación:</strong> {{ getFechaCreacion }}</li>
                                            <li><strong>Antigüedad:</strong> {{ getDiasDesdeCreacion }} días</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Liquidación de Empleado -->
                        <div class="mb-6">
                            <label
                                for="liquidacion_empleado_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Liquidación de Empleado <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="liquidacion_empleado_id"
                                    v-model="form.liquidacion_empleado_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.liquidacion_empleado_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                    ]"
                                    required
                                    :disabled="!puedeEditarValores"
                                    @change="form.orden_pago_id = ''; form.banco_empleado_id = ''"
                                >
                                    <option value="">Seleccione una liquidación de empleado</option>
                                    <option v-for="liquidacionEmpleado in liquidacionesEmpleado" :key="liquidacionEmpleado.id" :value="liquidacionEmpleado.id">
                                        {{ getEmpleadoInfo(liquidacionEmpleado) }} - {{ getLiquidacionInfo(liquidacionEmpleado) }}
                                    </option>
                                </select>
                                <p v-if="!puedeEditarValores" class="mt-1 text-xs text-gray-500">
                                    No se puede editar en estado PAGADO o RECHAZADO
                                </p>
                                <p
                                    v-if="errors.liquidacion_empleado_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.liquidacion_empleado_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Información de la Liquidación Seleccionada -->
                        <div v-if="selectedLiquidacionEmpleado" class="mb-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información de la Liquidación
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(selectedLiquidacionEmpleado) }}</li>
                                            <li><strong>Liquidación:</strong> {{ getLiquidacionInfo(selectedLiquidacionEmpleado) }}</li>
                                            <li><strong>Valor Neto:</strong> {{ formatCurrency(selectedLiquidacionEmpleado.valor_neto) }}</li>
                                            <li><strong>Valor Pendiente:</strong> {{ formatCurrency(valorPendiente || 0) }}</li>
                                            <li><strong>Empresa:</strong> {{ selectedLiquidacionEmpleado.liquidacion?.empresa?.razon_social || 'N/A' }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Orden de Pago -->
                        <div class="mb-6">
                            <label
                                for="orden_pago_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Orden de Pago <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="orden_pago_id"
                                    v-model="form.orden_pago_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.orden_pago_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                    ]"
                                    required
                                    :disabled="!puedeEditarValores"
                                >
                                    <option value="">Seleccione una orden de pago</option>
                                    <option v-for="ordenPago in filteredOrdenesPago" :key="ordenPago.id" :value="ordenPago.id">
                                        {{ getOrdenPagoInfo(ordenPago) }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.orden_pago_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.orden_pago_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Banco del Empleado -->
                        <div class="mb-6">
                            <label
                                for="banco_empleado_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Banco del Empleado <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="banco_empleado_id"
                                    v-model="form.banco_empleado_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.banco_empleado_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                    ]"
                                    required
                                    :disabled="!puedeEditarValores"
                                >
                                    <option value="">Seleccione un banco</option>
                                    <option v-for="bancoEmpleado in filteredBancosEmpleado" :key="bancoEmpleado.id" :value="bancoEmpleado.id">
                                        {{ getBancoInfo(bancoEmpleado) }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.banco_empleado_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.banco_empleado_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Valor del Pago -->
                        <div class="mb-6">
                            <label
                                for="valor"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Valor del Pago <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="valor"
                                    v-model.number="form.valor"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :max="valorPendiente || undefined"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.valor ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                    ]"
                                    placeholder="Ej: 1500000"
                                    required
                                    :disabled="!puedeEditarValores"
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    <span v-if="valorPendiente !== null">
                                        Valor máximo disponible: {{ formatCurrency(valorPendiente) }}
                                    </span>
                                    <span v-else>
                                        Ingrese el valor del pago
                                    </span>
                                </p>
                                <p v-if="!puedeEditarValores" class="mt-1 text-xs text-gray-500">
                                    No se puede editar en estado PAGADO o RECHAZADO
                                </p>
                                <p
                                    v-if="errors.valor"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.valor }}
                                </p>
                            </div>
                        </div>

                        <!-- Referencia de Transacción -->
                        <div class="mb-6">
                            <label
                                for="ref_transaccion"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Referencia de Transacción
                            </label>
                            <div class="mt-1">
                                <input
                                    id="ref_transaccion"
                                    v-model="form.ref_transaccion"
                                    type="text"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.ref_transaccion ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: TXN123456789"
                                    maxlength="50"
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Referencia única para identificar la transacción (opcional)
                                </p>
                                <p
                                    v-if="errors.ref_transaccion"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.ref_transaccion }}
                                </p>
                            </div>
                        </div>

                        <!-- Comparación de Cambios -->
                        <div class="mt-6 p-4 bg-yellow-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-yellow-400 text-xl">⚠</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">
                                        Cambios Propuestos
                                    </h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Liquidación:</strong> 
                                                {{ getEmpleadoInfo(selectedLiquidacionEmpleado) }} (si cambia)</li>
                                            <li><strong>Orden de Pago:</strong> 
                                                {{ getOrdenPagoInfo(selectedOrdenPago) }} (si cambia)</li>
                                            <li><strong>Banco:</strong> 
                                                {{ getBancoInfo(selectedBancoEmpleado) }} (si cambia)</li>
                                            <li><strong>Valor:</strong> 
                                                {{ formatCurrency(pago.valor) }} → {{ formatCurrency(form.valor) }}</li>
                                            <li><strong>Referencia:</strong> 
                                                {{ pago.ref_transaccion || 'No asignada' }} → {{ form.ref_transaccion || 'No asignada' }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Consideraciones -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Consideraciones al Modificar
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Liquidación:</strong> Cambiar la liquidación afecta la relación con el empleado</li>
                                            <li><strong>Orden de Pago:</strong> Cambiar la orden afecta la agrupación del pago</li>
                                            <li><strong>Banco:</strong> Cambiar el banco afecta la cuenta de destino</li>
                                            <li><strong>Valor:</strong> No puede exceder el valor pendiente de la liquidación</li>
                                            <li><strong>Referencia:</strong> Puede actualizar la referencia para seguimiento</li>
                                            <li><strong>Estado:</strong> El estado no se puede modificar desde aquí</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones -->
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="cancel">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton
                        type="submit"
                        :disabled="!isFormValid || form.processing"
                        :class="{ 'opacity-50 cursor-not-allowed': !isFormValid || form.processing }"
                    >
                        <span v-if="form.processing">Actualizando...</span>
                        <span v-else>Actualizar Pago</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
