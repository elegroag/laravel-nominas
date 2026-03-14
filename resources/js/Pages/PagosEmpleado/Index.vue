<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    pagos: any
    ordenesPago: any
    bancos: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const pagoToDelete = ref<any>(null)
const showProcesarModal = ref(false)
const showConfirmarModal = ref(false)
const showRechazarModal = ref(false)
const pagoSeleccionado = ref<any>(null)
const showProcesarMasivoModal = ref(false)
const showConfirmarMasivoModal = ref(false)
const pagosSeleccionados = ref<number[]>([])

// Métodos
const applyFilters = () => {
    router.get('/pagos-empleado', {
        search: search.value,
        estado: estado.value,
        orden_pago_id: ordenPagoId.value,
        banco_id: bancoId.value,
        fecha_inicio: fechaInicio.value,
        fecha_fin: fechaFin.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    estado.value = ''
    ordenPagoId.value = ''
    bancoId.value = ''
    fechaInicio.value = ''
    fechaFin.value = ''
    applyFilters()
}

const confirmDelete = (pago: any) => {
    pagoToDelete.value = pago
    confirmingDeletion.value = true
}

const deletePago = () => {
    if (!pagoToDelete.value) return

    router.delete(`/pagos-empleado/${pagoToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            pagoToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            pagoToDelete.value = null
        }
    })
}

const procesarPago = (pago: any) => {
    pagoSeleccionado.value = pago
    showProcesarModal.value = true
}

const confirmarProcesarPago = () => {
    if (!pagoSeleccionado.value) return

    router.put(`/pagos-empleado/api/${pagoSeleccionado.value.id}/procesar`, {}, {
        onSuccess: () => {
            showProcesarModal.value = false
            pagoSeleccionado.value = null
            router.reload()
        },
        onError: () => {
            showProcesarModal.value = false
            pagoSeleccionado.value = null
        }
    })
}

const confirmarPago = (pago: any) => {
    pagoSeleccionado.value = pago
    showConfirmarModal.value = true
}

const confirmarConfirmarPago = () => {
    if (!pagoSeleccionado.value) return

    router.put(`/pagos-empleado/api/${pagoSeleccionado.value.id}/confirmar`, {}, {
        onSuccess: () => {
            showConfirmarModal.value = false
            pagoSeleccionado.value = null
            router.reload()
        },
        onError: () => {
            showConfirmarModal.value = false
            pagoSeleccionado.value = null
        }
    })
}

const rechazarPago = (pago: any) => {
    pagoSeleccionado.value = pago
    showRechazarModal.value = true
}

const confirmarRechazarPago = () => {
    if (!pagoSeleccionado.value) return

    router.put(`/pagos-empleado/api/${pagoSeleccionado.value.id}/rechazar`, {}, {
        onSuccess: () => {
            showRechazarModal.value = false
            pagoSeleccionado.value = null
            router.reload()
        },
        onError: () => {
            showRechazarModal.value = false
            pagoSeleccionado.value = null
        }
    })
}

const toggleSeleccion = (pagoId: number) => {
    const index = pagosSeleccionados.value.indexOf(pagoId)
    if (index > -1) {
        pagosSeleccionados.value.splice(index, 1)
    } else {
        pagosSeleccionados.value.push(pagoId)
    }
}

const seleccionarTodos = () => {
    if (pagosSeleccionados.value.length === pagos.data.length) {
        pagosSeleccionados.value = []
    } else {
        pagosSeleccionados.value = pagos.data.map((p: any) => p.id)
    }
}

const procesarMasivo = () => {
    showProcesarMasivoModal.value = true
}

const confirmarProcesarMasivo = () => {
    router.post('/pagos-empleado/api/procesar-masivo', {
        pago_ids: pagosSeleccionados.value
    }, {
        onSuccess: () => {
            showProcesarMasivoModal.value = false
            pagosSeleccionados.value = []
            router.reload()
        },
        onError: () => {
            showProcesarMasivoModal.value = false
        }
    })
}

const confirmarMasivo = () => {
    showConfirmarMasivoModal.value = true
}

const confirmarConfirmarMasivo = () => {
    router.post('/pagos-empleado/api/confirmar-masivo', {
        pago_ids: pagosSeleccionados.value
    }, {
        onSuccess: () => {
            showConfirmarMasivoModal.value = false
            pagosSeleccionados.value = []
            router.reload()
        },
        onError: () => {
            showConfirmarMasivoModal.value = false
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const estado = ref(props.filters.estado || '')
const ordenPagoId = ref(props.filters.orden_pago_id || '')
const bancoId = ref(props.filters.banco_id || '')
const fechaInicio = ref(props.filters.fecha_inicio || '')
const fechaFin = ref(props.filters.fecha_fin || '')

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

const getOrdenPagoInfo = (pago: any) => {
    return `Orden #${pago.orden_pago_id} - ${pago.orden_pago?.liquidacion?.empresa?.razon_social || 'N/A'}`
}

const getBancoInfo = (pago: any) => {
    return pago.banco_empleado?.banco?.nombre || 'N/A'
}

const getCuentaInfo = (pago: any) => {
    return pago.banco_empleado?.numero_cuenta || 'N/A'
}

const getFechaPago = (pago: any) => {
    return pago.orden_pago?.fecha_pago ? new Date(pago.orden_pago.fecha_pago).toLocaleDateString('es-CO') : 'N/A'
}

const tieneReferencia = (pago: any) => {
    return pago.ref_transaccion && pago.ref_transaccion.length > 0
}

const puedeProcesar = (pago: any) => {
    return pago.estado === 'PENDIENTE'
}

const puedeConfirmar = (pago: any) => {
    return pago.estado === 'PROCESADO'
}

const puedeRechazar = (pago: any) => {
    return pago.estado === 'PROCESADO'
}

const todosSeleccionados = computed(() => {
    return pagosSeleccionados.value.length === pagos.data.length && pagos.data.length > 0
})

const haySeleccionados = computed(() => {
    return pagosSeleccionados.value.length > 0
})

const getTotalSeleccionado = computed(() => {
    return pagos.data
        .filter((p: any) => pagosSeleccionados.value.includes(p.id))
        .reduce((sum: number, p: any) => sum + p.valor, 0)
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Pagos de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona los pagos individuales de los empleados
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/pagos-empleado/create">
                    <PrimaryButton>
                        Nuevo Pago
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
                        placeholder="Buscar por empleado o referencia..."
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
                        <option value="PENDIENTE">Pendiente</option>
                        <option value="PROCESADO">Procesado</option>
                        <option value="PAGADO">Pagado</option>
                        <option value="RECHAZADO">Rechazado</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Orden de Pago
                    </label>
                    <select
                        v-model="ordenPagoId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todas</option>
                        <option v-for="orden in ordenesPago" :key="orden.id" :value="orden.id">
                            Orden #{{ orden.id }}
                        </option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Banco
                    </label>
                    <select
                        v-model="bancoId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option v-for="banco in bancos" :key="banco.id" :value="banco.id">
                            {{ banco.nombre }}
                        </option>
                    </select>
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

        <!-- Acciones Masivas -->
        <div v-if="haySeleccionados" class="mt-4 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <span class="text-blue-400 text-xl">ℹ</span>
                    <span class="ml-3 text-sm text-blue-800">
                        {{ pagosSeleccionados.length }} pagos seleccionados ({{ formatCurrency(getTotalSeleccionado) }})
                    </span>
                </div>
                <div class="flex gap-2">
                    <SecondaryButton @click="procesarMasivo" :disabled="!haySeleccionados">
                        Procesar Masivo
                    </SecondaryButton>
                    <SecondaryButton @click="confirmarMasivo" :disabled="!haySeleccionados">
                        Confirmar Masivo
                    </SecondaryButton>
                </div>
            </div>
        </div>

        <!-- Tabla -->
        <div class="mt-8 bg-white shadow rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left">
                                <input
                                    type="checkbox"
                                    :checked="todosSeleccionados"
                                    @change="seleccionarTodos"
                                    class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Empleado
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Orden de Pago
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
                                Fecha Pago
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Referencia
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
                        <tr v-for="pago in pagos.data" :key="pago.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <input
                                    type="checkbox"
                                    :checked="pagosSeleccionados.includes(pago.id)"
                                    @change="toggleSeleccion(pago.id)"
                                    class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ getEmpleadoInfo(pago) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getOrdenPagoInfo(pago) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getBancoInfo(pago) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getCuentaInfo(pago) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                {{ formatCurrency(pago.valor) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getFechaPago(pago) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div v-if="tieneReferencia(pago)" class="text-sm text-gray-900">
                                    {{ pago.ref_transaccion }}
                                </div>
                                <div v-else class="text-sm text-gray-500">
                                    No asignada
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(pago.estado)}`">
                                    {{ getEstadoLabel(pago.estado) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/pagos-empleado/${pago.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/pagos-empleado/${pago.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    v-if="puedeProcesar(pago)"
                                    @click="procesarPago(pago)"
                                    class="text-yellow-600 hover:text-yellow-900 mr-3"
                                    title="Procesar pago"
                                >
                                    Procesar
                                </button>
                                <button
                                    v-if="puedeConfirmar(pago)"
                                    @click="confirmarPago(pago)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Confirmar pago"
                                >
                                    Confirmar
                                </button>
                                <button
                                    v-if="puedeRechazar(pago)"
                                    @click="rechazarPago(pago)"
                                    class="text-red-600 hover:text-red-900 mr-3"
                                    title="Rechazar pago"
                                >
                                    Rechazar
                                </button>
                                <button
                                    @click="confirmDelete(pago)"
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
                            <span class="font-medium">{{ pagos.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ pagos.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ pagos.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in pagos.links" :key="link.label">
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
                Eliminar Pago de Empleado
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar el pago del empleado 
                "{{ getEmpleadoInfo(pagoToDelete) }}" por {{ formatCurrency(pagoToDelete?.valor || 0) }}? 
                Esta acción no se puede deshacer.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deletePago"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>

        <!-- Modal de Procesar Pago -->
        <div v-if="showProcesarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Procesar Pago</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea procesar el pago del empleado 
                        "{{ getEmpleadoInfo(pagoSeleccionado) }}" por {{ formatCurrency(pagoSeleccionado?.valor || 0) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showProcesarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarProcesarPago">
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
                        "{{ getEmpleadoInfo(pagoSeleccionado) }}" por {{ formatCurrency(pagoSeleccionado?.valor || 0) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showConfirmarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarConfirmarPago">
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
                        "{{ getEmpleadoInfo(pagoSeleccionado) }}" por {{ formatCurrency(pagoSeleccionado?.valor || 0) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showRechazarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarRechazarPago" class="bg-red-600 hover:bg-red-700">
                            Rechazar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Procesar Masivo -->
        <div v-if="showProcesarMasivoModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Procesar Pagos Masivos</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea procesar {{ pagosSeleccionados.length }} pagos por un total de {{ formatCurrency(getTotalSeleccionado) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showProcesarMasivoModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarProcesarMasivo">
                            Procesar Masivo
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Confirmar Masivo -->
        <div v-if="showConfirmarMasivoModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Confirmar Pagos Masivos</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea confirmar {{ pagosSeleccionados.length }} pagos por un total de {{ formatCurrency(getTotalSeleccionado) }}?
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showConfirmarMasivoModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarConfirmarMasivo">
                            Confirmar Masivo
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
