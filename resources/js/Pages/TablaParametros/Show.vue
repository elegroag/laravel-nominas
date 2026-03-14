<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface TablaParametro {
  id: number
  clave: string
  valor: number
  vigencia_ini: string
  vigencia_fin: string
  descripcion?: string
  estado_vigencia?: string
  dias_vigencia?: number
  dias_transcurridos?: number
  dias_restantes?: number
  esta_vigente?: boolean
  esta_vencido?: boolean
  esta_futuro?: boolean
}

interface Props {
  parametro: TablaParametro
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const eliminarParametro = () => {
  if (!confirm(`¿Está seguro de eliminar el parámetro ${props.parametro.clave}?`)) {
    return
  }

  router.delete(`/tabla-parametros/${props.parametro.id}`, {
    onSuccess: () => {
      router.visit('/tabla-parametros')
    },
    onError: () => {
      alert('Error al eliminar el parámetro')
    }
  })
}

const formatearValor = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(valor)
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'vigente': return 'bg-green-100 text-green-800'
    case 'futuro': return 'bg-blue-100 text-blue-800'
    case 'vencido': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getEstadoIcon = (estado: string) => {
  switch (estado) {
    case 'vigente': return 'check-circle'
    case 'futuro': return 'clock'
    case 'vencido': return 'x-circle'
    default: return 'question-circle'
  }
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
            <h1 class="text-2xl font-semibold text-gray-900">Detalles del Parámetro</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión del parámetro del sistema
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <Link :href="`/tabla-parametros/${parametro.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarParametro"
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
              <h2 class="text-2xl font-bold text-gray-900">{{ parametro.clave }}</h2>
              <p class="text-sm text-gray-500 mt-1">ID: {{ parametro.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getEstadoColor(parametro.estado_vigencia || 'desconocido')
              ]">
                {{ parametro.estado_vigencia?.toUpperCase() || 'DESCONOCIDO' }}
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
              @click="cambiarTab('vigencia')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'vigencia'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Vigencia
            </button>
            <button
              @click="cambiarTab('historial')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'historial'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Historial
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
                    <dt class="text-sm font-medium text-gray-500">Clave</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ parametro.clave }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Valor</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ formatearValor(parametro.valor) }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Estado de Vigencia</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getEstadoColor(parametro.estado_vigencia || 'desconocido')
                      ]">
                        {{ parametro.estado_vigencia?.toUpperCase() || 'DESCONOCIDO' }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ parametro.id.toString().padStart(6, '0') }}</dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Descripción</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Descripción</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                      {{ parametro.descripcion || 'Sin descripción' }}
                    </dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas del Parámetro</h3>
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Valor</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ formatearValor(parametro.valor) }}</p>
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
                      <p class="text-sm font-medium text-gray-600">Duración Total</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ parametro.dias_vigencia || 0 }} días</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Días Transcurridos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ parametro.dias_transcurridos || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Días Restantes</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ parametro.dias_restantes || 0 }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Vigencia -->
          <div v-else-if="tabActiva === 'vigencia'" class="space-y-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
              <h3 class="text-lg font-medium text-blue-900 mb-4">Análisis de Vigencia</h3>
              <div class="text-sm text-blue-700">
                <p>Este parámetro está en estado: <strong>{{ parametro.estado_vigencia?.toUpperCase() }}</strong></p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                  <li v-if="parametro.esta_vigente">El parámetro está vigente y puede ser usado</li>
                  <li v-else-if="parametro.esta_vencido">El parámetro está vencido y no puede ser usado</li>
                  <li v-else-if="parametro.esta_futuro">El parámetro estará vigente en el futuro</li>
                </ul>
              </div>
            </div>

            <!-- Barra de Progreso de Vigencia -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
              <h4 class="text-md font-medium text-gray-900 mb-4">Progreso de Vigencia</h4>
              <div class="space-y-4">
                <div>
                  <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Progreso Total</span>
                    <span class="text-sm text-gray-500">
                      {{ parametro.dias_vigencia ? Math.round((parametro.dias_transcurridos || 0) / parametro.dias_vigencia * 100) : 0 }}%
                    </span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-4">
                    <div 
                      class="h-4 rounded-full transition-all duration-300" 
                      :class="getProgresoColor(parametro.dias_vigencia ? Math.round((parametro.dias_transcurridos || 0) / parametro.dias_vigencia * 100) : 0)"
                      :style="{ width: `${parametro.dias_vigencia ? Math.round((parametro.dias_transcurridos || 0) / parametro.dias_vigencia * 100) : 0}%` }"
                    ></div>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-4 mt-6">
                  <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ parametro.vigencia_ini ? formatearFecha(parametro.vigencia_ini) : 'N/A' }}</div>
                    <div class="text-sm text-gray-500">Fecha Inicio</div>
                  </div>
                  <div class="text-center">
                    <div class="text-2xl font-bold text-gray-900">{{ parametro.vigencia_fin ? formatearFecha(parametro.vigencia_fin) : 'N/A' }}</div>
                    <div class="text-sm text-gray-500">Fecha Fin</div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Historial -->
          <div v-else-if="tabActiva === 'historial'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Historial del Parámetro</h3>
            <p class="mt-1 text-sm text-gray-500">
              Consulte el historial de cambios y versiones de este parámetro
            </p>
            <div class="mt-6">
              <Link :href="`/tabla-parametros/${parametro.id}/historial`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Historial
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
