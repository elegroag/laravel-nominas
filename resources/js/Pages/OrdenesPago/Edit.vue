<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    orden: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    fecha_pago: props.orden.fecha_pago,
    estado: props.orden.estado,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.put(`/ordenes-pago/${props.orden.id}`, {
        onSuccess: () => {
            router.visit(`/ordenes-pago/${props.orden.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/ordenes-pago/${props.orden.id}`)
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

const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'GENERADA': 'Generada',
        'PROCESADA': 'Procesada',
        'PAGADA': 'Pagada',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string) => {
    const colores: { [key: string]: string } = {
        'GENERADA': 'text-blue-600 bg-blue-50',
        'PROCESADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

// Computed
const isFormValid = computed(() => {
    return form.fecha_pago && form.estado
})

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpresaInfo = (orden: any) => {
    return orden.liquidacion?.empresa?.razon_social || 'N/A'
}

const getPeriodoInfo = (orden: any) => {
    if (!orden.liquidacion?.periodo) return 'N/A'
    const periodo = orden.liquidacion.periodo
    return `${new Date(periodo.fecha_inicio).toLocaleDateString('es-CO')} al ${new Date(periodo.fecha_fin).toLocaleDateString('es-CO')}`
}

const getEmpleadoCount = computed(() => {
    return props.orden.pagos_empleado?.length || 0
})

const getTotalNeto = computed(() => {
    return props.orden.total || 0
})

const tieneArchivoACH = computed(() => {
    return props.orden.archivo_ach && props.orden.archivo_ach.length > 0
})

const estaPaga = computed(() => {
    return props.orden.estado === 'PAGADA'
})

const getFechaCreacion = computed(() => {
    return new Date(props.orden.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.orden.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getPagosProcesados = computed(() => {
    return props.orden.pagos_empleado?.filter((p: any) => p.estado === 'PROCESADO' || p.estado === 'PAGADA').length || 0
})

const getProgresoPagos = computed(() => {
    const total = getEmpleadoCount.value
    if (total === 0) return 0
    return Math.round((getPagosProcesados.value / total) * 100)
})

const getTotalPagado = computed(() => {
    return props.orden.pagos_empleado
        ?.filter((p: any) => p.estado === 'PAGADA')
        ?.reduce((sum: number, p: any) => sum + p.valor, 0) || 0
})

const getTotalPendiente = computed(() => {
    return props.orden.pagos_empleado
        ?.filter((p: any) => p.estado === 'PENDIENTE')
        ?.reduce((sum: number, p: any) => sum + p.valor, 0) || 0
})

const puedeCambiarEstado = computed(() => {
    // Solo permitir cambios de estado si no está pagada
    return !estaPaga.value
})

const getTransicionesEstado = computed(() => {
    const estadoActual = form.estado
    const transiciones: { [key: string]: string[] } = {
        'GENERADA': ['GENERADA', 'PROCESADA'],
        'PROCESADA': ['PROCESADA', 'PAGADA'],
        'PAGADA': ['PAGADA'], // No permite cambios si está pagada
    }
    return transiciones[estadoActual] || []
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/ordenes-pago/${orden.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Orden de Pago
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información de la orden de pago
                </p>
            </div>
        </div>

        <!-- Advertencia si está pagada -->
        <div v-if="estaPaga" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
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
                            Esta orden de pago está marcada como pagada. Algunos cambios pueden no tener efecto práctico.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información de la Orden (Solo lectura) -->
        <div class="mt-6 p-4 bg-blue-50 rounded-md">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Información de la Orden
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <ul class="list-disc list-inside space-y-1">
                            <li><strong>ID:</strong> #{{ orden.id }}</li>
                            <li><strong>Empresa:</strong> {{ getEmpresaInfo(orden) }}</li>
                            <li><strong>Liquidación:</strong> #{{ orden.liquidacion_id }}</li>
                            <li><strong>Período:</strong> {{ getPeriodoInfo(orden) }}</li>
                            <li><strong>Total Neto:</strong> {{ formatCurrency(getTotalNeto) }}</li>
                            <li><strong>Empleados:</strong> {{ getEmpleadoCount }}</li>
                            <li><strong>Fecha de Creación:</strong> {{ getFechaCreacion }}</li>
                            <li><strong>Antigüedad:</strong> {{ getDiasDesdeCreacion }} días</li>
                            <li><strong>Archivo ACH:</strong> 
                                <span v-if="tieneArchivoACH" class="text-green-600">✅ {{ orden.archivo_ach }}</span>
                                <span v-else class="text-gray-500">No generado</span>
                            </li>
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

                        <!-- Estado -->
                        <div class="mb-6">
                            <label
                                for="estado"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Estado <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="estado"
                                    v-model="form.estado"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.estado ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                >
                                    <option
                                        v-for="estado in getTransicionesEstado"
                                        :key="estado"
                                        :value="estado"
                                    >
                                        {{ getEstadoLabel(estado) }}
                                    </option>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">
                                    Solo puede cambiar a estados válidos según el flujo del proceso
                                </p>
                                <p
                                    v-if="errors.estado"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.estado }}
                                </p>
                            </div>
                        </div>

                        <!-- Estadísticas Actuales -->
                        <div class="mt-6 p-4 bg-gray-50 rounded-md">
                            <h3 class="text-sm font-medium text-gray-800 mb-3">Estadísticas Actuales</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Total Empleados:</span>
                                    <span class="text-gray-900 font-semibold">{{ getEmpleadoCount }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Pagos Procesados:</span>
                                    <span class="text-gray-900 font-semibold">{{ getPagosProcesados }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Progreso:</span>
                                    <span class="text-gray-900 font-semibold">{{ getProgresoPagos }}%</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Total Neto:</span>
                                    <span class="text-gray-900 font-semibold">{{ formatCurrency(getTotalNeto) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Total Pagado:</span>
                                    <span class="text-green-600 font-semibold">{{ formatCurrency(getTotalPagado) }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="font-medium text-gray-600">Total Pendiente:</span>
                                    <span class="text-orange-600 font-semibold">{{ formatCurrency(getTotalPendiente) }}</span>
                                </div>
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
                                            <li><strong>Fecha de pago:</strong> 
                                                {{ new Date(orden.fecha_pago).toLocaleDateString('es-CO') }} → 
                                                {{ form.fecha_pago ? new Date(form.fecha_pago).toLocaleDateString('es-CO') : 'No seleccionada' }}
                                            </li>
                                            <li><strong>Estado:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(orden.estado)}`">
                                                    {{ getEstadoLabel(orden.estado) }}
                                                </span>
                                                → 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(form.estado)}`">
                                                    {{ getEstadoLabel(form.estado) }}
                                                </span>
                                            </li>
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
                                            <li><strong>Fecha de pago:</strong> Afecta la fecha programada para las transferencias</li>
                                            <li><strong>Estado:</strong> El cambio de estado debe seguir el flujo lógico del proceso</li>
                                            <li><strong>GENERADA → PROCESADA:</strong> Requiere archivo ACH generado</li>
                                            <li><strong>PROCESADA → PAGADA:</strong> Indica que todos los pagos han sido realizados</li>
                                            <li><strong>PAGADA:</strong> No permite cambios adicionales en el estado</li>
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
                        <span v-else>Actualizar Orden de Pago</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
