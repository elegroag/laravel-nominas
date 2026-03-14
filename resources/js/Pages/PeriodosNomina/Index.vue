<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface PeriodoNomina {
  id: number
  empresa_id: number
  tipo: string
  estado: string
  fecha_inicio: string
  fecha_fin: string
  tipo_nombre?: string
  estado_nombre?: string
  descripcion?: string
  descripcion_completa?: string
  dias_periodo?: number
  dias_transcurridos?: number
  dias_restantes?: number
  porcentaje_avance?: number
  total_liquidaciones?: number
  total_novedades?: number
  esta_vencido?: boolean
  esta_proximo?: boolean
  puede_editar?: boolean
  empresa?: {
    id: number
    razon_social: string
  }
}

interface Props {
  periodos: {
    data: PeriodoNomina[]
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
    empresa_id?: string
    tipo?: string
    estado?: string
    anio?: string
    mes?: string
    fecha_inicio?: string
    fecha_fin?: string
    con_liquidaciones?: string
    con_novedades?: string
    ordenar_por?: string
    direccion?: string
  }
  empresas: Array<{ id: number; razon_social: string }>
  tipos: Array<{ value: string; label: string }>
  estados: Array<{ value: string; label: string }>
  anios: Array<{ value: number; label: string }>
}

const props = defineProps<Props>()

const empresaId = ref(props.filters.empresa_id || '')
const tipo = ref(props.filters.tipo || '')
const estado = ref(props.filters.estado || '')
const anio = ref(props.filters.anio || '')
const mes = ref(props.filters.mes || '')
const fechaInicio = ref(props.filters.fecha_inicio || '')
const fechaFin = ref(props.filters.fecha_fin || '')
const conLiquidaciones = ref(props.filters.con_liquidaciones || '')
const conNovedades = ref(props.filters.con_novedades || '')
const ordenarPor = ref(props.filters.ordenar_por || 'fecha_inicio')
const direccion = ref(props.filters.direccion || 'desc')

const aplicarFiltros = () => {
  router.get('/periodos-nomina', {
    empresa_id: empresaId.value,
    tipo: tipo.value,
    estado: estado.value,
    anio: anio.value,
    mes: mes.value,
    fecha_inicio: fechaInicio.value,
    fecha_fin: fechaFin.value,
    con_liquidaciones: conLiquidaciones.value,
    con_novedades: conNovedades.value,
    ordenar_por: ordenarPor.value,
    direccion: direccion.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  empresaId.value = ''
  tipo.value = ''
  estado.value = ''
  anio.value = ''
  mes.value = ''
  fechaInicio.value = ''
  fechaFin.value = ''
  conLiquidaciones.value = ''
  conNovedades.value = ''
  ordenarPor.value = 'fecha_inicio'
  direccion.value = 'desc'
  aplicarFiltros()
}

const cambiarEstado = (periodo: PeriodoNomina, nuevoEstado: string) => {
  router.post(`/periodos-nomina/${periodo.id}/change-status`, { estado: nuevoEstado }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del período')
    }
  })
}

const eliminarPeriodo = (periodo: PeriodoNomina) => {
  if (!confirm(`¿Está seguro de eliminar el período ${periodo.descripcion}?`)) {
    return
  }

  router.delete(`/periodos-nomina/${periodo.id}`, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al eliminar el período')
    }
  })
}

