<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Cargo {
  id: number
  codigo: string
  nombre: string
  nivel: number
  activo: boolean
  empresa_id: number
  nivel_nombre?: string
  nombre_completo?: string
  total_empleados?: number
  salario_promedio?: number
  salario_minimo?: number
  salario_maximo?: number
  empresa?: {
    id: number
    razon_social: string
  }
}

interface Props {
  cargo: Cargo
}

const props = defineProps<Props>()

const tabActiva = ref('general')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const toggleStatus = () => {
  const action = props.cargo.activo ? 'deactivate' : 'activate'
  
  router.post(`/cargos/${props.cargo.id}/toggle-status`, { action }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del cargo')
    }
  })
}

const eliminarCargo = () => {
  if (!confirm(`¿Está seguro de eliminar el cargo ${props.cargo.nombre}?`)) {
    return
  }

  router.delete(`/cargos/${props.cargo.id}`, {
    onSuccess: () => {
      router.visit('/cargos')
    },
    onError: () => {
      alert('Error al eliminar el cargo')
    }
  })
}

const formatearSalario = (salario: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(salario)
}

const getNivelColor = (nivel: number) => {
  const colors = [
    'text-gray-700', // Nivel 1 - Operativo
    'text-blue-700',  // Nivel 2 - Operativo
    'text-green-700', // Nivel 3 - Táctico
    'text-purple-700', // Nivel 4 - Directivo
    'text-orange-700', // Nivel 5 - Ejecutivo
    'text-red-700',   // Nivel 6+ - Estratégico
  ]
  return colors[Math.min(nivel - 1, colors.length - 1)]
}

