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
  periodo: PeriodoNomina
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const cambiarEstado = (nuevoEstado: string) => {
  router.post(`/periodos-nomina/${props.periodo.id}/change-status`, { estado: nuevoEstado }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del período')
    }
  })
}

const eliminarPeriodo = () => {
  if (!confirm(`¿Está seguro de eliminar el período ${props.periodo.descripcion}?`)) {
    return
  }

  router.delete(`/periodos-nomina/${props.periodo.id}`, {
    onSuccess: () => {
      router.visit('/periodos-nomina')
    },
    onError: () => {
      alert('Error al eliminar el período')
    }
  })
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatearFechaCorta = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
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

const getProgresoColor = (porcentaje: number) => {
  if (porcentaje >= 100) return 'bg-green-600'
  if (porcentaje >= 75) return 'bg-blue-600'
  if (porcentaje >= 50) return 'bg-yellow-600'
  return 'bg-red-600'
}

const puedeCambiarEstado = (nuevoEstado: string) => {
  const estadoActual = props.periodo.estado
  switch (estadoActual) {
    case 'ABIERTO':
      return nuevoEstado === 'LIQUIDADO'
    case 'LIQUIDADO':
      return nuevoEstado === 'CERRADO'
    case 'CERRADO':
      return false
    default:
      return false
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
            <h1 class="text-2xl font-semibold text-gray-900">Detalles del Período de Nómina</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión del período de liquidación
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button
              v-if="periodo.estado === 'ABIERTO'"
              @click="cambiarEstado('LIQUIDADO')"
              class="inline-flex items-center px-4 py-2 border border-yellow-300 text-sm font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-6 6h6m-6-6h6"></path>
              </svg>
              Liquidar
            </button>
            <button
              v-if="periodo.estado === 'LIQUIDADO'"
              @click="cambiarEstado('CERRADO')"
              class="inline-flex items-center px-4 py-2 border border-green-300 text-sm font-medium rounded-md text-green-700 bg-green-50 hover:bg-green-100"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              Cerrar
            </button>
            <Link v-if="periodo.puede_editar" :href="`/periodos-nomina/${periodo.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarPeriodo"
              class="inline-flex items-center px-4 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-red-50 hover:bg-red-100"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
              Eliminar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Información Principal -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="p-6">
          <div class="flex items-center justify-between">
            <div>
              <h2 class="text-2xl font-bold text-gray-900">{{ periodo.descripcion }}</h2>
              <p class="text-sm text-gray-500 mt-1">ID: {{ periodo.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getTipoColor(periodo.tipo)
              ]">
                {{ periodo.tipo_nombre || periodo.tipo }}
              </span>
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getEstadoColor(periodo.estado)
              ]">
                {{ periodo.estado_nombre || periodo.estado }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="bg-white shadow rounded-lg">
        <div class="border-b border-gray-200">
          <nav class="flex -mb-px">
            <button
              @click="cambiarTab('general')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'general'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Información General
            </button>
            <button
              @click="cambiarTab('progreso')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'progreso'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Progreso
            </button>
            <button
              @click="cambiarTab('liquidaciones')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'liquidaciones'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Liquidaciones
            </button>
          </nav>
        </div>

        <!-- Tab Content -->
        <div class="p-6">
          <!-- Tab: Información General -->
          <div v-if="tabActiva === 'general'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Datos Básicos</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Descripción</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ periodo.descripcion }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ periodo.empresa?.razon_social }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Tipo de Período</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getTipoColor(periodo.tipo)
                      ]">
                        {{ periodo.tipo_nombre || periodo.tipo }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Estado</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getEstadoColor(periodo.estado)
                      ]">
                        {{ periodo.estado_nombre || periodo.estado }}
                      </span>
                    </dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Fechas del Período</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Fecha Inicio</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ formatearFecha(periodo.fecha_inicio) }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Fecha Fin</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ formatearFecha(periodo.fecha_fin) }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Duración</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ periodo.dias_periodo || 0 }} días</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ periodo.id.toString().padStart(6, '0') }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas del Período</h3>
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Liquidaciones</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ periodo.total_liquidaciones || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Novedades</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ periodo.total_novedades || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Días Transcurridos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ periodo.dias_transcurridos || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Días Restantes</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ periodo.dias_restantes || 0 }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Progreso -->
          <div v-else-if="tabActiva === 'progreso'" class="space-y-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
              <h3 class="text-lg font-medium text-blue-900 mb-4">Análisis de Progreso</h3>
              <div class="text-sm text-blue-700">
                <p>El período está {{ periodo.porcentaje_avance?.toFixed(1) || 0 }}% completado.</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                  <li v-if="periodo.esta_vencido">El período está vencido</li>
                  <li v-else-if="periodo.esta_proximo">El período está próximo a vencer</li>
                  <li v-else>El período está en desarrollo normal</li>
                </ul>
              </div>
            </div>

            <!-- Barra de Progreso -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
              <h4 class="text-md font-medium text-gray-900 mb-4">Progreso del Período</h4>
              <div class="space-y-4">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Progreso Total</span>
                    <span class="text-sm text-gray-500">{{ periodo.porcentaje_avance?.toFixed(1) || 0 }}%</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-4">
                    <div 
                      class="h-4 rounded-full transition-all duration-300" 
                      :class="getProgresoColor(periodo.porcentaje_avance || 0)"
                      :style="{ width: `${periodo.porcentaje_avance || 0}%` }"
                    ></div>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-6">
                  <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ periodo.dias_transcurridos || 0 }}</div>
                    <div class="text-sm text-gray-500">Días Transcurridos</div>
                  </div>
                  <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ periodo.dias_restantes || 0 }}</div>
                    <div class="text-sm text-gray-500">Días Restantes</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Liquidaciones -->
          <div v-else-if="tabActiva === 'liquidaciones'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Liquidaciones del Período</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ periodo.total_liquidaciones || 0 }} liquidaciones registradas para este período
            </p>
            <div class="mt-6">
              <Link :href="`/liquidaciones?periodo_nomina_id=${periodo.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Liquidaciones
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
