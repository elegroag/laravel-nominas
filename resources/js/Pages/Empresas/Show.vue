<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Empresa {
  id: number
  nit: string
  razon_social: string
  codigo_pais: string
  activo: boolean
  created_at: string
  centro_costo_count?: number
  cargo_count?: number
  periodo_nomina_count?: number
  total_empleados?: number
  pais_nombre?: string
  nit_formateado?: string
}

interface Props {
  empresa: Empresa
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const toggleStatus = () => {
  const action = props.empresa.activo ? 'deactivate' : 'activate'
  
  router.post(`/empresas/${props.empresa.id}/toggle-status`, { action }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado de la empresa')
    }
  })
}

const eliminarEmpresa = () => {
  if (!confirm(`¿Está seguro de eliminar la empresa ${props.empresa.razon_social}?`)) {
    return
  }

  router.delete(`/empresas/${props.empresa.id}`, {
    onSuccess: () => {
      router.visit('/empresas')
    },
    onError: () => {
      alert('Error al eliminar la empresa')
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
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detalles de Empresa</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión de la empresa seleccionada
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button
              @click="toggleStatus"
              :class="[
                'inline-flex items-center px-4 py-2 border text-sm font-medium rounded-md',
                empresa.activo 
                  ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' 
                  : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100'
              ]"
            >
              <svg v-if="empresa.activo" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              <svg v-else class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              {{ empresa.activo ? 'Desactivar' : 'Activar' }}
            </button>
            <Link :href="`/empresas/${empresa.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarEmpresa"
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
              <h2 class="text-2xl font-bold text-gray-900">{{ empresa.razon_social }}</h2>
              <p class="text-sm text-gray-500 mt-1">ID: {{ empresa.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                empresa.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
              ]">
                {{ empresa.activo ? 'Activa' : 'Inactiva' }}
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
              @click="cambiarTab('centros-costo')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'centros-costo'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Centros de Costo
            </button>
            <button
              @click="cambiarTab('cargos')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'cargos'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Cargos
            </button>
            <button
              @click="cambiarTab('periodos')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'periodos'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Períodos de Nómina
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
                    <dt class="text-sm font-medium text-gray-500">NIT</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ empresa.nit_formateado || empresa.nit }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Razón Social</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ empresa.razon_social }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">País</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ empresa.codigo_pais }} - {{ empresa.pais_nombre || 'N/A' }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Estado</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        empresa.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ empresa.activo ? 'Activa' : 'Inactiva' }}
                      </span>
                    </dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información de Registro</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Fecha de Creación</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ formatearFecha(empresa.created_at) }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ empresa.id.toString().padStart(6, '0') }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas</h3>
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Centros de Costo</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ empresa.centro_costo_count || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Cargos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ empresa.cargo_count || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Períodos de Nómina</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ empresa.periodo_nomina_count || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Empleados</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ empresa.total_empleados || 0 }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Centros de Costo -->
          <div v-else-if="tabActiva === 'centros-costo'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Centros de Costo</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ empresa.centro_costo_count || 0 }} centros de costo registrados
            </p>
            <div class="mt-6">
              <Link :href="`/centros-costo?empresa_id=${empresa.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Centros de Costo
              </Link>
            </div>
          </div>

          <!-- Tab: Cargos -->
          <div v-else-if="tabActiva === 'cargos'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Cargos</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ empresa.cargo_count || 0 }} cargos registrados
            </p>
            <div class="mt-6">
              <Link :href="`/cargos?empresa_id=${empresa.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Cargos
              </Link>
            </div>
          </div>

          <!-- Tab: Períodos de Nómina -->
          <div v-else-if="tabActiva === 'periodos'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Períodos de Nómina</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ empresa.periodo_nomina_count || 0 }} períodos registrados
            </p>
            <div class="mt-6">
              <Link :href="`/periodos-nomina?empresa_id=${empresa.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Períodos de Nómina
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
