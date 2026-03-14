<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface ConceptoEmpresa {
  id: number
  concepto_id: number
  empresa_id: number
  formula?: string
  valor_fijo?: number
  activo: boolean
  concepto: {
    id: number
    codigo: string
    nombre: string
    naturaleza: string
    naturaleza_texto?: string
  }
  empresa: {
    id: number
    razon_social: string
    nit: string
  }
  valor_formateado?: string
  tipo_calculo?: string
  nombre_completo?: string
}

interface Props {
  conceptosEmpresa: {
    data: ConceptoEmpresa[]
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
    concepto_id?: string
    empresa_id?: string
    tipo_calculo?: string
    activo?: string
  }
  conceptos: Array<{ id: number; codigo: string; nombre: string; naturaleza: string }>
  empresas: Array<{ id: number; razon_social: string; nit: string }>
  estadisticas: {
    total_configuraciones: number
    configuraciones_activas: number
    con_valor_fijo: number
    con_formula: number
    empresas_con_config: number
    conceptos_configurados: number
  }
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const conceptoId = ref(props.filters.concepto_id || '')
const empresaId = ref(props.filters.empresa_id || '')
const tipoCalculo = ref(props.filters.tipo_calculo || '')
const activo = ref(props.filters.activo || '')

const aplicarFiltros = () => {
  router.get('/conceptos-empresa', {
    search: search.value,
    concepto_id: conceptoId.value,
    empresa_id: empresaId.value,
    tipo_calculo: tipoCalculo.value,
    activo: activo.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  conceptoId.value = ''
  empresaId.value = ''
  tipoCalculo.value = ''
  activo.value = ''
  aplicarFiltros()
}

const toggleEstado = (conceptoEmpresa: ConceptoEmpresa) => {
  if (confirm(`¿Está seguro de cambiar el estado de la configuración para ${conceptoEmpresa.empresa.razon_social}?`)) {
    router.post(`/conceptos-empresa/${conceptoEmpresa.id}/toggle-status`, {}, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarConfiguracion = (conceptoEmpresa: ConceptoEmpresa) => {
  if (confirm(`¿Está seguro de eliminar la configuración para ${conceptoEmpresa.empresa.razon_social}?`)) {
    router.delete(`/conceptos-empresa/${conceptoEmpresa.id}`, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const getNaturalezaColor = (naturaleza: string) => {
  return naturaleza === 'DEVENGADO' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
}

const getEstadoColor = (activo: boolean) => {
  return activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
}

const getTipoCalculoColor = (tipoCalculo: string) => {
  return tipoCalculo === 'Valor fijo' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800'
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 2
  }).format(valor)
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Configuraciones por Empresa</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de conceptos específicos por empresa
            </p>
          </div>
          <Link href="/conceptos-empresa/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Nueva Configuración
          </Link>
        </div>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Total Configuraciones</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.total_configuraciones }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Configuraciones Activas</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.configuraciones_activas }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Con Valor Fijo</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.con_valor_fijo }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Con Fórmula</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.con_formula }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Empresas con Config</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.empresas_con_config }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Conceptos Configurados</dt>
                  <dd class="text-lg font-medium text-gray-900">{{ estadisticas.conceptos_configurados }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
            <input
              v-model="search"
              type="text"
              placeholder="Concepto, empresa..."
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @keyup.enter="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Concepto</label>
            <select
              v-model="conceptoId"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option v-for="concepto in conceptos" :key="concepto.id" :value="concepto.id">
                {{ concepto.codigo }} - {{ concepto.nombre }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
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
            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo de Cálculo</label>
            <select
              v-model="tipoCalculo"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option value="valor_fijo">Valor Fijo</option>
              <option value="formula">Fórmula</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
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
        </div>

        <div class="mt-4 flex justify-between">
          <button
            @click="aplicarFiltros"
            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
          >
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
            </svg>
            Aplicar Filtros
          </button>
          
          <button
            @click="limpiarFiltros"
            class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
          >
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Limpiar Filtros
          </button>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white shadow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empresa</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Concepto</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo de Cálculo</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="config in conceptosEmpresa.data" :key="config.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900">{{ config.empresa.razon_social }}</div>
                  <div class="text-xs text-gray-500">{{ config.empresa.nit }}</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm font-medium text-gray-900">{{ config.concepto.nombre }}</div>
                  <div class="flex items-center mt-1">
                    <span :class="getNaturalezaColor(config.concepto.naturaleza)" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium">
                      {{ config.concepto.naturaleza_texto }}
                    </span>
                    <span class="ml-2 text-xs text-gray-500">{{ config.concepto.codigo }}</span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getTipoCalculoColor(config.tipo_calculo)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                    {{ config.tipo_calculo }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                  <div v-if="config.valor_fijo" class="font-medium">
                    {{ config.valor_formateado }}
                  </div>
                  <div v-else-if="config.formula" class="font-mono text-xs bg-gray-100 px-2 py-1 rounded">
                    {{ config.formula.substring(0, 20) }}{{ config.formula.length > 20 ? '...' : '' }}
                  </div>
                  <div v-else class="text-gray-400">Sin valor</div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="getEstadoColor(config.activo)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    {{ config.activo ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/conceptos-empresa/${config.id}`" class="text-blue-600 hover:text-blue-900">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/conceptos-empresa/${config.id}/edit`" class="text-indigo-600 hover:text-indigo-900">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button @click="toggleEstado(config)" class="text-yellow-600 hover:text-yellow-900">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                      </svg>
                    </button>
                    <button @click="eliminarConfiguracion(config)" class="text-red-600 hover:text-red-900">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="mt-4">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Mostrando <span class="font-medium">{{ conceptosEmpresa.meta.from || 0 }}</span> a 
              <span class="font-medium">{{ conceptosEmpresa.meta.to || 0 }}</span> de 
              <span class="font-medium">{{ conceptosEmpresa.meta.total }}</span> resultados
            </div>
            <div class="flex items-center space-x-2">
              <Link 
                v-for="link in conceptosEmpresa.links" 
                :key="link.label"
                :href="link.url || '#'"
                :class="[
                  'px-3 py-1 text-sm rounded-md',
                  link.active 
                    ? 'bg-blue-600 text-white' 
                    : link.url 
                      ? 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'
                      : 'bg-gray-100 text-gray-400 cursor-not-allowed'
                ]"
                v-html="link.label"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
