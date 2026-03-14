<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    operadores: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const operadorToDelete = ref<any>(null)
const showToggleStatusModal = ref(false)
const showImportarModal = ref(false)
 const operadorSeleccionado = ref<any>(null)
const fileInput = ref<HTMLInputElement | null>(null)

// Métodos
const applyFilters = () => {
    router.get('/operadores-ss', {
        search: search.value,
        tipo: tipo.value,
        activo: activo.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    tipo.value = ''
    activo.value = ''
    applyFilters()
}

const confirmDelete = (operador: any) => {
    operadorToDelete.value = operador
    confirmingDeletion.value = true
}

const deleteOperador = () => {
    if (!operadorToDelete.value) return

    router.delete(`/operadores-ss/${operadorToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            operadorToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            operadorToDelete.value = null
        }
    })
}

const toggleStatus = (operador: any) => {
    operadorSeleccionado.value = operador
    showToggleStatusModal.value = true
}

const confirmToggleStatus = () => {
    if (!operadorSeleccionado.value) return

    router.put(`/operadores-ss/api/${operadorSeleccionado.value.id}/toggle-status`, {}, {
        onSuccess: () => {
            showToggleStatusModal.value = false
            operadorSeleccionado.value = null
            router.reload()
        },
        onError: () => {
            showToggleStatusModal.value = false
            operadorSeleccionado.value = null
        }
    })
}

const importarOperadores = () => {
    showImportarModal.value = true
}

const confirmarImportar = () => {
    if (!fileInput.value?.files?.length) {
        alert('Por favor seleccione un archivo CSV')
        return
    }

    const file = fileInput.value.files[0]
    const formData = new FormData()
    formData.append('archivo', file)

    router.post('/operadores-ss/api/importar', formData, {
        onSuccess: () => {
            showImportarModal.value = false
            fileInput.value = null
            router.reload()
        },
        onError: () => {
            showImportarModal.value = false
        }
    })
}

const exportarOperadores = () => {
    router.get('/operadores-ss/api/exportar', {
        onSuccess: (response: any) => {
            // Crear y descargar el archivo CSV
            const contenido = response.data.contenido
            const nombreArchivo = response.data.nombre_archivo
            
            const blob = new Blob([contenido], { type: 'text/csv' })
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = nombreArchivo
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
            window.URL.revokeObjectURL(url)
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const tipo = ref(props.filters.tipo || '')
const activo = ref(props.filters.activo || '')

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

const getEstadoLabel = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo'
}

const getEstadoColor = (activo: boolean) => {
    return activo ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'
}

const getAfiliacionesCount = (operador: any) => {
    return operador.afiliaciones_ss_count || 0
}

const getAfiliacionesActivas = (operador: any) => {
    return operador.afiliaciones_activas_count || 0
}

const getProgresoAfiliaciones = (operador: any) => {
    const total = getAfiliacionesCount(operador)
    const activas = getAfiliacionesActivas(operador)
    if (total === 0) return 0
    return Math.round((activas / total) * 100)
}

const getProgresoColor = (progreso: number) => {
    if (progreso >= 80) return 'bg-green-500'
    if (progreso >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Operadores de Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona los operadores de pensiones, salud, ARL y cajas de compensación
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/operadores-ss/create">
                    <PrimaryButton>
                        Nuevo Operador
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Filtros -->
        <div class="mt-8 bg-white shadow rounded-lg p-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Búsqueda
                    </label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por nombre o código..."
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
                        v-model="activo"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option value="1">Activos</option>
                        <option value="0">Inactivos</option>
                    </select>
                </div>
                
                <div class="flex items-end">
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
                        Operadores de seguridad social para gestión de afiliaciones y liquidaciones
                    </span>
                </div>
                <div class="flex gap-2">
                    <SecondaryButton @click="importarOperadores">
                        📥 Importar CSV
                    </SecondaryButton>
                    <SecondaryButton @click="exportarOperadores">
                        📤 Exportar CSV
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
                                Operador
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tipo
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Código
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Contacto
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Afiliaciones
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
                        <tr v-for="operador in operadores.data" :key="operador.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ operador.nombre }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ operador.nit }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(operador.tipo)}`">
                                    {{ getTipoLabel(operador.tipo) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ operador.codigo }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ operador.telefono }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ operador.email }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ getAfiliacionesActivas(operador) }}/{{ getAfiliacionesCount(operador) }}
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                    <div 
                                        :class="`h-2 rounded-full ${getProgresoColor(getProgresoAfiliaciones(operador))}`"
                                        :style="`width: ${getProgresoAfiliaciones(operador)}%`"
                                    ></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(operador.activo)}`">
                                    {{ getEstadoLabel(operador.activo) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/operadores-ss/${operador.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/operadores-ss/${operador.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    @click="toggleStatus(operador)"
                                    class="text-yellow-600 hover:text-yellow-900 mr-3"
                                    :title="operador.activo ? 'Desactivar' : 'Activar'"
                                >
                                    {{ operador.activo ? '🔴' : '🟢' }}
                                </button>
                                <button
                                    @click="confirmDelete(operador)"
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
                            <span class="font-medium">{{ operadores.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ operadores.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ operadores.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in operadores.links" :key="link.label">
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
                Eliminar Operador de Seguridad Social
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar el operador "{{ operadorToDelete?.nombre }}"? 
                Esta acción no se puede deshacer y afectará las afiliaciones existentes.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteOperador"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>

        <!-- Modal de Cambiar Estado -->
        <div v-if="showToggleStatusModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">
                        {{ operadorSeleccionado?.activo ? 'Desactivar' : 'Activar' }} Operador
                    </h3>
                    <div class="mt-2 text-sm text-gray-600">
                        ¿Está seguro que desea {{ operadorSeleccionado?.activo ? 'desactivar' : 'activar' }} el operador 
                        "{{ operadorSeleccionado?.nombre }}"?
                        <br><br>
                        <strong>Tipo:</strong> {{ getTipoLabel(operadorSeleccionado?.tipo) }}<br>
                        <strong>Código:</strong> {{ operadorSeleccionado?.codigo }}<br>
                        <strong>Afiliaciones:</strong> {{ getAfiliacionesCount(operadorSeleccionado) }}
                    </div>
                    <div class="mt-6 flex justify-end gap-3">
                        <SecondaryButton @click="showToggleStatusModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmToggleStatus">
                            {{ operadorSeleccionado?.activo ? 'Desactivar' : 'Activar' }}
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Importar CSV -->
        <div v-if="showImportarModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Importar Operadores</h3>
                    <div class="mt-2 text-sm text-gray-600">
                        Seleccione un archivo CSV con los datos de los operadores de seguridad social.
                        <br><br>
                        El archivo debe contener las columnas: nombre, nit, codigo, tipo, telefono, email, direccion.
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
                        <SecondaryButton @click="showImportarModal = false">
                            Cancelar
                        </SecondaryButton>
                        <PrimaryButton @click="confirmarImportar">
                            📥 Importar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
