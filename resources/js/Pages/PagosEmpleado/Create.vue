<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    liquidacionesEmpleado: any
    bancosEmpleado: any
    ordenesPago: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    liquidacion_empleado_id: '',
    orden_pago_id: '',
    banco_empleado_id: '',
    valor: '',
    ref_transaccion: '',
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.post('/pagos-empleado', {
        onSuccess: () => {
            router.visit('/pagos-empleado')
        }
    })
}

const cancel = () => {
    router.visit('/pagos-empleado')
}

const getMinDate = () => {
    const today = new Date()
    return today.toISOString().split('T')[0]
}

const getMaxDate = () => {
    // Permitir hasta 30 días en el futuro
    const maxDate = new Date()
    maxDate.setDate(maxDate.getDate() + 30)
    return maxDate.toISOString().split('T')[0]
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
    return selectedLiquidacionEmpleado.valor_neto
})

const valorPendiente = computed(() => {
    if (!selectedLiquidacionEmpleado.value) return null
    
    // Calcular valor ya pagado
    const pagado = selectedLiquidacionEmpleado.value.pagos_empleado
        ?.reduce((sum: number, p: any) => sum + p.valor, 0) || 0
    
    return valorMaximo.value - pagado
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
                    Nuevo Pago de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Crea un pago individual para un empleado específico
                </p>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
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
                                    ]"
                                    required
                                    @change="form.orden_pago_id = ''; form.banco_empleado_id = ''"
                                >
                                    <option value="">Seleccione una liquidación de empleado</option>
                                    <option v-for="liquidacionEmpleado in liquidacionesEmpleado" :key="liquidacionEmpleado.id" :value="liquidacionEmpleado.id">
                                        {{ getEmpleadoInfo(liquidacionEmpleado) }} - {{ getLiquidacionInfo(liquidacionEmpleado) }}
                                    </option>
                                </select>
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
                                    ]"
                                    required
                                    :disabled="!form.liquidacion_empleado_id"
                                >
                                    <option value="">Seleccione una orden de pago</option>
                                    <option v-for="ordenPago in filteredOrdenesPago" :key="ordenPago.id" :value="ordenPago.id">
                                        {{ getOrdenPagoInfo(ordenPago) }}
                                    </option>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">
                                    Seleccione la orden de pago a la que se asociará este pago
                                </p>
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
                                    ]"
                                    required
                                    :disabled="!form.liquidacion_empleado_id"
                                >
                                    <option value="">Seleccione un banco</option>
                                    <option v-for="bancoEmpleado in filteredBancosEmpleado" :key="bancoEmpleado.id" :value="bancoEmpleado.id">
                                        {{ getBancoInfo(bancoEmpleado) }}
                                    </option>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">
                                    Seleccione el banco donde se realizará la transferencia
                                </p>
                                <p
                                    v-if="errors.banco_empleado_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.banco_empleado_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Información del Banco Seleccionado -->
                        <div v-if="selectedBancoEmpleado" class="mb-6 p-4 bg-green-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-green-400 text-xl">🏦</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">
                                        Información Bancaria
                                    </h3>
                                    <div class="mt-2 text-sm text-green-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Banco:</strong> {{ selectedBancoEmpleado.banco?.nombre }}</li>
                                            <li><strong>Tipo de Cuenta:</strong> {{ selectedBancoEmpleado.tipo_cuenta }}</li>
                                            <li><strong>Número de Cuenta:</strong> {{ selectedBancoEmpleado.numero_cuenta }}</li>
                                            <li><strong>Tipo de Identificación:</strong> {{ selectedBancoEmpleado.tipo_identificacion }}</li>
                                            <li><strong>Número Identificación:</strong> {{ selectedBancoEmpleado.numero_identificacion }}</li>
                                            <li><strong>Es Principal:</strong> {{ selectedBancoEmpleado.es_principal ? 'Sí' : 'No' }}</li>
                                        </ul>
                                    </div>
                                </div>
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
                                    ]"
                                    placeholder="Ej: 1500000"
                                    required
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    <span v-if="valorPendiente !== null">
                                        Valor máximo disponible: {{ formatCurrency(valorPendiente) }}
                                    </span>
                                    <span v-else>
                                        Ingrese el valor del pago
                                    </span>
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

                        <!-- Resumen del Pago -->
                        <div v-if="isFormValid" class="mt-6 p-4 bg-gray-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-gray-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-gray-800">
                                        Resumen del Pago
                                    </h3>
                                    <div class="mt-2 text-sm text-gray-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(selectedLiquidacionEmpleado) }}</li>
                                            <li><strong>Orden de Pago:</strong> {{ getOrdenPagoInfo(selectedOrdenPago) }}</li>
                                            <li><strong>Banco:</strong> {{ getBancoInfo(selectedBancoEmpleado) }}</li>
                                            <li><strong>Valor:</strong> {{ formatCurrency(form.valor) }}</li>
                                            <li><strong>Referencia:</strong> {{ form.ref_transaccion || 'No asignada' }}</li>
                                            <li><strong>Estado Inicial:</strong> PENDIENTE</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Información de Ayuda -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información sobre Pagos de Empleado
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Creación:</strong> Los pagos se crean inicialmente en estado PENDIENTE</li>
                                            <li><strong>Procesamiento:</strong> Deben ser procesados antes de confirmar el pago</li>
                                            <li><strong>Confirmación:</strong> Una vez confirmado, el pago se considera completado</li>
                                            <li><strong>Referencia:</strong> Puede agregar una referencia para seguimiento</li>
                                            <li><strong>Validación:</strong> El valor no puede exceder el valor pendiente de la liquidación</li>
                                            <li><strong>Banco:</strong> Se utiliza la información bancaria del empleado seleccionada</li>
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
                        <span v-if="form.processing">Creando...</span>
                        <span v-else>Crear Pago</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
