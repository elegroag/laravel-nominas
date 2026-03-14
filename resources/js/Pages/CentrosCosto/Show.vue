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
  hijos?: CentroCosto[]
}

interface Props {
  centroCosto: CentroCosto
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const toggleStatus = () => {
  const action = props.centroCosto.activo ? 'deactivate' : 'activate'
  
  router.post(`/centros-costo/${props.centroCosto.id}/toggle-status`, { action }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del centro de costo')
    }
  })
}

const eliminarCentroCosto = () => {
  if (!confirm(`¿Está seguro de eliminar el centro de costo ${props.centroCosto.nombre}?`)) {
    return
  }

  router.delete(`/centros-costo/${props.centroCosto.id}`, {
    onSuccess: () => {
      router.visit('/centros-costo')
    },
    onError: () => {
      alert('Error al eliminar el centro de costo')
    }
  })
}

const getNivelColor = (nivel: number) => {
  const colors = ['text-gray-900', 'text-blue-700', 'text-green-700', 'text-purple-700', 'text-orange-700']
  return colors[Math.min(nivel, colors.length - 1)]
}

const getNivelBadgeColor = (nivel: number) => {
  const colors = ['bg-blue-100 text-blue-800', 'bg-gray-100 text-gray-800', 'bg-green-100 text-green-800', 'bg-purple-100 text-purple-800', 'bg-orange-100 text-orange-800']
  return colors[Math.min(nivel, colors.length - 1)]
}

const getNivelIndentacion = (nivel: number) => {
  return nivel * 24
}

const verArbol = () => {
  router.get(`/centros-costo/tree?empresa_id=${props.centroCosto.empresa_id}`)
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detalles del Centro de Costo</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión del centro de costo seleccionado
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button @click="verArbol" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 0 00-3-3H6a3 3 0 00-3 3z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
              </svg>
              Ver Árbol
            </button>
            <button
              @click="toggleStatus"
              :class="[
                'inline-flex items-center px-4 py-2 border text-sm font-medium rounded-md',
                centroCosto.activo 
                  ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' 
                  : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100'
              ]"
            >
              <svg v-if="centroCosto.activo" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              <svg v-else class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              {{ centroCosto.activo ? 'Desactivar' : 'Activar' }}
            </button>
            <Link :href="`/centros-costo/${centroCosto.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarCentroCosto"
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
              <h2 class="text-2xl font-bold text-gray-900">{{ centroCosto.nombre }}</h2>
              <p class="text-sm text-gray-500 mt-1">{{ centroCosto.codigo }} - ID: {{ centroCosto.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getNivelBadgeColor(centroCosto.nivel)
              ]">
                Nivel {{ centroCosto.nivel }}
              </span>
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                centroCosto.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
              ]">
                {{ centroCosto.activo ? 'Activo' : 'Inactivo' }}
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
              @click="cambiarTab('estructura')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'estructura'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Estructura Jerárquica
            </button>
            <button
              @click="cambiarTab('empleados')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'empleados'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Empleados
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
                    <dd class="mt-1 text-sm text-gray-900">{{ centroCosto.codigo }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nombre</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ centroCosto.nombre }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ centroCosto.empresa?.razon_social }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nivel Jerárquico</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getNivelBadgeColor(centroCosto.nivel)
                      ]">
                        Nivel {{ centroCosto.nivel }}
                      </span>
                      <span v-if="centroCosto.nivel_nombre" class="ml-2 text-sm text-gray-500">
                        {{ centroCosto.nivel_nombre }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Estado</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        centroCosto.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ centroCosto.activo ? 'Activo' : 'Inactivo' }}
                      </span>
                    </dd>
                  </div>
                  <div v-if="centroCosto.padre">
                    <dt class="text-sm font-medium text-gray-500">Centro Padre</dt>
                    <dd class="mt-1 text-sm text-gray-900">
                      {{ centroCosto.padre.nombre }} ({{ centroCosto.padre.codigo }})
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Ruta Completa</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ centroCosto.ruta_completa_con_codigo }}</dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información del Sistema</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ centroCosto.id.toString().padStart(6, '0') }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas del Centro de Costo</h3>
              <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Empleados</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.total_empleados || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 0 00-3-3H6a3 3 0 00-3-3v-6a3 3 0 003-3z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Hijos Directos</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.total_hijos_directos || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 0 00-3-3H6a3 3 0 00-3-3v-6a3 3 0 003-3z"></path>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Hijos Totales</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.total_hijos_recursivo || 0 }}</p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Nivel Jerárquico</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.nivel }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Estructura Jerárquica -->
          <div v-else-if="tabActiva === 'estructura'" class="space-y-6">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
              <h3 class="text-lg font-medium text-blue-900 mb-4">Análisis de Estructura</h3>
              <div class="text-sm text-blue-700">
                <p>Este centro de costo se encuentra en el nivel {{ centroCosto.nivel }} de la estructura organizacional.</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                  <li v-if="centroCosto.nivel === 0">Nivel raíz - Centro de costo principal sin dependencias</li>
                  <li v-else-if="centroCosto.nivel === 1">Nivel secundario - Subcentro directo</li>
                  <li v-else-if="centroCosto.nivel === 2">Nivel terciario - Subcentro de segundo nivel</li>
                  <li v-else-if="centroCosto.nivel >= 3">Nivel avanzado - Subcentro de tercer nivel o superior</li>
                </ul>
              </div>
            </div>

            <!-- Vista Jerárquica Visual -->
            <div class="bg-white border border-gray-200 rounded-lg p-6">
              <h4 class="text-md font-medium text-gray-900 mb-4">Árbol Organizacional</h4>
              <div class="space-y-2">
                <div class="border-l-2 border-blue-200 pl-4 py-2">
                  <div class="flex items-center justify-between">
                    <div class="flex items-center">
                      <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 0 00-3-3H6a3 3 0 00-3-3v-6a3 3 0 003-3z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
                      </svg>
                      <div>
                        <p class="font-medium text-gray-900">{{ centroCosto.nombre }}</p>
                        <p class="text-sm text-gray-500">{{ centroCosto.codigo }}</p>
                      </div>
                    </div>
                    <div class="flex-shrink-0">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getNivelBadgeColor(centroCosto.nivel)
                      ]">
                        Nivel {{ centroCosto.nivel }}
                      </span>
                    </div>
                  </div>
                  
                  <!-- Hijos directos -->
                  <div v-if="centroCosto.total_hijos_directos" class="ml-6 mt-2 space-y-1">
                    <div 
                      v-for="hijo in (centroCosto.hijos || [])" 
                      :key="hijo.id"
                      class="flex items-center justify-between py-1 pl-4 border-l border-gray-200"
                    >
                      <div class="flex items-center">
                        <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7m0 0l7-7m-7 7h14"></path>
                        </svg>
                        <div>
                          <p class="text-sm font-medium text-gray-700">{{ hijo.nombre }}</p>
                          <p class="text-xs text-gray-500">{{ hijo.codigo }}</p>
                        </div>
                      </div>
                      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                        Nivel {{ hijo.nivel }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Empleados -->
          <div v-else-if="tabActiva === 'empleados'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Empleados en este Centro de Costo</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ centroCosto.total_empleados || 0 }} empleados actualmente asignados a este centro de costo
            </p>
            <div class="mt-6">
              <Link :href="`/empleados?centro_costo_id=${centroCosto.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Empleados
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
