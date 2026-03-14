<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    orden: any
}

const props = defineProps<Props>()

// Estado
const showGenerarACHModal = ref(false)
const showDescargarACHModal = ref(false)

// Métodos
const generarACH = () => {
    router.post(`/ordenes-pago/api/${props.orden.id}/generar-ach`, {}, {
        onSuccess: () => {
            showGenerarACHModal.value = false
            router.reload()
        },
        onError: () => {
            showGenerarACHModal.value = false
        }
    })
}

const descargarACH = () => {
    router.get(`/ordenes-pago/api/${props.orden.id}/descargar-ach`, {
        onSuccess: (response: any) => {
            // Crear y descargar el archivo
            const contenido = response.data.contenido
            const nombreArchivo = response.data.nombre_archivo
            
            const blob = new Blob([contenido], { type: 'text/plain' })
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = nombreArchivo
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
            window.URL.revokeObjectURL(url)
            
            showDescargarACHModal.value = false
        },
        onError: () => {
            showDescargarACHModal.value = false
        }
    })
}

const confirmarGenerarACH = () => {
    showGenerarACHModal.value = true
}

const confirmarDescargarACH = () => {
    showDescargarACHModal.value = true
}

// Computed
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

const tieneArchivoACH = computed(() => {
    return props.orden.archivo_ach && props.orden.archivo_ach.length > 0
})

const puedeGenerarACH = computed(() => {
    return props.orden.estado === 'GENERADA'
})

const puedeDescargarACH = computed(() => {
    return tieneArchivoACH.value
})

const getEmpleadoCount = computed(() => {
    return props.orden.pagos_empleado?.length || 0
})

const getPagosProcesados = computed(() => {
    return props.orden.pagos_empleado?.filter((p: any) => p.estado === 'PROCESADO' || p.estado === 'PAGADA').length || 0
})

const getPagosPendientes = computed(() => {
    return props.orden.pagos_empleado?.filter((p: any) => p.estado === 'PENDIENTE').length || 0
})

const getPagosPagados = computed(() => {
    return props.orden.pagos_empleado?.filter((p: any) => p.estado === 'PAGADA').length || 0
})

const getPagosRechazados = computed(() => {
    return props.orden.pagos_empleado?.filter((p: any) => p.estado === 'RECHAZADO').length || 0
})

const getProgresoPagos = computed(() => {
    const total = getEmpleadoCount.value
    if (total === 0) return 0
    return Math.round((getPagosProcesados.value / total) * 100)
})

