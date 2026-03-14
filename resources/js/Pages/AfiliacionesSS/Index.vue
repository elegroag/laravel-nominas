<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    afiliaciones: any
    operadoresSS: any
    contratos: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const afiliacionToDelete = ref<any>(null)
const showFinalizarModal = ref(false)
const showTransferirModal = ref(false)
const showCrearMasivasModal = ref(false)
const afiliacionSeleccionada = ref<any>(null)
const fileInput = ref<HTMLInputElement | null>(null)

// Métodos
const applyFilters = () => {
    router.get('/afiliaciones-ss', {
        search: search.value,
        tipo: tipo.value,
        estado: estado.value,
        operador_id: operadorId.value,
        contrato_id: contratoId.value,
        fecha_inicio: fechaInicio.value,
        fecha_fin: fechaFin.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    tipo.value = ''
    estado.value = ''
    operadorId.value = ''
    contratoId.value = ''
    fechaInicio.value = ''
    fechaFin.value = ''
    applyFilters()
}

const confirmDelete = (afiliacion: any) => {
    afiliacionToDelete.value = afiliacion
    confirmingDeletion.value = true
}

const deleteAfiliacion = () => {
    if (!afiliacionToDelete.value) return

    router.delete(`/afiliaciones-ss/${afiliacionToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            afiliacionToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            afiliacionToDelete.value = null
        }
    })
}

const finalizarAfiliacion = (afiliacion: any) => {
    afiliacionSeleccionada.value = afiliacion
    showFinalizarModal.value = true
}

const confirmarFinalizar = () => {
    if (!afiliacionSeleccionada.value) return

    router.put(`/afiliaciones-ss/api/${afiliacionSeleccionada.value.id}/finalizar`, {}, {
        onSuccess: () => {
            showFinalizarModal.value = false
            afiliacionSeleccionada.value = null
            router.reload()
        },
        onError: () => {
            showFinalizarModal.value = false
            afiliacionSeleccionada.value = null
        }
    })
}

const transferirAfiliacion = (afiliacion: any) => {
    afiliacionSeleccionada.value = afiliacion
    showTransferirModal.value = true
}

const confirmarTransferir = () => {
    if (!afiliacionSeleccionada.value) return

    router.put(`/afiliaciones-ss/api/${afiliacionSeleccionada.value.id}/transferir`, {}, {
        onSuccess: () => {
            showTransferirModal.value = false
            afiliacionSeleccionada.value = null
            router.reload()
        },
        onError: () => {
            showTransferirModal.value = false
            afiliacionSeleccionada.value = null
        }
    })
}

const crearMasivas = () => {
    showCrearMasivasModal.value = true
}

const confirmarCrearMasivas = () => {
    if (!fileInput.value?.files?.length) {
        alert('Por favor seleccione un archivo CSV')
        return
    }

    const file = fileInput.value.files[0]
    const formData = new FormData()
    formData.append('archivo', file)

    router.post('/afiliaciones-ss/api/crear-masivas', formData, {
        onSuccess: () => {
            showCrearMasivasModal.value = false
            fileInput.value = null
            router.reload()
        },
        onError: () => {
            showCrearMasivasModal.value = false
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const tipo = ref(props.filters.tipo || '')
const estado = ref(props.filters.estado || '')
const operadorId = ref(props.filters.operador_id || '')
const contratoId = ref(props.filters.contrato_id || '')
const fechaInicio = ref(props.filters.fecha_inicio || '')
const fechaFin = ref(props.filters.fecha_fin || '')

const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getTipoColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getEstadoLabel = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'Inactiva' : 'Activa'
}

const getEstadoColor = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'
}

const getEmpleadoInfo = (afiliacion: any) => {
    return `${afiliacion.contrato?.empleado?.primer_nombre || ''} ${afiliacion.contrato?.empleado?.primer_apellido || ''} (${afiliacion.contrato?.empleado?.num_doc || ''})`
}

const getOperadorInfo = (afiliacion: any) => {
    return `${afiliacion.operador_ss?.nombre || 'N/A'} (${getTipoLabel(afiliacion.operador_ss?.tipo || '')})`
}

const getDuracion = (afiliacion: any) => {
    if (!afiliacion.fecha_inicio) return 'N/A'
    
    const inicio = new Date(afiliacion.fecha_inicio)
    const fin = afiliacion.fecha_fin ? new Date(afiliacion.fecha_fin) : new Date()
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
    const meses = Math.floor(dias / 30.44)
    const anios = Math.floor(meses / 12)
    
    if (anios > 0) {
        return `${anios} años, ${meses % 12} meses`
    } else if (meses > 0) {
        return `${meses} meses`
    } else {
        return `${dias} días`
    }
}

const estaActiva = (afiliacion: any) => {
    return !afiliacion.fecha_fin
}

const puedeFinalizar = (afiliacion: any) => {
    return estaActiva(afiliacion)
}

const puedeTransferir = (afiliacion: any) => {
    return estaActiva(afiliacion)
}

const getLiquidacionesCount = (afiliacion: any) => {
    return afiliacion.liquidaciones_ss_count || 0
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Afiliaciones a Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las afiliaciones de empleados a pensiones, salud, ARL y cajas de compensación
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/afiliaciones-ss/create">
                    <PrimaryButton>
                        Nueva Afiliación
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
                        Tipo
                    </label>
                    <select
                        v-model="tipo"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option value="PENSION">Pensión</option>
                        <option value="SALUD">Salud</option>
                        <option value="ARL">ARL</option>
                        <option value="CAJA_COMPENSACION">Caja de Compensación</option>
                    </select>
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
                        <option value="activa">Activas</option>
                        <option value="inactiva">Inactivas</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Operador
                    </label>
                    <select
                        v-model="operadorId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option v-for="operador in operadoresSS" :key="operador.id" :value="operador.id">
                            {{ operador.nombre }}
                        </option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Contrato
                    </label>
                    <select
                        v-model="contratoId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option v-for="contrato in contratos" :key="contrato.id" :value="contrato.id">
                            #{{ contrato.id }} - {{ contrato.empleado?.primer_nombre }} {{ contrato.empleado?.primer_apellido }}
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
                    <span class="text-blue-400 text-xl">👥</span>
                    <span class="ml-3 text-sm text-blue-800">
                        Afiliaciones de seguridad social para gestión de aportes y liquidaciones
                    </span>
                </div>
                <div class="flex gap-2">
                    <SecondaryButton @click="crearMasivas">
                        📥 Crear Masivas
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
                                Empleado
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Operador
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Período
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Duración
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Liquidaciones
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
                        <tr v-for="afiliacion in afiliaciones.data" :key="afiliacion.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ getEmpleadoInfo(afiliacion) }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    Contrato #{{ afiliacion.contrato_id }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ getOperadorInfo(afiliacion) }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div>
                                    {{ new Date(afiliacion.fecha_inicio).toLocaleDateString('es-CO') }}
                                </div>
                                <div v-if="afiliacion.fecha_fin" class="text-sm text-gray-500">
                                    al {{ new Date(afiliacion.fecha_fin).toLocaleDateString('es-CO') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getDuracion(afiliacion) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ getLiquidacionesCount(afiliacion) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(afiliacion)}`">
                                    {{ getEstadoLabel(afiliacion) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/afiliaciones-ss/${afiliacion.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/afiliaciones-ss/${afiliacion.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    v-if="puedeFinalizar(afiliacion)"
                                    @click="finalizarAfiliacion(afiliacion)"
                                    class="text-yellow-600 hover:text-yellow-900 mr-3"
                                    title="Finalizar afiliación"
                                >
                                    Finalizar
                                </button>
                                <button
                                    v-if="puedeTransferir(afiliacion)"
                                    @click="transferirAfiliacion(afiliacion)"
                                    class="text-blue-600 hover:text-blue-900 mr-3"
                                    title="Transferir afiliación"
                                >
                                    Transferir
                                </button>
                                <button
                                    @click="confirmDelete(afiliacion)"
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
                            <span class="font-medium">{{ afiliaciones.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ afiliaciones.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ afiliaciones.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in afiliaciones.links" :key="link.label">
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
                Eliminar Afiliación
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar la afiliación del empleado 
                "{{ getEmpleadoInfo(afiliacionToDelete) }}" al operador "{{ getOperadorInfo(afiliacionToDelete) }}"? 
                Esta acción no se puede deshacer y afectará las liquidaciones existentes.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteAfiliacion"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>

        <!-- Modal de Finalizar Afiliación -->
        <div v-if="showFinalizarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Finalizar Afiliación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea finalizar la afiliación del empleado 
                        "{{ getEmpleadoInfo(afiliacionSeleccionada) }}"?
                        <br><br>
                        <strong>Operador:</strong> {{ getOperadorInfo(afiliacionSeleccionada) }}<br>
                        <strong>Período:</strong> {{ getDuracion(afiliacionSeleccionada) }}<br>
                        <strong>Liquidaciones:</strong> {{ getLiquidacionesCount(afiliacionSeleccionada) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showFinalizarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarFinalizar">
                            Finalizar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Transferir Afiliación -->
        <div v-if="showTransferirModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Transferir Afiliación</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea transferir la afiliación del empleado 
                        "{{ getEmpleadoInfo(afiliacionSeleccionada) }}"?
                        <br><br>
                        <strong>Operador Actual:</strong> {{ getOperadorInfo(afiliacionSeleccionada) }}<br>
                        <strong>Período:</strong> {{ getDuracion(afiliacionSeleccionada) }}<br>
                        <strong>Liquidaciones:</strong> {{ getLiquidacionesCount(afiliacionSeleccionada) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showTransferirModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarTransferir">
                            Transferir
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Crear Masivas -->
        <div v-if="showCrearMasivasModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Crear Afiliaciones Masivas</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        Seleccione un archivo CSV con los datos de las afiliaciones.
                        <br><br>
                        El archivo debe contener las columnas: contrato_id, operador_ss_id, fecha_inicio.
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
                        <SecondaryButton @click="showCrearMasivasModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarCrearMasivas">
                            📥 Crear Masivas
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