const crearAnuales = () => {
  if (!empresaId.value) {
    alert('Seleccione una empresa primero.')
    return
  }

  const anioActual = new Date().getFullYear()
  
  router.post('/periodos-nomina/create-annual', { 
    empresa_id: empresaId.value, 
    anio: anioActual 
  }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al crear períodos anuales')
    }
  })
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'ABIERTO': return 'bg-green-100 text-green-800'
    case 'LIQUIDADO': return 'bg-yellow-100 text-yellow-800'
    case 'CERRADO': return 'bg-gray-100 text-gray-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getTipoColor = (tipo: string) => {
  switch (tipo) {
    case 'MENSUAL': return 'bg-blue-100 text-blue-800'
    case 'QUINCENAL': return 'bg-purple-100 text-purple-800'
    case 'SEMANAL': return 'bg-green-100 text-green-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getTipoIcon = (tipo: string) => {
  switch (tipo) {
    case 'MENSUAL': return 'calendar'
    case 'QUINCENAL': return 'calendar-days'
    case 'SEMANAL': return 'calendar-week'
    default: return 'calendar'
  }
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const getProgresoColor = (porcentaje: number) => {
  if (porcentaje >= 100) return 'bg-green-600'
  if (porcentaje >= 75) return 'bg-blue-600'
  if (porcentaje >= 50) return 'bg-yellow-600'
  return 'bg-red-600'
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Períodos de Nómina</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de períodos y ciclos de liquidación
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button @click="crearAnuales" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50" :disabled="!empresaId">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v18m0 0l-3-3m0 0l3-3m-3 3h18"></path>
              </svg>
              Crear Anuales
            </button>
            <Link :href="`/periodos-nomina/create?empresa_id=${empresaId}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700" :disabled="!empresaId">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
              </svg>
              Nuevo Período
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
                Tipo
              </label>
              <select
                v-model="tipo"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option v-for="tip in tipos" :key="tip.value" :value="tip.value">
                  {{ tip.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Estado
              </label>
              <select
                v-model="estado"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option v-for="est in estados" :key="est.value" :value="est.value">
                  {{ est.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Año
              </label>
              <select
                v-model="anio"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option v-for="a in anios" :key="a.value" :value="a.value">
                  {{ a.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Mes
              </label>
              <select
                v-model="mes"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option value="1">Enero</option>
                <option value="2">Febrero</option>
                <option value="3">Marzo</option>
                <option value="4">Abril</option>
                <option value="5">Mayo</option>
                <option value="6">Junio</option>
                <option value="7">Julio</option>
                <option value="8">Agosto</option>
                <option value="9">Septiembre</option>
                <option value="10">Octubre</option>
                <option value="11">Noviembre</option>
                <option value="12">Diciembre</option>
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

      <!-- Lista de Períodos -->
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Período
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empresa
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Tipo
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Progreso
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Liquidaciones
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
              <tr v-for="periodo in periodos.data" :key="periodo.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="text-sm font-medium text-gray-900">
                      {{ periodo.descripcion }}
                    </div>
                    <div class="text-sm text-gray-500">
                      {{ formatearFecha(periodo.fecha_inicio) }} - {{ formatearFecha(periodo.fecha_fin) }}
                      <span v-if="periodo.dias_periodo" class="ml-2">
                        ({{ periodo.dias_periodo }} días)
                      </span>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ periodo.empresa?.razon_social }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
                    </svg>
                    <span :class="[
                      'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                      getTipoColor(periodo.tipo)
                    ]">
                      {{ periodo.tipo_nombre || periodo.tipo }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="w-full">
                    <div class="flex items-center justify-between mb-1">
                      <span class="text-sm text-gray-900">
                        {{ periodo.porcentaje_avance?.toFixed(1) || 0 }}%
                      </span>
                      <span class="text-xs text-gray-500">
                        {{ periodo.dias_transcurridos || 0 }}/{{ periodo.dias_periodo || 0 }}
                      </span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                      <div 
                        class="h-2 rounded-full transition-all duration-300" 
                        :class="getProgresoColor(periodo.porcentaje_avance || 0)"
                        :style="{ width: `${periodo.porcentaje_avance || 0}%` }"
                      ></div>
                    </div>
                    <div v-if="periodo.esta_vencido" class="text-xs text-red-600 mt-1">
                      Vencido
                    </div>
                    <div v-else-if="periodo.esta_proximo" class="text-xs text-yellow-600 mt-1">
                      Próximo a vencer
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ periodo.total_liquidaciones || 0 }}
                  </div>
                  <div v-if="periodo.total_novedades" class="text-xs text-gray-500">
                    {{ periodo.total_novedades }} novedades
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    getEstadoColor(periodo.estado)
                  ]">
                    {{ periodo.estado_nombre || periodo.estado }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/periodos-nomina/${periodo.id}`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link v-if="periodo.puede_editar" :href="`/periodos-nomina/${periodo.id}/edit`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      v-if="periodo.estado === 'ABIERTO'"
                      @click="cambiarEstado(periodo, 'LIQUIDADO')"
                      class="text-yellow-600 hover:text-yellow-800"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-6 6h6m-6-6h6"></path>
                      </svg>
                    </button>
                    <button
                      v-if="periodo.estado === 'LIQUIDADO'"
                      @click="cambiarEstado(periodo, 'CERRADO')"
                      class="text-green-600 hover:text-green-800"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </button>
                    <button
                      @click="eliminarPeriodo(periodo)"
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
              Mostrando {{ periodos.meta.from || 0 }} a {{ periodos.meta.to || 0 }} de {{ periodos.meta.total }} resultados
            </div>
            <div class="flex space-x-2">
              <template v-for="link in periodos.links" :key="link.label">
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Períodos</p>
              <p class="text-2xl font-semibold text-gray-900">{{ periodos.meta.total }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Abiertos</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ periodos.data.filter(p => p.estado === 'ABIERTO').length }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-6 6h6m-6-6h6"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Liquidados</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ periodos.data.filter(p => p.estado === 'LIQUIDADO').length }}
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
              <p class="text-sm font-medium text-gray-600">Cerrados</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ periodos.data.filter(p => p.estado === 'CERRADO').length }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
