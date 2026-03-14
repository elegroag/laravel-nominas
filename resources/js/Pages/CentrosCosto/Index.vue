<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface CentroCosto {
  id: number
  codigo: string
  nombre: string
  empresa_id: number
  padre_id?: number
  activo: boolean
  nivel: number
  ruta_completa_con_codigo?: string
  total_empleados?: number
  total_hijos_directos?: number
  total_hijos_recursivo?: number
  empresa?: {
    id: number
    razon_social: string
  }
  padre?: {
    id: number
    nombre: string
    codigo: string
  }
}

interface Props {
  centrosCosto: {
    data: CentroCosto[]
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
    empresa_id?: string
    activo?: string
    padre_id?: string
  }
  empresas: Array<{ id: number; razon_social: string }>
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const empresaId = ref(props.filters.empresa_id || '')
const activo = ref(props.filters.activo || '')
const padreId = ref(props.filters.padre_id || '')

const aplicarFiltros = () => {
  router.get('/centros-costo', {
    search: search.value,
    empresa_id: empresaId.value,
    activo: activo.value,
    padre_id: padreId.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  empresaId.value = ''
  activo.value = ''
  padreId.value = ''
  aplicarFiltros()
}

const toggleStatus = (centro: CentroCosto) => {
  const action = centro.activo ? 'deactivate' : 'activate'
  
  router.post(`/centros-costo/${centro.id}/toggle-status`, { action }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del centro de costo')
    }
  })
}

const eliminarCentroCosto = (centro: CentroCosto) => {
  if (!confirm(`¿Está seguro de eliminar el centro de costo ${centro.nombre}?`)) {
    return
  }

  router.delete(`/centros-costo/${centro.id}`, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al eliminar el centro de costo')
    }
  })
}

const getNivelIndentacion = (nivel: number) => {
  return nivel * 24
}

const getNivelColor = (nivel: number) => {
  const colors = ['text-gray-900', 'text-blue-700', 'text-green-700', 'text-purple-700', 'text-orange-700']
  return colors[Math.min(nivel, colors.length - 1)]
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Centros de Costo</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de estructura organizacional jerárquica
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <Link :href="`/centros-costo/create?empresa_id=${empresaId}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700" :class="{ 'opacity-50 cursor-not-allowed': !empresaId }" :disabled="!empresaId">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
              </svg>
              Nuevo Centro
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
          <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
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
                Empresa
              </label>
              <select
                v-model="empresaId"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todas</option>
                <option v-for="empresa in empresas" :key="empresa.id" :value="empresa.id">
                  {{ empresa.razon_social }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Estado
              </label>
              <select
                v-model="activo"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="1">Activo</option>
                <option value="0">Inactivo</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Centro Padre
              </label>
              <select
                v-model="padreId"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="null">Raíz (sin padre)</option>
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

      <!-- Lista de Centros de Costo -->
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Centro de Costo
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empresa
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Nivel
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empleados
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Estado
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Acciones
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr 
                v-for="centro in centrosCosto.data" 
                :key="centro.id" 
                class="hover:bg-gray-50"
                :style="{ paddingLeft: `${getNivelIndentacion(centro.nivel || 0)}px` }"
              >
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="flex items-center">
                      <svg 
                        v-if="centro.nivel > 0" 
                        class="w-4 h-4 text-gray-400 mr-2" 
                        fill="none" 
                        stroke="currentColor" 
                        viewBox="0 0 24 24"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                      </svg>
                      <div>
                        <div class="text-sm font-medium text-gray-900" :class="getNivelColor(centro.nivel || 0)">
                          {{ centro.nombre }}
                        </div>
                        <div class="text-sm text-gray-500">
                          {{ centro.codigo }}
                          <span v-if="centro.ruta_completa_con_codigo" class="ml-2">
                            {{ centro.ruta_completa_con_codigo }}
                          </span>
                        </div>
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ centro.empresa?.razon_social }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <span :class="[
                      'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                      centro.nivel === 0 ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'
                    ]">
                      Nivel {{ centro.nivel || 0 }}
                    </span>
                    <span v-if="centro.padre" class="ml-2 text-xs text-gray-500">
                      Hijo de: {{ centro.padre.nombre }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ centro.total_empleados || 0 }}
                  </div>
                  <div v-if="centro.total_hijos_directos" class="text-xs text-gray-500">
                    {{ centro.total_hijos_directos }} hijos directos
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    centro.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ centro.activo ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/centros-costo/${centro.id}`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/centros-costo/${centro.id}/edit`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      @click="toggleStatus(centro)"
                      :class="[
                        'text-gray-400 hover:text-gray-600',
                        centro.activo ? 'text-yellow-600' : 'text-green-600'
                      ]"
                    >
                      <svg v-if="centro.activo" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                      <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </button>
                    <button
                      @click="eliminarCentroCosto(centro)"
                      class="text-red-600 hover:text-red-800"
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
              Mostrando {{ centrosCosto.meta.from || 0 }} a {{ centrosCosto.meta.to || 0 }} de {{ centrosCosto.meta.total }} resultados
            </div>
            <div class="flex space-x-2">
              <template v-for="link in centrosCosto.links" :key="link.label">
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Centros</p>
              <p class="text-2xl font-semibold text-gray-900">{{ centrosCosto.meta.total }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Activos</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ centrosCosto.data.filter(c => c.activo).length }}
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
              <p class="text-sm font-medium text-gray-600">Total Empleados</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ centrosCosto.data.reduce((sum, c) => sum + (c.total_empleados || 0), 0) }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Empresas</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ [...new Set(centrosCosto.data.map(c => c.empresa_id))].length }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
