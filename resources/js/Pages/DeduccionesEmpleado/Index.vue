<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'
import ConfirmationModal from '@/Components/ConfirmationModal.vue'

interface Props {
    deducciones: any
    tiposDeduccion: any
    filters: any
}

const props = defineProps<Props>()

// Estado
const confirmingDeletion = ref(false)
const deduccionToDelete = ref<any>(null)

// Métodos
const applyFilters = () => {
    router.get('/deducciones-empleado', {
        search: search.value,
        tipo_deduccion_id: tipoDeduccionId.value,
        activa: activa.value,
        contrato_id: contratoId.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    })
}

const clearFilters = () => {
    search.value = ''
    tipoDeduccionId.value = ''
    activa.value = ''
    contratoId.value = ''
    applyFilters()
}

const confirmDelete = (deduccion: any) => {
    deduccionToDelete.value = deduccion
    confirmingDeletion.value = true
}

const deleteDeduccion = () => {
    if (!deduccionToDelete.value) return

    router.delete(`/deducciones-empleado/${deduccionToDelete.value.id}`, {
        onSuccess: () => {
            confirmingDeletion.value = false
            deduccionToDelete.value = null
        },
        onError: () => {
            confirmingDeletion.value = false
            deduccionToDelete.value = null
        }
    })
}

const actualizarCuotas = (deduccion: any) => {
    const nuevasCuotas = prompt('Ingrese el número de cuotas pagadas:', deduccion.cuotas_pagadas)
    
    if (nuevasCuotas !== null) {
        router.put(`/deducciones-empleado/api/${deduccion.id}/cuotas`, {
            cuotas_pagadas: parseInt(nuevasCuotas)
        }, {
            onSuccess: () => {
                router.reload()
            }
        })
    }
}

// Computed
const search = ref(props.filters.search || '')
const tipoDeduccionId = ref(props.filters.tipo_deduccion_id || '')
const activa = ref(props.filters.activa || '')
const contratoId = ref(props.filters.contrato_id || '')

const getEstadoLabel = (activa: boolean) => {
    return activa ? 'Activa' : 'Inactiva'
}

const getEstadoColor = (activa: boolean) => {
    return activa ? 'text-green-600 bg-green-50' : 'text-gray-600 bg-gray-50'
}

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getProgresoCuotas = (actual: number, total: number) => {
    if (!total) return 100
    return Math.round((actual / total) * 100)
}

const getProgresoColor = (progreso: number) => {
    if (progreso >= 100) return 'bg-green-500'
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
                    Deducciones de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las deducciones asociadas a los empleados
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link href="/deducciones-empleado/create">
                    <PrimaryButton>
                        Nueva Deducción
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
                        placeholder="Buscar por empleado..."
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Tipo de Deducción
                    </label>
                    <select
                        v-model="tipoDeduccionId"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option v-for="tipo in tiposDeduccion" :key="tipo.id" :value="tipo.id">
                            {{ tipo.nombre }}
                        </option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Estado
                    </label>
                    <select
                        v-model="activa"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Todos</option>
                        <option value="true">Activas</option>
                        <option value="false">Inactivas</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Contrato ID
                    </label>
                    <input
                        v-model="contratoId"
                        type="text"
                        placeholder="ID del contrato"
                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                        @keyup.enter="applyFilters"
                    />
                </div>
                
                <div class="md:col-span-4 flex items-end">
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
                                Tipo de Deducción
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Valor Cuota
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Cuotas
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Período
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
                        <tr v-for="deduccion in deducciones.data" :key="deduccion.id">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    {{ deduccion.contrato?.empleado?.primer_nombre }} {{ deduccion.contrato?.empleado?.primer_apellido }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ deduccion.contrato?.empleado?.num_doc }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ deduccion.tipo_deduccion?.nombre }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{ deduccion.tipo_deduccion?.codigo }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ formatCurrency(deduccion.valor_cuota) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="text-sm text-gray-900 mr-2">
                                        {{ deduccion.cuotas_pagadas }}/{{ deduccion.num_cuotas || '∞' }}
                                    </div>
                                    <div v-if="deduccion.num_cuotas" class="w-16">
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div 
                                                :class="`h-2 rounded-full ${getProgresoColor(getProgresoCuotas(deduccion.cuotas_pagadas, deduccion.num_cuotas))}`"
                                                :style="`width: ${getProgresoCuotas(deduccion.cuotas_pagadas, deduccion.num_cuotas)}%`"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                <div>{{ new Date(deduccion.fecha_inicio).toLocaleDateString('es-CO') }}</div>
                                <div v-if="deduccion.fecha_fin" class="text-gray-500">
                                    {{ new Date(deduccion.fecha_fin).toLocaleDateString('es-CO') }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(deduccion.activa)}`">
                                    {{ getEstadoLabel(deduccion.activa) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <Link :href="`/deducciones-empleado/${deduccion.id}`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Ver
                                </Link>
                                <Link :href="`/deducciones-empleado/${deduccion.id}/edit`" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                    Editar
                                </Link>
                                <button
                                    @click="actualizarCuotas(deduccion)"
                                    class="text-green-600 hover:text-green-900 mr-3"
                                    title="Actualizar cuotas pagadas"
                                >
                                    Cuotas
                                </button>
                                <button
                                    @click="confirmDelete(deduccion)"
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
                            <span class="font-medium">{{ deducciones.from || 0 }}</span>
                            a
                            <span class="font-medium">{{ deducciones.to || 0 }}</span>
                            de
                            <span class="font-medium">{{ deducciones.total }}</span>
                            resultados
                        </p>
                    </div>
                    <div>
                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                            <template v-for="link in deducciones.links" :key="link.label">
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
                Eliminar Deducción de Empleado
            </template>
            
            <template #content>
                ¿Está seguro que desea eliminar la deducción "{{ deduccionToDelete?.tipo_deduccion?.nombre }}" del empleado 
                "{{ deduccionToDelete?.contrato?.empleado?.primer_nombre }} {{ deduccionToDelete?.contrato?.empleado?.primer_apellido }}"? 
                Esta acción no se puede deshacer.
            </template>
            
            <template #footer>
                <SecondaryButton @click="confirmingDeletion = false">
                    Cancelar
                </SecondaryButton>
                
                <PrimaryButton
                    class="ml-3"
                    @click="deleteDeduccion"
                    :class="{ 'opacity-25': confirmingDeletion }"
                    :disabled="confirmingDeletion"
                >
                    Eliminar
                </PrimaryButton>
            </template>
        </ConfirmationModal>
    </div>
</template>