const getProgresoColor = (progreso: number) => {
    if (progreso >= 100) return 'bg-green-500'
    if (progreso >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}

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

const getFechaCreacion = computed(() => {
    return new Date(props.orden.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.orden.created_at)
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
                    href="/ordenes-pago"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Órdenes de Pago
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles de la Orden de Pago
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa de la orden de pago masiva
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/ordenes-pago/${orden.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Alerta según estado -->
        <div v-if="orden.estado === 'PAGADA'" class="mt-6 bg-green-50 border-l-4 border-green-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-green-400 text-xl">✅</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800">
                        Orden de Pago Completada
                    </h3>
                    <div class="mt-2 text-sm text-green-700">
                        <p>
                            Esta orden de pago ha sido completamente procesada y todos los pagos han sido realizados.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-else-if="orden.estado === 'PROCESADA'" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Orden de Pago Procesada
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Esta orden de pago ha sido procesada con archivo ACH generado.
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
                        Orden de Pago Generada
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p>
                            Esta orden de pago está lista para ser procesada. Genere el archivo ACH para continuar.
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
                            Información de la Orden
                        </h3>

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    ID de la Orden
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    #{{ orden.id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empresa
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpresaInfo(orden) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Liquidación
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    #{{ orden.liquidacion_id }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Período
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getPeriodoInfo(orden) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Fecha de Pago
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ new Date(orden.fecha_pago).toLocaleDateString('es-CO') }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(orden.estado)}`">
                                        {{ getEstadoLabel(orden.estado) }}
                                    </span>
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

                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Archivo ACH
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    <div v-if="tieneArchivoACH" class="flex items-center">
                                        <span class="text-green-600">✅ {{ orden.archivo_ach }}</span>
                                    </div>
                                    <div v-else class="text-gray-500">
                                        No generado
                                    </div>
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
                                    {{ formatCurrency(orden.total) }}
                                </dd>
                            </div>

                            <!-- Totales por Estado -->
                            <div class="space-y-2 pt-4 border-t">
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Total Pagado:</dt>
                                    <dd class="text-sm font-medium text-green-600">
                                        {{ formatCurrency(getTotalPagado) }}
                                    </dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-sm font-medium text-gray-600">Total Pendiente:</dt>
                                    <dd class="text-sm font-medium text-orange-600">
                                        {{ formatCurrency(getTotalPendiente) }}
                                    </dd>
                                </div>
                            </div>

                            <!-- Acciones según estado -->
                            <div v-if="puedeGenerarACH" class="pt-4 border-t">
                                <PrimaryButton @click="confirmarGenerarACH" class="w-full">
                                    📄 Generar Archivo ACH
                                </PrimaryButton>
                            </div>

                            <div v-else-if="puedeDescargarACH" class="pt-4 border-t">
                                <PrimaryButton @click="confirmarDescargarACH" class="w-full">
                                    📥 Descargar Archivo ACH
                                </PrimaryButton>
                            </div>

                            <div v-else-if="orden.estado === 'PAGADA'" class="pt-4 border-t">
                                <div class="text-center">
                                    <span class="text-green-600 text-lg">✅ Completada</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas de Pagos -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Estadísticas de Pagos
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <!-- Total de Empleados -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-900">
                                {{ getEmpleadoCount }}
                            </div>
                            <div class="text-sm text-gray-500">Total Empleados</div>
                        </div>

                        <!-- Pagos Procesados -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-green-600">
                                {{ getPagosProcesados }}
                            </div>
                            <div class="text-sm text-gray-500">Pagos Procesados</div>
                        </div>

                        <!-- Pagos Pendientes -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-orange-600">
                                {{ getPagosPendientes }}
                            </div>
                            <div class="text-sm text-gray-500">Pagos Pendientes</div>
                        </div>

                        <!-- Pagos Pagados -->
                        <div class="text-center">
                            <div class="text-2xl font-bold text-blue-600">
                                {{ getPagosPagados }}
                            </div>
                            <div class="text-sm text-gray-500">Pagos Pagados</div>
                        </div>
                    </div>

                    <!-- Barra de Progreso -->
                    <div class="mt-6">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="font-medium text-gray-700">Progreso de Pagos</span>
                            <span class="font-medium text-gray-700">{{ getProgresoPagos }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div 
                                :class="`h-3 rounded-full ${getProgresoColor(getProgresoPagos)}`"
                                :style="`width: ${getProgresoPagos}%`"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lista de Pagos Individuales -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Pagos Individuales
                    </h3>

                    <div v-if="orden.pagos_empleado && orden.pagos_empleado.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Empleado
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Banco
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Cuenta
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Valor
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Estado
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Referencia
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="pago in orden.pagos_empleado" :key="pago.id">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ pago.liquidacion_empleado?.contrato?.empleado?.primer_nombre }} 
                                            {{ pago.liquidacion_empleado?.contrato?.empleado?.primer_apellido }}
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            {{ pago.liquidacion_empleado?.contrato?.empleado?.num_doc }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ pago.banco_empleado?.banco?.nombre || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ pago.banco_empleado?.numero_cuenta || 'N/A' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                        {{ formatCurrency(pago.valor) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                            pago.estado === 'PAGADO' ? 'text-green-600 bg-green-50' :
                                            pago.estado === 'PROCESADO' ? 'text-yellow-600 bg-yellow-50' :
                                            pago.estado === 'RECHAZADO' ? 'text-red-600 bg-red-50' :
                                            'text-gray-600 bg-gray-50'
                                        }`">
                                            {{ pago.estado }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ pago.ref_transaccion || 'N/A' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="text-center py-8">
                        <div class="text-gray-400 text-lg mb-2">📋</div>
                        <p class="text-gray-500">
                            No hay pagos individuales registrados
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Generación de ACH -->
        <div v-if="showGenerarACHModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Generar Archivo ACH</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea generar el archivo ACH para la orden de pago #{{ orden.id }}?
                        <br><br>
                        <strong>Empresa:</strong> {{ getEmpresaInfo(orden) }}<br>
                        <strong>Total:</strong> {{ formatCurrency(orden.total) }}<br>
                        <strong>Empleados:</strong> {{ getEmpleadoCount }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showGenerarACHModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="generarACH">
                            Generar ACH
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Descarga de ACH -->
        <div v-if="showDescargarACHModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Descargar Archivo ACH</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        Se descargará el archivo ACH existente para la orden de pago #{{ orden.id }}:
                        <br><br>
                        <strong>Archivo:</strong> {{ orden.archivo_ach }}<br>
                        <strong>Empresa:</strong> {{ getEmpresaInfo(orden) }}<br>
                        <strong>Total:</strong> {{ formatCurrency(orden.total) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showDescargarACHModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="descargarACH">
                            📥 Descargar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
