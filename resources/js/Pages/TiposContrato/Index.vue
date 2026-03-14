<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface TipoContrato {
  id: number
  codigo: string
  nombre: string
  aplica_prestaciones: boolean
  aplica_seguridad: boolean
  tipo?: string
  nombre_con_codigo?: string
  descripcion_completa?: string
  total_contratos?: number
  total_contratos_activos?: number
  porcentaje_uso?: number
  es_laboral?: boolean
}

interface Props {
  tiposContrato: {
    data: TipoContrato[]
    links: Array<{ url: string | null; label: string; active: boolean }>
    meta: {
      current_page: number
      last_page: number
      per_page: number
      total: number
      from?: number
      to?: number
    }
  }
  filters: {
    search?: string
    aplica_prestaciones?: string
    aplica_seguridad?: string
    tipo?: string
    con_contratos?: string
    ordenar_por?: string
    direccion?: string
  }
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const aplicaPrestaciones = ref(props.filters.aplica_prestaciones || '')
const aplicaSeguridad = ref(props.filters.aplica_seguridad || '')
const tipo = ref(props.filters.tipo || '')
const conContratos = ref(props.filters.con_contratos || '')
const ordenarPor = ref(props.filters.ordenar_por || 'nombre')
const direccion = ref(props.filters.direccion || 'asc')

const aplicarFiltros = () => {
  router.get('/tipos-contrato', {
    search: search.value,
    aplica_prestaciones: aplicaPrestaciones.value,
    aplica_seguridad: aplicaSeguridad.value,
    tipo: tipo.value,
    con_contratos: conContratos.value,
    ordenar_por: ordenarPor.value,
    direccion: direccion.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  aplicaPrestaciones.value = ''
  aplicaSeguridad.value = ''
  tipo.value = ''
  conContratos.value = ''
  ordenarPor.value = 'nombre'
  direccion.value = 'asc'
  aplicarFiltros()
}

const eliminarTipoContrato = (tipo: TipoContrato) => {
  if (!confirm(`¿Está seguro de eliminar el tipo de contrato ${tipo.nombre}?`)) {
    return
  }

  router.delete(`/tipos-contrato/${tipo.id}`, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al eliminar el tipo de contrato')
    }
  })
}

const crearPorDefecto = () => {
  router.post('/tipos-contrato/create-defaults', {}, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al crear tipos por defecto')
    }
  })
}

const getTipoColor = (tipo: TipoContrato) => {
  if (tipo.codigo === 'PREST') return 'bg-gray-100 text-gray-800'
  if (tipo.codigo === 'INDEF') return 'bg-blue-100 text-blue-800'
  if (tipo.codigo === 'FIJO') return 'bg-green-100 text-green-800'
  if (tipo.codigo === 'PRACT') return 'bg-yellow-100 text-yellow-800'
  if (tipo.codigo === 'APREN') return 'bg-purple-100 text-purple-800'
  return 'bg-gray-100 text-gray-800'
}

