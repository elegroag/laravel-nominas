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
  tipoContrato: TipoContrato
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const eliminarTipoContrato = () => {
  if (!confirm(`¿Está seguro de eliminar el tipo de contrato ${props.tipoContrato.nombre}?`)) {
    return
  }

  router.delete(`/tipos-contrato/${props.tipoContrato.id}`, {
    onSuccess: () => {
      router.visit('/tipos-contrato')
    },
    onError: () => {
      alert('Error al eliminar el tipo de contrato')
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
            <h1 class="text-2xl font-semibold text-gray-900">Detalles del Tipo de Contrato</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión del tipo de contrato seleccionado
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <Link :href="`/tipos-contrato/${tipoContrato.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarTipoContrato"
              class="inline-flex items-center px-4 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-red-50 hover:bg-red-100"
              :disabled="tipoContrato.total_contratos && tipoContrato.total_contratos > 0"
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
              <h2 class="text-2xl font-bold text-gray-900">{{ tipoContrato.nombre }}</h2>
              <p class="text-sm text-gray-500 mt-1">{{ tipoContrato.codigo }} - ID: {{ tipoContrato.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getTipoColor(tipoContrato)
              ]">
                {{ tipoContrato.nombre_con_codigo }}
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
              @click="cambiarTab('configuraciones')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'configuraciones'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Configuraciones
            </button>
            <button
              @click="cambiarTab('contratos')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'contratos'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Contratos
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
                    <dt class="text-sm font-medium text-gray-500">Código</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ tipoContrato.codigo }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nombre</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ tipoContrato.nombre }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Tipo</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        tipoContrato.es_laboral ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ tipoContrato.es_laboral ? 'Laboral' : 'No Laboral' }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ tipoContrato.id.toString().padStart(6, '0') }}</dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Descripción</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Descripción Completa</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                      {{ tipoContrato.descripcion_completa || 'Sin descripción' }}
                    </dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas del Tipo de Contrato</h3>
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Contratos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.total_contratos || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Contratos Activos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.total_contratos_activos || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.004 9.004 0 0120.488 9z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Porcentaje de Uso</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.porcentaje_uso?.toFixed(1) || 0 }}%</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Tipo</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.es_laboral ? 'Laboral' : 'No Laboral' }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Configuraciones -->
          <div v-else-if="tabActiva === 'configuraciones'" class="space-y-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
              <h3 class="text-lg font-medium text-blue-900 mb-4">Configuraciones Laborales</h3>
              <div class="text-sm text-blue-700">
                <p>Este tipo de contrato tiene las siguientes configuraciones:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                  <li v-if="tipoContrato.aplica_prestaciones">Aplica prestaciones sociales (cesantías, prima, vacaciones)</li>
                  <li v-if="tipoContrato.aplica_seguridad">Aplica seguridad social (pensión, salud, riesgos)</li>
                  <li v-if="!tipoContrato.aplica_prestaciones">No aplica prestaciones sociales</li>
                  <li v-if="!tipoContrato.aplica_seguridad">No aplica seguridad social</li>
                  <li v-if="tipoContrato.es_laboral">Sujeto al Código Sustantivo del Trabajo</li>
                  <li v-else>No es una relación laboral</li>
                </ul>
              </div>
            </div>

            <!-- Vista Detallada de Configuraciones -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
              <h4 class="text-md font-medium text-gray-900 mb-4">Detalles de Configuración</h4>
              <div class="space-y-6">
                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <svg class="w-6 h-6 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <div>
                      <p class="text-sm font-medium text-gray-900">Prestaciones Sociales</p>
                      <p class="text-xs text-gray-500">Cesantías, prima de servicios, vacaciones</p>
                    </div>
                  </div>
                  <span :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                    tipoContrato.aplica_prestaciones ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ tipoContrato.aplica_prestaciones ? 'Aplica' : 'No Aplica' }}
                  </span>
                </div>

                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <svg class="w-6 h-6 text-green-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <div>
                      <p class="text-sm font-medium text-gray-900">Seguridad Social</p>
                      <p class="text-xs text-gray-500">Pensión, salud, riesgos profesionales</p>
                    </div>
                  </div>
                  <span :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                    tipoContrato.aplica_seguridad ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ tipoContrato.aplica_seguridad ? 'Aplica' : 'No Aplica' }}
                  </span>
                </div>

                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <svg class="w-6 h-6 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.707.293H19a2 2 0 012 2v1z"></path>
                    </svg>
                    <div>
                      <p class="text-sm font-medium text-gray-900">Tipo de Relación</p>
                      <p class="text-xs text-gray-500">Laboral o no laboral</p>
                    </div>
                  </div>
                  <span :class="[
                    'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                    tipoContrato.es_laboral ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ tipoContrato.es_laboral ? 'Laboral' : 'No Laboral' }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Contratos -->
          <div v-else-if="tabActiva === 'contratos'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Contratos con este Tipo</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ tipoContrato.total_contratos || 0 }} contratos registrados con este tipo de contrato
            </p>
            <div class="mt-6">
              <Link :href="`/contratos?tipo_contrato_id=${tipoContrato.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Contratos
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
