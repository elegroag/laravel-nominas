<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    liquidaciones: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const liquidacionToDelete = ref<any>(null)

// Métodos
const applyFilters = () => {
    router.get('/liquidaciones-definitivas', {
        search: search.value,
        estado: estado.value,
        causa_retiro: causaRetiro.value,
        empresa_id: empresaId.value,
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
    causaRetiro.value = ''
    empresaId.value = ''
    fechaInicio.value = ''
    fechaFin.value = ''
    applyFilters()
}

const confirmDelete = (liquidacion: any) => {
    liquidacionToDelete.value = liquidacion
    confirmingDeletion.value = true
}

const deleteLiquidacion = () => {
    if (!liquidacionToDelete.value) return

    router.delete(`/liquidaciones-definitivas/${liquidacionToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            liquidacionToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            liquidacionToDelete.value = null
        }
    })
}

const aprobarLiquidacion = (liquidacion: any) => {
    router.put(`/liquidaciones-definitivas/api/${liquidacion.id}/aprobar`, {}, {
        onSuccess: () => {
            router.reload()
        }
    })
}

const pagarLiquidacion = (liquidacion: any) => {
    router.put(`/liquidaciones-definitivas/api/${liquidacion.id}/pagar`, {}, {
        onSuccess: () => {
            router.reload()
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const estado = ref(props.filters.estado || '')
const causaRetiro = ref(props.filters.causa_retiro || '')
const empresaId = ref(props.filters.empresa_id || '')
const fechaInicio = ref(props.filters.fecha_inicio || '')
const fechaFin = ref(props.filters.fecha_fin || '')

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
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Liquidaciones Definitivas
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las liquidaciones de fin de contrato de los empleados
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/liquidaciones-definitivas/create">
                    <PrimaryButton>
                        Nueva Liquidación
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
                        placeholder="Buscar por empleado..."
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
                        <option value="CALCULADA">Calculada</option>
                        <option value="APROBADA">Aprobada</option>
                        <option value="PAGADA">Pagada</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Causa de Retiro
                    </label>
                    <select
                        v-model="causaRetiro"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todas</option>
                        <option value="VOLUNTARIO">Voluntario</option>
                        <option value="DESPIDO_SIN_JUSTA_CAUSA">Despido sin justa causa</option>
                        <option value="DESPIDO_CON_JUSTA_CAUSA">Despido con justa causa</option>
                        <option value="TERMINACION_UNILATERAL">Terminación unilateral</option>
                        <option value="TERMINACION_MUTUO_ACUERDO">Terminación mutuo acuerdo</option>
                        <option value="JUBILACION">Jubilación</option>
                        <option value="MUERTE">Muerte</option>
                        <option value="INCAPACIDAD_PERMANENTE">Incapacidad permanente</option>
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
                                Empleado
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Empresa
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Causa Retiro
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Fecha Retiro
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Neto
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
                        <tr v-for="liquidacion in liquidaciones.data" :key="liquidacion.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ getEmpleadoInfo(liquidacion) }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Contrato #{{ liquidacion.contrato_id }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getEmpresaInfo(liquidacion) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ getCausaRetiroLabel(liquidacion.causa_retiro) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ new Date(liquidacion.fecha_retiro).toLocaleDateString('es-CO') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-semibold">
                                {{ formatCurrency(liquidacion.total_neto) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(liquidacion.estado)}`">
                                    {{ getEstadoLabel(liquidacion.estado) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/liquidaciones-definitivas/${liquidacion.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/liquidaciones-definitivas/${liquidacion.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    v-if="liquidacion.estado === 'CALCULADA'"
                                    @click="aprobarLiquidacion(liquidacion)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Aprobar liquidación"
                                >
                                    Aprobar
                                </button>
                                <button
                                    v-if="liquidacion.estado === 'APROBADA'"
                                    @click="pagarLiquidacion(liquidacion)"
                                    class="text-blue-600 hover:text-blue-900 mr-3"
                                    title="Marcar como pagada"
                                >
                                    Pagar
                                </button>
                                <button
                                    @click="confirmDelete(liquidacion)"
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
                            <span class="font-medium">{{ liquidaciones.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ liquidaciones.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ liquidaciones.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in liquidaciones.links" :key="link.label">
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
                Eliminar Liquidación Definitiva
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar la liquidación definitiva del empleado 
                "{{ getEmpleadoInfo(liquidacionToDelete) }}"? 
                Esta acción no se puede deshacer.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteLiquidacion"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>
    </div>
</template>
