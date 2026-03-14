<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface TablaParametro {
  id: number
  clave: string
  valor: number
  vigencia_ini: string
  vigencia_fin?: string
  descripcion?: string
  valor_formateado?: string
  valor_moneda?: string
  vigencia_texto?: string
  vigencia_corta?: string
  estado_vigencia?: string
  tipo_parametro?: string
  esta_vigente?: boolean
  dias_vigencia?: number
  dias_restantes?: number
}

interface Props {
  parametros: {
    data: TablaParametro[]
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
    clave?: string
    estado_vigencia?: string
    fecha_consulta?: string
    vigencia_ini?: string
    vigencia_fin?: string
    sin_vigencia_fin?: string
    ordenar_por?: string
    direccion?: string
  }
  claves: Array<{ value: string; label: string }>
  estados_vigencia: Array<{ value: string; label: string }>
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const clave = ref(props.filters.clave || '')
const estadoVigencia = ref(props.filters.estado_vigencia || '')
const fechaConsulta = ref(props.filters.fecha_consulta || '')
const vigenciaIni = ref(props.filters.vigencia_ini || '')
const vigenciaFin = ref(props.filters.vigencia_fin || '')
const sinVigenciaFin = ref(props.filters.sin_vigencia_fin || '')
const ordenarPor = ref(props.filters.ordenar_por || 'vigencia_ini')
const direccion = ref(props.filters.direccion || 'desc')

const aplicarFiltros = () => {
  router.get('/tabla-parametros', {
    search: search.value,
    clave: clave.value,
    estado_vigencia: estadoVigencia.value,
    fecha_consulta: fechaConsulta.value,
    vigencia_ini: vigenciaIni.value,
    vigencia_fin: vigenciaFin.value,
    sin_vigencia_fin: sinVigenciaFin.value,
    ordenar_por: ordenarPor.value,
    direccion: direccion.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  clave.value = ''
  estadoVigencia.value = ''
  fechaConsulta.value = ''
  vigenciaIni.value = ''
  vigenciaFin.value = ''
  sinVigenciaFin.value = ''
  ordenarPor.value = 'vigencia_ini'
  direccion.value = 'desc'
  aplicarFiltros()
}

const eliminarParametro = (parametro: TablaParametro) => {
  if (!confirm(`¿Está seguro de eliminar el parámetro ${parametro.tipo_parametro}?`)) {
    return
  }

  router.delete(`/tabla-parametros/${parametro.id}`, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al eliminar el parámetro')
    }
  })
}

const crearPorDefecto = () => {
  router.post('/tabla-parametros/create-defaults', {}, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al crear parámetros por defecto')
    }
  })
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'Vigente': return 'bg-green-100 text-green-800'
    case 'Futuro': return 'bg-blue-100 text-blue-800'
    case 'Vencido': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getClaveColor = (clave: string) => {
  if (clave === 'SMMLV') return 'bg-purple-100 text-purple-800'
  if (clave === 'UVT') return 'bg-indigo-100 text-indigo-800'
  if (clave === 'AUX_TRANSPORTE') return 'bg-yellow-100 text-yellow-800'
  if (clave.includes('TASA_')) return 'bg-green-100 text-green-800'
  return 'bg-gray-100 text-gray-800'
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Tabla de Parámetros</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de parámetros globales y vigencias del sistema
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button @click="crearPorDefecto" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"></path>
              </svg>
              Crear por Defecto
            </button>
            <Link href="/tabla-parametros/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
              </svg>
              Nuevo Parámetro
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
                placeholder="Buscar por clave o descripción..."
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @keyup.enter="aplicarFiltros"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Clave
              </label>
              <select
                v-model="clave"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todas</option>
                <option v-for="cl in claves" :key="cl.value" :value="cl.value">
                  {{ cl.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Estado Vigencia
              </label>
              <select
                v-model="estadoVigencia"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option v-for="estado in estados_vigencia" :key="estado.value" :value="estado.value">
                  {{ estado.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Fecha Consulta
              </label>
              <input
                v-model="fechaConsulta"
                type="date"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Vigencia Inicio
              </label>
              <input
                v-model="vigenciaIni"
                type="date"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              />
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

      <!-- Lista de Parámetros -->
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Parámetro
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Valor
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Vigencia
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Estado
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Días
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Acciones
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="parametro in parametros.data" :key="parametro.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="flex items-center">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                        getClaveColor(parametro.clave)
                      ]">
                        {{ parametro.clave }}
                      </span>
                      <div>
                        <div class="text-sm font-medium text-gray-900">
                          {{ parametro.tipo_parametro }}
                        </div>
                        <div class="text-sm text-gray-500" v-if="parametro.descripcion">
                          {{ parametro.descripcion }}
                        </div>
                      </div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ parametro.valor_moneda }}
                  </div>
                  <div class="text-xs text-gray-500">
                    {{ parametro.valor_formateado }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ parametro.vigencia_corta }}
                  </div>
                  <div class="text-xs text-gray-500">
                    {{ parametro.vigencia_texto }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    getEstadoColor(parametro.estado_vigencia || '')
                  ]">
                    {{ parametro.estado_vigencia }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ parametro.dias_vigencia || 0 }}
                  </div>
                  <div class="text-xs text-gray-500" v-if="parametro.dias_restantes !== null">
                    {{ parametro.dias_restantes }} restantes
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/tabla-parametros/${parametro.id}`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/tabla-parametros/${parametro.id}/edit`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      @click="eliminarParametro(parametro)"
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
              Mostrando {{ parametros.meta.from || 0 }} a {{ parametros.meta.to || 0 }} de {{ parametros.meta.total }} resultados
            </div>
            <div class="flex space-x-2">
              <template v-for="link in parametros.links" :key="link.label">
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Parámetros</p>
              <p class="text-2xl font-semibold text-gray-900">{{ parametros.meta.total }}</p>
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
              <p class="text-sm font-medium text-gray-600">Vigentes</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ parametros.data.filter(p => p.estado_vigencia === 'Vigente').length }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Futuros</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ parametros.data.filter(p => p.estado_vigencia === 'Futuro').length }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Vencidos</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ parametros.data.filter(p => p.estado_vigencia === 'Vencido').length }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
