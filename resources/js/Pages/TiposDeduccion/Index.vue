<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    tiposDeduccion: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const tipoDeduccionToDelete = ref<any>(null)

// Métodos
const applyFilters = () => {
    router.get('/tipos-deduccion', {
        search: search.value,
        es_ley: esLey.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    esLey.value = ''
    applyFilters()
}

const confirmDelete = (tipoDeduccion: any) => {
    tipoDeduccionToDelete.value = tipoDeduccion
    confirmingDeletion.value = true
}

const deleteTipoDeduccion = () => {
    if (!tipoDeduccionToDelete.value) return

    router.delete(`/tipos-deduccion/${tipoDeduccionToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            tipoDeduccionToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            tipoDeduccionToDelete.value = null
        }
    })
}

// Computed
const search = ref(props.filters.search || '')
const esLey = ref(props.filters.es_ley || '')

const getEstadoLabel = (esLey: boolean) => {
    return esLey ? 'Ley' : 'Voluntaria'
}

const getEstadoColor = (esLey: boolean) => {
    return esLey ? 'text-green-600 bg-green-50' : 'text-blue-600 bg-blue-50'
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Tipos de Deducción
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona el catálogo de tipos de deducciones para los empleados
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/tipos-deduccion/create">
                    <PrimaryButton>
                        Nuevo Tipo de Deducción
                    </PrimaryButton>
                </Link>
            </div>
        </div>

        <!-- Filtros -->
        <div class="mt-8 bg-white shadow rounded-lg p-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Búsqueda
                    </label>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar por código o nombre..."
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Tipo
                    </label>
                    <select
                        v-model="esLey"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option value="true">Ley</option>
                        <option value="false">Voluntaria</option>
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

        <!-- Tabla -->
        <div class="mt-8 bg-white shadow rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Código
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Nombre
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tipo
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Tope (%)
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Deducciones
                            </th>
                            <th class="relative px-6 py-3">
                                <span class="sr-only">Acciones</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="tipoDeduccion in tiposDeduccion.data" :key="tipoDeduccion.id">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ tipoDeduccion.codigo }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ tipoDeduccion.nombre }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(tipoDeduccion.es_ley)}`">
                                    {{ getEstadoLabel(tipoDeduccion.es_ley) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ tipoDeduccion.tope_pct ? tipoDeduccion.tope_pct + '%' : 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ tipoDeduccion.deducciones_empleado_count || 0 }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/tipos-deduccion/${tipoDeduccion.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/tipos-deduccion/${tipoDeduccion.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    @click="confirmDelete(tipoDeduccion)"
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
                            <span class="font-medium">{{ tiposDeduccion.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ tiposDeduccion.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ tiposDeduccion.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <!-- Pagination links -->
                            <template v-for="link in tiposDeduccion.links" :key="link.label">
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
                Eliminar Tipo de Deducción
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar el tipo de deducción "{{ tipoDeduccionToDelete?.nombre }}"? 
                Esta acción no se puede deshacer.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteTipoDeduccion"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>
    </div>
</template>