const getNivelBadgeColor = (nivel: number) => {
  const colors = [
    'bg-gray-100 text-gray-800', // Nivel 1
    'bg-blue-100 text-blue-800',   // Nivel 2
    'bg-green-100 text-green-800', // Nivel 3
    'bg-purple-100 text-purple-800', // Nivel 4
    'bg-orange-100 text-orange-800', // Nivel 5
    'bg-red-100 text-red-800',       // Nivel 6+
  ]
  return colors[Math.min(nivel - 1, colors.length - 1)]
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detalles del Cargo</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa y gestión del cargo seleccionado
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <button
              @click="toggleStatus"
              :class="[
                'inline-flex items-center px-4 py-2 border text-sm font-medium rounded-md',
                cargo.activo 
                  ? 'border-yellow-300 text-yellow-700 bg-yellow-50 hover:bg-yellow-100' 
                  : 'border-green-300 text-green-700 bg-green-50 hover:bg-green-100'
              ]"
            >
              <svg v-if="cargo.activo" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              <svg v-else class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              {{ cargo.activo ? 'Desactivar' : 'Activar' }}
            </button>
            <Link :href="`/cargos/${cargo.id}/edit`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
            <button
              @click="eliminarCargo"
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
              <h2 class="text-2xl font-bold text-gray-900">{{ cargo.nombre }}</h2>
              <p class="text-sm text-gray-500 mt-1">{{ cargo.codigo }} - ID: {{ cargo.id }}</p>
            </div>
            <div class="flex items-center space-x-3">
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                getNivelBadgeColor(cargo.nivel)
              ]">
                Nivel {{ cargo.nivel }}
              </span>
              <span :class="[
                'inline-flex items-center px-3 py-1 rounded-full text-sm font-medium',
                cargo.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
              ]">
                {{ cargo.activo ? 'Activo' : 'Inactivo' }}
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
              @click="cambiarTab('salario')"
              :class="[
                'py-2 px-4 border-b-2 font-medium text-sm',
                tabActiva === 'salario'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Análisis Salarial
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
                    <dd class="mt-1 text-sm text-gray-900">{{ cargo.codigo }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nombre</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ cargo.nombre }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nivel Jerárquico</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getNivelBadgeColor(cargo.nivel)
                      ]">
                        Nivel {{ cargo.nivel }}
                      </span>
                      <span v-if="cargo.nivel_nombre" class="ml-2 text-sm text-gray-500">
                        {{ cargo.nivel_nombre }}
                      </span>
                    </dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Empresa</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ cargo.empresa?.razon_social }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Estado</dt>
                    <dd class="mt-1">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        cargo.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ cargo.activo ? 'Activo' : 'Inactivo' }}
                      </span>
                    </dd>
                  </div>
                </dl>
              </div>

              <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información del Sistema</h3>
                <dl class="space-y-3">
                  <div>
                    <dt class="text-sm font-medium text-gray-500">ID del Sistema</dt>
                    <dd class="mt-1 text-sm text-gray-900">#{{ cargo.id.toString().padStart(6, '0') }}</dd>
                  </div>
                  <div>
                    <dt class="text-sm font-medium text-gray-500">Nombre Completo</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ cargo.nombre_completo || 'No disponible' }}</dd>
                  </div>
                </dl>
              </div>
            </div>

            <!-- Estadísticas -->
            <div>
              <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas del Cargo</h3>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Total Empleados</p>
                      <p class="text-2xl font-semibold text-gray-900">{{ cargo.total_empleados || 0 }}</p>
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
                      <p class="text-sm font-medium text-gray-600">Salario Promedio</p>
                      <p class="text-2xl font-semibold text-gray-900">
                        {{ cargo.salario_promedio ? formatearSalario(cargo.salario_promedio) : 'N/A' }}
                      </p>
                    </div>
                  </div>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4">
                  <div class="flex items-center">
                    <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="ml-4">
                      <p class="text-sm font-medium text-gray-600">Rango Salarial</p>
                      <p class="text-sm text-gray-900">
                        {{ cargo.salario_minimo ? formatearSalario(cargo.salario_minimo) : 'N/A' }} - 
                        {{ cargo.salario_maximo ? formatearSalario(cargo.salario_maximo) : 'N/A' }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Tab: Análisis Salarial -->
          <div v-else-if="tabActiva === 'salario'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div class="bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Salario Promedio</h3>
                <div class="text-3xl font-bold text-gray-900">
                  {{ cargo.salario_promedio ? formatearSalario(cargo.salario_promedio) : 'Sin datos' }}
                </div>
                <p class="text-sm text-gray-500 mt-2">
                  Basado en {{ cargo.total_empleados || 0 }} empleados
                </p>
              </div>
              
              <div class="bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Salario Mínimo</h3>
                <div class="text-3xl font-bold text-gray-900">
                  {{ cargo.salario_minimo ? formatearSalario(cargo.salario_minimo) : 'Sin datos' }}
                </div>
                <p class="text-sm text-gray-500 mt-2">
                  Salario más bajo registrado
                </p>
              </div>
              
              <div class="bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Salario Máximo</h3>
                <div class="text-3xl font-bold text-gray-900">
                  {{ cargo.salario_maximo ? formatearSalario(cargo.salario_maximo) : 'Sin datos' }}
                </div>
                <p class="text-sm text-gray-500 mt-2">
                  Salario más alto registrado
                </p>
              </div>
            </div>

            <!-- Análisis Comparativo -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
              <h3 class="text-lg font-medium text-blue-900 mb-4">Análisis por Nivel Jerárquico</h3>
              <div class="text-sm text-blue-700">
                <p>Como cargo de Nivel {{ cargo.nivel }}, este cargo se encuentra en la categoría:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                  <li v-if="cargo.nivel <= 2">Operativo - Roles de ejecución y supervisión directa</li>
                  <li v-else-if="cargo.nivel === 3">Táctico - Roles de gestión y coordinación</li>
                  <li v-else-if="cargo.nivel <= 5">Directivo/Ejecutivo - Roles de dirección estratégica</li>
                  <li v-else>Estratégico - Roles de alta dirección</li>
                </ul>
              </div>
            </div>
          </div>

          <!-- Tab: Empleados -->
          <div v-else-if="tabActiva === 'empleados'" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Empleados con este Cargo</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ cargo.total_empleados || 0 }} empleados actualmente asignados a este cargo
            </p>
            <div class="mt-6">
              <Link :href="`/empleados?cargo_id=${cargo.id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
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