const getTipoIcon = (tipo: TipoContrato) => {
  switch (tipo.codigo) {
    case 'PREST': return 'document-text'
    case 'INDEF': return 'infinity'
    case 'FIJO': return 'calendar'
    case 'PRACT': return 'academic-cap'
    case 'APREN': return 'book-open'
    default: return 'briefcase'
  }
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tipos de Contrato</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de tipos de contrato y configuraciones laborales
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button @click="crearPorDefecto" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
              </svg>
              Crear por Defecto
            </button>
            <Link href="/tipos-contrato/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
              </svg>
              Nuevo Tipo
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Filtros -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Búsqueda
              </label>
              <input
                v-model="search"
                type="text"
                placeholder="Buscar por código o nombre..."
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @keyup.enter="aplicarFiltros"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Prestaciones
              </label>
              <select
                v-model="aplicaPrestaciones"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="1">Con Prestaciones</option>
                <option value="0">Sin Prestaciones</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Seguridad Social
              </label>
              <select
                v-model="aplicaSeguridad"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="1">Con Seguridad</option>
                <option value="0">Sin Seguridad</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Tipo
              </label>
              <select
                v-model="tipo"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="laboral">Laboral</option>
                <option value="no_laboral">No Laboral</option>
                <option value="prestacion_servicios">Prestación de Servicios</option>
                <option value="termino_indefinido">Término Indefinido</option>
                <option value="termino_fijo">Término Fijo</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Con Contratos
              </label>
              <select
                v-model="conContratos"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="1">Con Contratos</option>
                <option value="0">Sin Contratos</option>
              </select>
            </div>
            
            <div class="flex items-end space-x-2">
              <button @click="aplicarFiltros" class="flex-1 inline-flex items-center px-3 py-2 border border-gray-300 text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                Buscar
              </button>
              <button @click="limpiarFiltros" class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Lista de Tipos de Contrato -->
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Tipo de Contrato
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Prestaciones
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Seguridad Social
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Contratos
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Uso
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Acciones
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="tipo in tiposContrato.data" :key="tipo.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.707.293H19a2 2 0 012-2v-5a1 1 0 00-1-1h-5.586a1 1 0 00-.707.293l-5.414 5.414a1 1 0 01-.707-.293z"></path>
                    </svg>
                    <div>
                      <div class="text-sm font-medium text-gray-900">
                        {{ tipo.nombre }}
                      </div>
                      <div class="text-sm text-gray-500">
                        {{ tipo.codigo }}
                        <span v-if="tipo.descripcion_completa" class="ml-2">
                          {{ tipo.descripcion_completa }}
                        </span>
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    tipo.aplica_prestaciones ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ tipo.aplica_prestaciones ? 'Sí' : 'No' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    tipo.aplica_seguridad ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ tipo.aplica_seguridad ? 'Sí' : 'No' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ tipo.total_contratos || 0 }}
                  </div>
                  <div v-if="tipo.total_contratos_activos" class="text-xs text-gray-500">
                    {{ tipo.total_contratos_activos }} activos
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-1">
                      <div class="text-sm text-gray-900">
                        {{ tipo.porcentaje_uso?.toFixed(1) || 0 }}%
                      </div>
                    </div>
                    <div class="w-16 bg-gray-200 rounded-full h-2 ml-2">
                      <div 
                        class="bg-blue-600 h-2 rounded-full" 
                        :style="{ width: `${tipo.porcentaje_uso || 0}%` }"
                      ></div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/tipos-contrato/${tipo.id}`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/tipos-contrato/${tipo.id}/edit`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      @click="eliminarTipoContrato(tipo)"
                      class="text-red-600 hover:text-red-800"
                      :disabled="tipo.total_contratos && tipo.total_contratos > 0"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <!-- Paginación -->
        <div class="px-6 py-4 border-t border-gray-200">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Mostrando {{ tiposContrato.meta.from || 0 }} a {{ tiposContrato.meta.to || 0 }} de {{ tiposContrato.meta.total }} resultados
            </div>
            <div class="flex space-x-2">
              <template v-for="link in tiposContrato.links" :key="link.label">
                <Link 
                  v-if="link.url" 
                  :href="link.url"
                  :class="[
                    'px-3 py-1 text-sm rounded',
                    link.active ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50'
                  ]"
                  v-html="link.label"
                />
                <span 
                  v-else
                  class="px-3 py-1 text-sm rounded bg-white text-gray-400 border border-gray-300"
                  v-html="link.label"
                />
              </template>
            </div>
          </div>
        </div>
      </div>

      <!-- Estadísticas -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-6">
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.707.293H19a2 2 0 012-2v-5a1 1 0 00-1-1h-5.586a1 1 0 00-.707.293l-5.414 5.414a1 1 0 01-.707-.293z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Tipos</p>
              <p class="text-2xl font-semibold text-gray-900">{{ tiposContrato.meta.total }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Laborales</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ tiposContrato.data.filter(t => t.es_laboral).length }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Contratos</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ tiposContrato.data.reduce((sum, t) => sum + (t.total_contratos || 0), 0) }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Con Prestaciones</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ tiposContrato.data.filter(t => t.aplica_prestaciones).length }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
