<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    liquidaciones: any
    afiliacionesSS: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const liquidacionToDelete = ref<any>(null)
const showAprobarModal = ref(false)
const showGenerarMasivasModal = ref(false)
const liquidacionSeleccionada = ref<any>(null)
const fileInput = ref<HTMLInputElement | null>(null)

// Métodos
const applyFilters = () => {
    router.get('/liquidaciones-ss', {
        search: search.value,
        estado: estado.value,
        afiliacion_id: afiliacionId.value,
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
    afiliacionId.value = ''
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

    router.delete(`/liquidaciones-ss/${liquidacionToDelete.value.id}`, {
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
    liquidacionSeleccionada.value = liquidacion
    showAprobarModal.value = true
}

const confirmarAprobar = () => {
    if (!liquidacionSeleccionada.value) return

    router.put(`/liquidaciones-ss/api/${liquidacionSeleccionada.value.id}/aprobar`, {}, {
        onSuccess: () => {
            showAprobarModal.value = false
            liquidacionSeleccionada.value = null
            router.reload()
        },
        onError: () => {
            showAprobarModal.value = false
            liquidacionSeleccionada.value = null
        }
    })
}

const generarMasivas = () => {
    showGenerarMasivasModal.value = true
}

const confirmarGenerarMasivas = () => {
    if (!fileInput.value?.files?.length) {
        alert('Por favor seleccione un archivo CSV')
        return
    }

    const file = fileInput.value.files[0]
    const formData = new FormData()
    formData.append('archivo', file)

    router.post('/liquidaciones-ss/api/generar-masivas', formData, {
        onSuccess: () => {
            showGenerarMasivasModal.value = false
            fileInput.value = null
            router.reload()
        },
        onError: () => {
            showGenerarMasivasModal.value = false
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const estado = ref(props.filters.estado || '')
const afiliacionId = ref(props.filters.afiliacion_id || '')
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
        'CALCULADA': 'text-gray-600 bg-gray-50',
        'APROBADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

const getAfiliacionInfo = (liquidacion: any) => {
    const afiliacion = liquidacion.afiliacion_ss
    if (!afiliacion) return 'N/A'
    
    const empleado = afiliacion.contrato?.empleado
    const operador = afiliacion.operador_ss
    
    const empleadoInfo = empleado 
        ? `${empleado.primer_nombre} ${empleado.primer_apellido} (${empleado.num_doc})`
        : 'Empleado N/A'
    
    const operadorInfo = operador 
        ? `${operador.nombre} (${operador.tipo})`
        : 'Operador N/A'
    
    return `${empleadoInfo} - ${operadorInfo}`
}

const getPeriodoInfo = (liquidacion: any) => {
    const inicio = new Date(liquidacion.fecha_inicio).toLocaleDateString('es-CO')
    const fin = new Date(liquidacion.fecha_fin).toLocaleDateString('es-CO')
    return `${inicio} al ${fin}`
}

const getDuracion = (liquidacion: any) => {
    const inicio = new Date(liquidacion.fecha_inicio)
    const fin = new Date(liquidacion.fecha_fin)
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
    
    if (dias < 30) return `${dias} días`
    if (dias < 365) return `${Math.floor(dias / 30)} meses`
    return `${Math.floor(dias / 365)} años`
}

const estaCalculada = (liquidacion: any) => {
    return liquidacion.estado === 'CALCULADA'
}

const estaAprobada = (liquidacion: any) => {
    return liquidacion.estado === 'APROBADA'
}

const estaPagada = (liquidacion: any) => {
    return liquidacion.estado === 'PAGADA'
}

const puedeAprobar = (liquidacion: any) => {
    return estaCalculada(liquidacion)
}

const getFechaCreacion = (liquidacion: any) => {
    return new Date(liquidacion.created_at).toLocaleDateString('es-CO')
}

const getDiasDesdeCreacion = (liquidacion: any) => {
    const creacion = new Date(liquidacion.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
}

const getTotalAportes = (liquidacion: any) => {
    return liquidacion.total_aportes || 0
}

const getTotalEmpleado = (liquidacion: any) => {
    return liquidacion.total_empleado || 0
}

const getTotalEmpleador = (liquidacion: any) => {
    return liquidacion.total_empleador || 0
}

const getSalarioBase = (liquidacion: any) => {
    return liquidacion.afiliacion_ss?.contrato?.salario_base || 0
}

const getTipoOperador = (liquidacion: any) => {
    return liquidacion.afiliacion_ss?.operador_ss?.tipo || 'N/A'
}

const getOperadorColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Liquidaciones de Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las liquidaciones de aportes a seguridad social
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/liquidaciones-ss/create">
                    <PrimaryButton>
                        Nueva Liquidación
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Filtros -->
        <div class="mt-8 bg-white shadow rounded-lg p-4">
            <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Búsqueda
                    </label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por empleado o operador..."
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
                        <option value="CALCULADA">Calculadas</option>
                        <option value="APROBADA">Aprobadas</option>
                        <option value="PAGADA">Pagadas</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Afiliación
                    </label>
                    <select
                        v-model="afiliacionId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todas</option>
                        <option v-for="afiliacion in afiliacionesSS" :key="afiliacion.id" :value="afiliacion.id">
                            {{ afiliacion.contrato?.empleado?.primer_nombre }} {{ afiliacion.contrato?.empleado?.primer_apellido }} - {{ afiliacion.operador_ss?.nombre }}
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
                
                <div class="lg:col-span-5 flex items-end">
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
        <div class="mt-4 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <span class="text-blue-400 text-xl">📊</span>
                    <span class="ml-3 text-sm text-blue-800">
                        Liquidaciones de seguridad social para gestión de aportes y pagos
                    </span>
                </div>
                <div class="flex gap-2">
                    <SecondaryButton @click="generarMasivas">
                        📥 Generar Masivas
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Afiliación
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Período
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Salario Base
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Aportes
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
                                    {{ getAfiliacionInfo(liquidacion) }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getOperadorColor(getTipoOperador(liquidacion))}`">
                                        {{ getTipoLabel(getTipoOperador(liquidacion)) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div>
                                    {{ getPeriodoInfo(liquidacion) }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ getDuracion(liquidacion) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                ${{ getSalarioBase(liquidacion).toLocaleString('es-CO') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div>
                                    <strong>${{ getTotalAportes(liquidacion).toLocaleString('es-CO') }}</strong>
                                </div>
                                <div class="text-xs text-gray-500">
                                    Emp: ${{ getTotalEmpleado(liquidacion).toLocaleString('es-CO') }} / Emp: ${{ getTotalEmpleador(liquidacion).toLocaleString('es-CO') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(liquidacion.estado)}`">
                                    {{ getEstadoLabel(liquidacion.estado) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/liquidaciones-ss/${liquidacion.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/liquidaciones-ss/${liquidacion.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    v-if="puedeAprobar(liquidacion)"
                                    @click="aprobarLiquidacion(liquidacion)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Aprobar liquidación"
                                >
                                    Aprobar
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
                Eliminar Liquidación
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar la liquidación "{{ getAfiliacionInfo(liquidacionToDelete) }}" 
                del período "{{ getPeriodoInfo(liquidacionToDelete) }}"? 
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

        <!-- Modal de Aprobar Liquidación -->
        <div v-if="showAprobarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Aprobar Liquidación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea aprobar la liquidación "{{ getAfiliacionInfo(liquidacionSeleccionada) }}"?
                        <br><br>
                        <strong>Período:</strong> {{ getPeriodoInfo(liquidacionSeleccionada) }}<br>
                        <strong>Duración:</strong> {{ getDuracion(liquidacionSeleccionada) }}<br>
                        <strong>Total Aportes:</strong> ${{ getTotalAportes(liquidacionSeleccionada).toLocaleString('es-CO') }}<br>
                        <strong>Salario Base:</strong> ${{ getSalarioBase(liquidacionSeleccionada).toLocaleString('es-CO') }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showAprobarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarAprobar">
                            Aprobar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Generar Masivas -->
        <div v-if="showGenerarMasivasModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Generar Liquidaciones Masivas</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        Seleccione un archivo CSV con los datos para generar liquidaciones.
                        <br><br>
                        El archivo debe contener las columnas: afiliacion_ss_id, fecha_inicio, fecha_fin.
                    </div>
                    <div class="mt-4">
                        <input
                            ref="fileInput"
                            type="file"
                            accept=".csv"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                        />
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showGenerarMasivasModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarGenerarMasivas">
                            📥 Generar Masivas
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
