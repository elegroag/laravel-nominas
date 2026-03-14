<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    ordenes: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const ordenToDelete = ref<any>(null)
const showGenerarACHModal = ref(false)
const showDescargarACHModal = ref(false)
const ordenSeleccionada = ref<any>(null)

// Métodos
const applyFilters = () => {
    router.get('/ordenes-pago', {
        search: search.value,
        estado: estado.value,
        empresa_id: empresaId.value,
        fecha_inicio: fechaInicio.value,
        fecha_fin: fechaFin.value,
        liquidacion_id: liquidacionId.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    estado.value = ''
    empresaId.value = ''
    fechaInicio.value = ''
    fechaFin.value = ''
    liquidacionId.value = ''
    applyFilters()
}

const confirmDelete = (orden: any) => {
    ordenToDelete.value = orden
    confirmingDeletion.value = true
}

const deleteOrden = () => {
    if (!ordenToDelete.value) return

    router.delete(`/ordenes-pago/${ordenToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            ordenToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            ordenToDelete.value = null
        }
    })
}

const generarACH = (orden: any) => {
    ordenSeleccionada.value = orden
    showGenerarACHModal.value = true
}

const confirmarGenerarACH = () => {
    if (!ordenSeleccionada.value) return

    router.post(`/ordenes-pago/api/${ordenSeleccionada.value.id}/generar-ach`, {}, {
        onSuccess: () => {
            showGenerarACHModal.value = false
            ordenSeleccionada.value = null
            router.reload()
        },
        onError: () => {
            showGenerarACHModal.value = false
            ordenSeleccionada.value = null
        }
    })
}

const descargarACH = (orden: any) => {
    ordenSeleccionada.value = orden
    showDescargarACHModal.value = true
}

const confirmarDescargarACH = () => {
    if (!ordenSeleccionada.value) return

    router.get(`/ordenes-pago/api/${ordenSeleccionada.value.id}/descargar-ach`, {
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
            ordenSeleccionada.value = null
        },
        onError: () => {
            showDescargarACHModal.value = false
            ordenSeleccionada.value = null
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const estado = ref(props.filters.estado || '')
const empresaId = ref(props.filters.empresa_id || '')
const fechaInicio = ref(props.filters.fecha_inicio || '')
const fechaFin = ref(props.filters.fecha_fin || '')
const liquidacionId = ref(props.filters.liquidacion_id || '')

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

const tieneArchivoACH = (orden: any) => {
    return orden.archivo_ach && orden.archivo_ach.length > 0
}

const puedeGenerarACH = (orden: any) => {
    return orden.estado === 'GENERADA'
}

const puedeDescargarACH = (orden: any) => {
    return tieneArchivoACH(orden)
}

const getEmpleadoCount = (orden: any) => {
    return orden.pagos_empleado?.length || 0
}

const getPagosProcesados = (orden: any) => {
    return orden.pagos_empleado?.filter((p: any) => p.estado === 'PROCESADO' || p.estado === 'PAGADO').length || 0
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Órdenes de Pago
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las órdenes de pago masivas para liquidaciones aprobadas
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/ordenes-pago/create">
                    <PrimaryButton>
                        Nueva Orden de Pago
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Filtros -->
        <div class="mt-8 bg-white shadow rounded-lg p-4">
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Búsqueda
                    </label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por empresa o liquidación..."
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Estado
                    </label>
                    <select
                        v-model="estado"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option value="GENERADA">Generada</option>
                        <option value="PROCESADA">Procesada</option>
                        <option value="PAGADA">Pagada</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Empresa ID
                    </label>
                    <input
                        v-model="empresaId"
                        type="text"
                        placeholder="ID de la empresa"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Liquidación ID
                    </label>
                    <input
                        v-model="liquidacionId"
                        type="text"
                        placeholder="ID de la liquidación"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Fecha Inicio
                    </label>
                    <input
                        v-model="fechaInicio"
                        type="date"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Fecha Fin
                    </label>
                    <input
                        v-model="fechaFin"
                        type="date"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    />
                </div>
                
                <div class="lg:col-span-4 flex items-end">
                    <div class="flex gap-2">
                        <PrimaryButton @click="applyFilters">
                            Filtrar
                        </PrimaryButton>
                        <SecondaryButton @click="clearFilters">
                            Limpiar
                        </SecondaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="mt-8 bg-white shadow rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Empresa
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Período
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Fecha de Pago
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Empleados
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Archivo ACH
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Estado
                            </th>
                            <th class="relative px-6 py-3">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="orden in ordenes.data" :key="orden.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ getEmpresaInfo(orden) }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Liquidación #{{ orden.liquidacion_id }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getPeriodoInfo(orden) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ new Date(orden.fecha_pago).toLocaleDateString('es-CO') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                {{ formatCurrency(orden.total) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ getEmpleadoCount(orden) }} empleados
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ getPagosProcesados(orden) }} procesados
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div v-if="tieneArchivoACH(orden)" class="flex items-center">
                                    <span class="text-green-600 text-sm">✅ {{ orden.archivo_ach }}</span>
                                </div>
                                <div v-else class="text-sm text-gray-500">
                                    No generado
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(orden.estado)}`">
                                    {{ getEstadoLabel(orden.estado) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/ordenes-pago/${orden.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/ordenes-pago/${orden.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    v-if="puedeGenerarACH(orden)"
                                    @click="generarACH(orden)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Generar archivo ACH"
                                >
                                    ACH
                                </button>
                                <button
                                    v-if="puedeDescargarACH(orden)"
                                    @click="descargarACH(orden)"
                                    class="text-blue-600 hover:text-blue-900 mr-3"
                                    title="Descargar archivo ACH"
                                >
                                    📥
                                </button>
                                <button
                                    @click="confirmDelete(orden)"
                                    class="text-red-600 hover:text-red-900"
                                >
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div class="bg-gray-50 px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
                <div class="flex-1 flex justify-between sm:hidden">
                    <!-- Mobile pagination -->
                </div>
                <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm text-gray-700">
                            Mostrando
                            <span class="font-medium">{{ ordenes.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ ordenes.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ ordenes.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in ordenes.links" :key="link.label">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    :class="{
                                        'bg-indigo-50 border-indigo-500 text-indigo-600': link.active,
                                        'bg-white border-gray-300 text-gray-500 hover:bg-gray-50': !link.active
                                    }"
                                    class="relative inline-flex items-center px-4 py-2 border text-sm font-medium"
                                    v-html="link.label"
                                />
                                <span
                                    v-else
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-gray-50 text-sm font-medium text-gray-700"
                                    v-html="link.label"
                                />
                            </template>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmación de Eliminación -->
        <ConfirmationModal :show="confirmingDeletion" @close="confirmingDeletion = false">
            <template #title>
                Eliminar Orden de Pago
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar la orden de pago #{{ ordenToDelete?.id }} de la empresa 
                "{{ getEmpresaInfo(ordenToDelete) }}"? 
                Esta acción no se puede deshacer y eliminará todos los pagos asociados.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteOrden"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>

        <!-- Modal de Generación de ACH -->
        <div v-if="showGenerarACHModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Generar Archivo ACH</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea generar el archivo ACH para la orden de pago #{{ ordenSeleccionada?.id }}?
                        <br><br>
                        <strong>Empresa:</strong> {{ getEmpresaInfo(ordenSeleccionada) }}<br>
                        <strong>Total:</strong> {{ formatCurrency(ordenSeleccionada?.total || 0) }}<br>
                        <strong>Empleados:</strong> {{ getEmpleadoCount(ordenSeleccionada) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showGenerarACHModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarGenerarACH">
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
                        Se descargará el archivo ACH existente para la orden de pago #{{ ordenSeleccionada?.id }}:
                        <br><br>
                        <strong>Archivo:</strong> {{ ordenSeleccionada?.archivo_ach }}<br>
                        <strong>Empresa:</strong> {{ getEmpresaInfo(ordenSeleccionada) }}<br>
                        <strong>Total:</strong> {{ formatCurrency(ordenSeleccionada?.total || 0) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showDescargarACHModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarDescargarACH">
                            📥 Descargar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
