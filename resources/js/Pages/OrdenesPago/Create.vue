<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    liquidacion: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    liquidacion_id: props.liquidacion?.id || '',
    fecha_pago: '',
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.post('/ordenes-pago', {
        onSuccess: () => {
            router.visit('/ordenes-pago')
        }
    })
}

const cancel = () => {
    router.visit('/ordenes-pago')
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
    return form.liquidacion_id && form.fecha_pago
})

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpresaInfo = (liquidacion: any) => {
    return liquidacion?.empresa?.razon_social || 'N/A'
}

const getPeriodoInfo = (liquidacion: any) => {
    if (!liquidacion?.periodo) return 'N/A'
    const periodo = liquidacion.periodo
    return `${new Date(periodo.fecha_inicio).toLocaleDateString('es-CO')} al ${new Date(periodo.fecha_fin).toLocaleDateString('es-CO')}`
}

const getEmpleadoCount = (liquidacion: any) => {
    return liquidacion?.liquidaciones_empleado?.length || 0
}

const getTotalNeto = (liquidacion: any) => {
    return liquidacion?.total_neto || 0
}

const puedeGenerarOrden = computed(() => {
    return props.liquidacion?.estado === 'APROBADO'
})

const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'PRE': 'Preliquidación',
        'REVISION': 'En Revisión',
        'APROBADO': 'Aprobado',
        'CERRADO': 'Cerrado',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string) => {
    const colores: { [key: string]: string } = {
        'PRE': 'text-gray-600 bg-gray-50',
        'REVISION': 'text-yellow-600 bg-yellow-50',
        'APROBADO': 'text-green-600 bg-green-50',
        'CERRADO': 'text-blue-600 bg-blue-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/ordenes-pago"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Órdenes de Pago
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Nueva Orden de Pago
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Crea una orden de pago masiva para una liquidación aprobada
                </p>
            </div>
        </div>

        <!-- Advertencia si la liquidación no está aprobada -->
        <div v-if="!puedeGenerarOrden" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Liquidación No Aprobada
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Solo se pueden generar órdenes de pago para liquidaciones en estado APROBADO. 
                            La liquidación seleccionada está en estado "{{ getEstadoLabel(liquidacion?.estado) }}".
                        </p>
                        <p class="mt-2">
                            Por favor, apruebe primero la liquidación antes de crear una orden de pago.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información de la Liquidación (si está preseleccionada) -->
        <div v-if="liquidacion" class="mt-6 p-4 bg-blue-50 rounded-md">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Liquidación Seleccionada
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li><strong>ID:</strong> #{{ liquidacion.id }}</li>
                            <li><strong>Empresa:</strong> {{ getEmpresaInfo(liquidacion) }}</li>
                            <li><strong>Período:</strong> {{ getPeriodoInfo(liquidacion) }}</li>
                            <li><strong>Estado:</strong> 
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(liquidacion.estado)}`">
                                    {{ getEstadoLabel(liquidacion.estado) }}
                                </span>
                            </li>
                            <li><strong>Total Neto:</strong> {{ formatCurrency(getTotalNeto(liquidacion)) }}</li>
                            <li><strong>Empleados:</strong> {{ getEmpleadoCount(liquidacion) }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Liquidación ID -->
                        <div class="mb-6" v-if="!liquidacion">
                            <label
                                for="liquidacion_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                ID de la Liquidación <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="liquidacion_id"
                                    v-model="form.liquidacion_id"
                                    type="text"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.liquidacion_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: 123"
                                    required
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Ingrese el ID de la liquidación aprobada
                                </p>
                                <p
                                    v-if="errors.liquidacion_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.liquidacion_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Fecha de Pago -->
                        <div class="mb-6">
                            <label
                                for="fecha_pago"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Fecha de Pago <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="fecha_pago"
                                    v-model="form.fecha_pago"
                                    type="date"
                                    :min="getMinDate()"
                                    :max="getMaxDate()"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.fecha_pago ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Fecha en la que se realizará el pago a los empleados
                                </p>
                                <p
                                    v-if="errors.fecha_pago"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.fecha_pago }}
                                </p>
                            </div>
                        </div>

                        <!-- Información de Proceso -->
                        <div v-if="liquidacion && puedeGenerarOrden" class="mt-6 p-4 bg-green-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-green-400 text-xl">✅</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">
                                        Proceso de Generación
                                    </h3>
                                    <div class="mt-2 text-sm text-green-700">
                                        <p>
                                            Al crear esta orden de pago, el sistema automáticamente:
                                        </p>
                                        <ul class="list-disc list-inside space-y-1 mt-2">
                                            <li>Generará {{ getEmpleadoCount(liquidacion) }} pagos individuales</li>
                                            <li>Asignará cada pago al banco principal del empleado</li>
                                            <li>Calculará el total de la orden: {{ formatCurrency(getTotalNeto(liquidacion)) }}</li>
                                            <li>Creará la orden en estado "GENERADA" lista para procesar</li>
                                            <li>Podrá generar el archivo ACH posteriormente</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen -->
                        <div v-if="liquidacion && puedeGenerarOrden" class="mt-6 p-4 bg-gray-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-gray-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-gray-800">
                                        Resumen de la Orden de Pago
                                    </h3>
                                    <div class="mt-2 text-sm text-gray-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Liquidación:</strong> #{{ liquidacion.id }}</li>
                                            <li><strong>Empresa:</strong> {{ getEmpresaInfo(liquidacion) }}</li>
                                            <li><strong>Período:</strong> {{ getPeriodoInfo(liquidacion) }}</li>
                                            <li><strong>Fecha de pago:</strong> {{ form.fecha_pago ? new Date(form.fecha_pago).toLocaleDateString('es-CO') : 'No seleccionada' }}</li>
                                            <li><strong>Total a pagar:</strong> {{ formatCurrency(getTotalNeto(liquidacion)) }}</li>
                                            <li><strong>Empleados incluidos:</strong> {{ getEmpleadoCount(liquidacion) }}</li>
                                            <li><strong>Estado inicial:</strong> GENERADA</li>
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
                                        Información sobre Órdenes de Pago
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Generación:</strong> Solo se pueden crear desde liquidaciones aprobadas</li>
                                            <li><strong>Proceso:</strong> GENERADA → PROCESADA → PAGADA</li>
                                            <li><strong>Archivo ACH:</strong> Se genera después de crear la orden</li>
                                            <li><strong>Pagos individuales:</strong> Se crean automáticamente por cada empleado</li>
                                            <li><strong>Bancos:</strong> Se usa el banco principal de cada empleado</li>
                                            <li><strong>Modificación:</strong> Solo se puede editar la fecha y estado</li>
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
                        :disabled="!isFormValid || form.processing || !puedeGenerarOrden"
                        :class="{ 'opacity-50 cursor-not-allowed': !isFormValid || form.processing || !puedeGenerarOrden }"
                    >
                        <span v-if="form.processing">Creando...</span>
                        <span v-else>Crear Orden de Pago</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
