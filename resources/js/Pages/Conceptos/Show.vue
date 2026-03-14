<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Concepto {
  id: number
  codigo: string
  nombre: string
  naturaleza: string
  tipo: string
  formula?: string
  base_calculo?: string
  afecta_ibc: boolean
  afecta_retfuente: boolean
  orden_calculo: number
  activo: boolean
  naturaleza_texto?: string
  nombre_con_codigo?: string
  descripcion_completa?: string
  concepto_empresas?: Array<{
    id: number
    empresa_id: number
    empresa: { id: number; razon_social: string }
    valor_fijo?: number
    formula?: string
    activo: boolean
    valor_formateado?: string
    tipo_calculo?: string
  }>
  tipo_novedades?: Array<{
    id: number
    nombre: string
    categoria: string
    categoria_texto?: string
    requiere_soporte: boolean
    descuenta_dias: boolean
  }>
}

interface Props {
  concepto: Concepto
  estadisticas: {
    empresas_configuradas: number
    tipos_novedad_asociados: number
    empresas_activas: number
    tiene_formula: boolean
    es_devengado: boolean
    es_deduccion: boolean
  }
}

const props = defineProps<Props>()

const toggleEstado = () => {
  if (confirm(`¿Está seguro de cambiar el estado del concepto ${props.concepto.nombre}?`)) {
    router.post(`/conceptos/${props.concepto.id}/toggle-status`, {}, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarConcepto = () => {
  if (confirm(`¿Está seguro de eliminar el concepto ${props.concepto.nombre}?`)) {
    router.delete(`/conceptos/${props.concepto.id}`, {
      onSuccess: () => {
        router.visit('/conceptos')
      },
      onError: (errors) => {
        alert(errors.message || 'Error al eliminar el concepto')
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

const getTipoIcon = (tipo: string) => {
  switch (tipo) {
    case 'SALARIAL': return 'currency-dollar'
    case 'NO_SALARIAL': return 'banknote'
    case 'SEGURIDAD_SOCIAL': return 'shield-check'
    case 'PRESTACION': return 'gift'
    case 'BONIFICACION': return 'star'
    default: return 'question-mark-circle'
  }
}

const getCategoriaColor = (categoria: string) => {
  switch (categoria) {
    case 'HE': return 'bg-blue-100 text-blue-800'
    case 'AUSENTISMO': return 'bg-red-100 text-red-800'
    case 'VACACIONES': return 'bg-green-100 text-green-800'
    case 'BONIFICACION': return 'bg-yellow-100 text-yellow-800'
    case 'DESCUENTO': return 'bg-orange-100 text-orange-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 2
  }).format(valor)
}

const activeTab = ref('general')

const tabs = [
  { id: 'general', name: 'Información General', icon: 'information-circle' },
  { id: 'empresas', name: 'Configuraciones por Empresa', icon: 'building-office' },
  { id: 'novedades', name: 'Tipos de Novedad', icon: 'document-text' },
  { id: 'estadisticas', name: 'Estadísticas', icon: 'chart-bar' }
]
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detalle del Concepto</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa del concepto de nómina
            </p>
          </div>
          <div class="flex space-x-3">
            <Link href="/conceptos" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
              </svg>
              Volver
            </Link>
            <Link :href="`/conceptos/${concepto.id}/edit`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <!-- Concepto Info Card -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
              <div class="flex-shrink-0">
                <div class="h-12 w-12 bg-blue-100 rounded-full flex items-center justify-center">
                  <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                </div>
              </div>
              <div>
                <h2 class="text-xl font-semibold text-gray-900">{{ concepto.nombre_con_codigo }}</h2>
                <p class="text-sm text-gray-500">{{ concepto.descripcion_completa }}</p>
              </div>
            </div>
            <div class="flex items-center space-x-2">
              <span :class="getNaturalezaColor(concepto.naturaleza)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                {{ concepto.naturaleza_texto }}
              </span>
              <span :class="getEstadoColor(concepto.activo)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                {{ concepto.activo ? 'Activo' : 'Inactivo' }}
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
              v-for="tab in tabs"
              :key="tab.id"
              @click="activeTab = tab.id"
              :class="[
                activeTab === tab.id
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                'group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm'
              ]"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              {{ tab.name }}
            </button>
          </nav>
        </div>

        <div class="p-6">
          <!-- General Tab -->
          <div v-if="activeTab === 'general'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-4">
                <div>
                  <h3 class="text-sm font-medium text-gray-900">Información Básica</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Código:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ concepto.codigo }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Nombre:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ concepto.nombre }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Naturaleza:</dt>
                      <dd>
                        <span :class="getNaturalezaColor(concepto.naturaleza)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                          {{ concepto.naturaleza_texto }}
                        </span>
                      </dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Tipo:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ concepto.tipo }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Orden de Cálculo:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ concepto.orden_calculo }}</dd>
                    </div>
                  </dl>
                </div>

                <div>
                  <h3 class="text-sm font-medium text-gray-900">Configuración</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Base de Cálculo:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ concepto.base_calculo || 'No especificada' }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Afecta IBC:</dt>
                      <dd>
                        <span :class="concepto.afecta_ibc ? 'text-green-600' : 'text-gray-400'" class="text-sm font-medium">
                          {{ concepto.afecta_ibc ? 'Sí' : 'No' }}
                        </span>
                      </dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Afecta Retención:</dt>
                      <dd>
                        <span :class="concepto.afecta_retfuente ? 'text-green-600' : 'text-gray-400'" class="text-sm font-medium">
                          {{ concepto.afecta_retfuente ? 'Sí' : 'No' }}
                        </span>
                      </dd>
                    </div>
                  </dl>
                </div>
              </div>

              <div class="space-y-4">
                <div v-if="concepto.formula">
                  <h3 class="text-sm font-medium text-gray-900">Fórmula</h3>
                  <div class="mt-2 p-3 bg-gray-50 rounded-md">
                    <code class="text-sm font-mono text-gray-900">{{ concepto.formula }}</code>
                  </div>
                </div>

                <div>
                  <h3 class="text-sm font-medium text-gray-900">Acciones</h3>
                  <div class="mt-2 space-y-2">
                    <button
                      @click="toggleEstado"
                      class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                    >
                      <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                      </svg>
                      {{ concepto.activo ? 'Desactivar' : 'Activar' }}
                    </button>
                    <button
                      @click="eliminarConcepto"
                      class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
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
          </div>

          <!-- Empresas Tab -->
          <div v-if="activeTab === 'empresas'" class="space-y-4">
            <div class="flex justify-between items-center">
              <h3 class="text-lg font-medium text-gray-900">Configuraciones por Empresa</h3>
              <Link href="/conceptos-empresa/create" class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Nueva Configuración
              </Link>
            </div>

            <div v-if="concepto.concepto_empresas?.length" class="overflow-x-auto">
              <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                  <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empresa</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo de Cálculo</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Valor</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                  </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                  <tr v-for="config in concepto.concepto_empresas" :key="config.id">
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                      {{ config.empresa.razon_social }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                      {{ config.tipo_calculo }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                      {{ config.valor_formateado }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                      <span :class="config.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                        {{ config.activo ? 'Activo' : 'Inactivo' }}
                      </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                      <Link :href="`/conceptos-empresa/${config.id}`" class="text-blue-600 hover:text-blue-900">
                        Ver
                      </Link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div v-else class="text-center py-8">
              <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
              </svg>
              <h3 class="mt-2 text-sm font-medium text-gray-900">Sin configuraciones</h3>
              <p class="mt-1 text-sm text-gray-500">Este concepto no tiene configuraciones específicas por empresa.</p>
            </div>
          </div>

          <!-- Novedades Tab -->
          <div v-if="activeTab === 'novedades'" class="space-y-4">
            <div class="flex justify-between items-center">
              <h3 class="text-lg font-medium text-gray-900">Tipos de Novedad Asociados</h3>
              <Link href="/tipos-novedad/create" class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Nuevo Tipo
              </Link>
            </div>

            <div v-if="concepto.tipo_novedades?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div v-for="tipo in concepto.tipo_novedades" :key="tipo.id" class="border border-gray-200 rounded-lg p-4">
                <div class="flex items-center justify-between">
                  <h4 class="text-sm font-medium text-gray-900">{{ tipo.nombre }}</h4>
                  <span :class="getCategoriaColor(tipo.categoria)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                    {{ tipo.categoria_texto }}
                  </span>
                </div>
                <div class="mt-2 space-y-1">
                  <div v-if="tipo.requiere_soporte" class="flex items-center text-xs text-gray-500">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Requiere soporte
                  </div>
                  <div v-if="tipo.descuenta_dias" class="flex items-center text-xs text-gray-500">
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Descuenta días
                  </div>
                </div>
              </div>
            </div>

            <div v-else class="text-center py-8">
              <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
              </svg>
              <h3 class="mt-2 text-sm font-medium text-gray-900">Sin tipos de novedad</h3>
              <p class="mt-1 text-sm text-gray-500">Este concepto no está asociado a ningún tipo de novedad.</p>
            </div>
          </div>

          <!-- Estadísticas Tab -->
          <div v-if="activeTab === 'estadisticas'" class="space-y-6">
            <h3 class="text-lg font-medium text-gray-900">Estadísticas del Concepto</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <div class="flex items-center">
                    <div class="flex-shrink-0">
                      <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                      </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                      <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Empresas Configuradas</dt>
                        <dd class="text-lg font-medium text-gray-900">{{ estadisticas.empresas_configuradas }}</dd>
                      </dl>
                    </div>
                  </div>
                </div>
              </div>

              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <div class="flex items-center">
                    <div class="flex-shrink-0">
                      <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                      </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                      <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Tipos de Novedad</dt>
                        <dd class="text-lg font-medium text-gray-900">{{ estadisticas.tipos_novedad_asociados }}</dd>
                      </dl>
                    </div>
                  </div>
                </div>
              </div>

              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <div class="flex items-center">
                    <div class="flex-shrink-0">
                      <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                      <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Configuraciones Activas</dt>
                        <dd class="text-lg font-medium text-gray-900">{{ estadisticas.empresas_activas }}</dd>
                      </dl>
                    </div>
                  </div>
                </div>
              </div>

              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <div class="flex items-center">
                    <div class="flex-shrink-0">
                      <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path>
                      </svg>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                      <dl>
                        <dt class="text-sm font-medium text-gray-500 truncate">Tiene Fórmula</dt>
                        <dd class="text-lg font-medium text-gray-900">{{ estadisticas.tiene_formula ? 'Sí' : 'No' }}</dd>
                      </dl>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <h4 class="text-sm font-medium text-gray-900 mb-2">Tipo de Concepto</h4>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-sm text-gray-500">Devengado:</span>
                      <span :class="estadisticas.es_devengado ? 'text-green-600' : 'text-gray-400'" class="text-sm font-medium">
                        {{ estadisticas.es_devengado ? 'Sí' : 'No' }}
                      </span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-sm text-gray-500">Deducción:</span>
                      <span :class="estadisticas.es_deduccion ? 'text-red-600' : 'text-gray-400'" class="text-sm font-medium">
                        {{ estadisticas.es_deduccion ? 'Sí' : 'No' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="bg-white overflow-hidden shadow rounded-lg border border-gray-200">
                <div class="p-5">
                  <h4 class="text-sm font-medium text-gray-900 mb-2">Propiedades</h4>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-sm text-gray-500">Afecta IBC:</span>
                      <span :class="concepto.afecta_ibc ? 'text-purple-600' : 'text-gray-400'" class="text-sm font-medium">
                        {{ concepto.afecta_ibc ? 'Sí' : 'No' }}
                      </span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-sm text-gray-500">Afecta Retención:</span>
                      <span :class="concepto.afecta_retfuente ? 'text-orange-600' : 'text-gray-400'" class="text-sm font-medium">
                        {{ concepto.afecta_retfuente ? 'Sí' : 'No' }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
