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
  cargos: {
    data: Cargo[]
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
    empresa_id?: string
    activo?: string
    nivel?: string
    ordenar_por?: string
    direccion?: string
  }
  empresas: Array<{ id: number; razon_social: string }>
  niveles: Array<{ value: number; label: string }>
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const empresaId = ref(props.filters.empresa_id || '')
const activo = ref(props.filters.activo || '')
const nivel = ref(props.filters.nivel || '')
const ordenarPor = ref(props.filters.ordenar_por || 'nivel')
const direccion = ref(props.filters.direccion || 'asc')

const aplicarFiltros = () => {
  router.get('/cargos', {
    search: search.value,
    empresa_id: empresaId.value,
    activo: activo.value,
    nivel: nivel.value,
    ordenar_por: ordenarPor.value,
    direccion: direccion.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  empresaId.value = ''
  activo.value = ''
  nivel.value = ''
  ordenarPor.value = 'nivel'
  direccion.value = 'asc'
  aplicarFiltros()
}

const toggleStatus = (cargo: Cargo) => {
  const action = cargo.activo ? 'deactivate' : 'activate'
  
  router.post(`/cargos/${cargo.id}/toggle-status`, { action }, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al cambiar el estado del cargo')
    }
  })
}

const eliminarCargo = (cargo: Cargo) => {
  if (!confirm(`¿Está seguro de eliminar el cargo ${cargo.nombre}?`)) {
    return
  }

  router.delete(`/cargos/${cargo.id}`, {
    onSuccess: () => {
      router.reload()
    },
    onError: () => {
      alert('Error al eliminar el cargo')
    }
  })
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

const formatearSalario = (salario: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(salario)
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Cargos</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de cargos y niveles jerárquicos organizacionales
            </p>
          </div>
          <div class="flex items-center space-x-2">
            <Link :href="`/cargos/create?empresa_id=${empresaId}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700" :class="{ 'opacity-50 cursor-not-allowed': !empresaId }" :disabled="!empresaId">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
              </svg>
              Nuevo Cargo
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
                placeholder="Buscar por código o nombre..."
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @keyup.enter="aplicarFiltros"
              />
            </div>
            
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
                Estado
              </label>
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
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Nivel
              </label>
              <select
                v-model="nivel"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="">Todos</option>
                <option v-for="niv in niveles" :key="niv.value" :value="niv.value">
                  {{ niv.label }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">
                Ordenar por
              </label>
              <select
                v-model="ordenarPor"
                class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                @change="aplicarFiltros"
              >
                <option value="nivel">Nivel</option>
                <option value="codigo">Código</option>
                <option value="nombre">Nombre</option>
                <option value="empleados">Empleados</option>
                <option value="salario">Salario Promedio</option>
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

      <!-- Lista de Cargos -->
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Cargo
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empresa
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Nivel
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empleados
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Salario Promedio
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
              <tr v-for="cargo in cargos.data" :key="cargo.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div>
                    <div class="text-sm font-medium text-gray-900">
                      {{ cargo.nombre }}
                    </div>
                    <div class="text-sm text-gray-500">
                      {{ cargo.codigo }}
                      <span v-if="cargo.nombre_completo" class="ml-2">
                        {{ cargo.nombre_completo }}
                      </span>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ cargo.empresa?.razon_social }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <span :class="[
                      'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                      getNivelBadgeColor(cargo.nivel)
                    ]">
                      Nivel {{ cargo.nivel }}
                    </span>
                    <span v-if="cargo.nivel_nombre" class="ml-2 text-xs text-gray-500">
                      {{ cargo.nivel_nombre }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    {{ cargo.total_empleados || 0 }}
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900" v-if="cargo.salario_promedio">
                    {{ formatearSalario(cargo.salario_promedio) }}
                  </div>
                  <div class="text-sm text-gray-500" v-else>
                    Sin datos
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    cargo.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                  ]">
                    {{ cargo.activo ? 'Activo' : 'Inactivo' }}
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex justify-end space-x-2">
                    <Link :href="`/cargos/${cargo.id}`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/cargos/${cargo.id}/edit`" class="text-gray-400 hover:text-gray-600">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      @click="toggleStatus(cargo)"
                      :class="[
                        'text-gray-400 hover:text-gray-600',
                        cargo.activo ? 'text-yellow-600' : 'text-green-600'
                      ]"
                    >
                      <svg v-if="cargo.activo" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                      <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </button>
                    <button
                      @click="eliminarCargo(cargo)"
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
              Mostrando {{ cargos.meta.from || 0 }} a {{ cargos.meta.to || 0 }} de {{ cargos.meta.total }} resultados
            </div>
            <div class="flex space-x-2">
              <template v-for="link in cargos.links" :key="link.label">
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Cargos</p>
              <p class="text-2xl font-semibold text-gray-900">{{ cargos.meta.total }}</p>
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
              <p class="text-sm font-medium text-gray-600">Activos</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ cargos.data.filter(c => c.activo).length }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Total Empleados</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ cargos.data.reduce((sum, c) => sum + (c.total_empleados || 0), 0) }}
              </p>
            </div>
          </div>
        </div>
        
        <div class="bg-white shadow rounded-lg p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
              </svg>
            </div>
            <div class="ml-4">
              <p class="text-sm font-medium text-gray-600">Empresas</p>
              <p class="text-2xl font-semibold text-gray-900">
                {{ [...new Set(cargos.data.map(c => c.empresa_id))].length }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
