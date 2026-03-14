<script setup lang="ts">
import { ref, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empresa {
  id: number
  razon_social: string
}

interface CentroCosto {
  id: number
  codigo: string
  nombre: string
  empresa_id: number
  padre_id?: number
  activo: boolean
  nivel: number
  empresa?: {
    id: number
    razon_social: string
  }
}

interface Props {
  centroCosto: CentroCosto
  empresas: Empresa[]
  opcionesPadre: Array<{ value: number; label: string; nivel: number }>
}

const props = defineProps<Props>()

const form = useForm({
  empresa_id: props.centroCosto.empresa_id,
  codigo: props.centroCosto.codigo,
  nombre: props.centroCosto.nombre,
  padre_id: props.centroCosto.padre_id,
  activo: props.centroCosto.activo,
})

const opcionesPadreFiltradas = ref<Array<{ value: number; label: string; nivel: number }>>(props.opcionesPadre || [])

// Watch para actualizar opciones padre cuando cambia la empresa
watch(() => form.empresa_id, async (nuevaEmpresaId) => {
  if (nuevaEmpresaId) {
    try {
      const response = await fetch(`/centros-costo/parent-options?empresa_id=${nuevaEmpresaId}&exclude_id=${props.centroCosto.id}`)
      const data = await response.json()
      if (data.success) {
        opcionesPadreFiltradas.value = data.data.map((opcion: any) => ({
          value: opcion.value,
          label: opcion.label,
          nivel: opcion.nivel || 0
        }))
      }
    } catch (error) {
      console.error('Error al cargar opciones de padre:', error)
      opcionesPadreFiltradas.value = []
    }
  } else {
    opcionesPadreFiltradas.value = []
  }
  form.padre_id = null
})

const submit = () => {
  form.put(`/centros-costo/${props.centroCosto.id}`, {
    onSuccess: () => {
      router.visit('/centros-costo')
    },
    onError: (errors) => {
      alert('Error al actualizar el centro de costo. Verifique los datos.')
    }
  })
}

const validarCodigo = () => {
  form.codigo = form.codigo.replace(/[^a-zA-Z0-9_-]/g, '').toUpperCase()
}

const cancelar = () => {
  router.visit('/centros-costo')
}

const haCambiado = () => {
  return (
    form.codigo !== props.centroCosto.codigo ||
    form.nombre !== props.centroCosto.nombre ||
    form.empresa_id !== props.centroCosto.empresa_id ||
    form.padre_id !== props.centroCosto.padre_id ||
    form.activo !== props.centroCosto.activo
  )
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
  return nivel * 16
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Centro de Costo</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique los datos del centro de costo seleccionado
            </p>
          </div>
          <Link href="/centros-costo" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver
          </Link>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Información Actual -->
      <div class="bg-blue-50 border border-blue-200 rounded-lg mb-6">
        <div class="p-6">
          <div class="flex items-center">
            <svg class="h-5 w-5 text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
              <h3 class="text-sm font-medium text-blue-800">Centro de Costo Actual</h3>
              <p class="text-sm text-blue-700 mt-1">
                Editando: <strong>{{ centroCosto.nombre }}</strong> (ID: {{ centroCosto.id }})
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Formulario -->
      <div class="bg-white shadow rounded-lg">
        <form @submit.prevent="submit" class="space-y-6">
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Empresa -->
              <div>
                <label for="empresa_id" class="block text-sm font-medium text-gray-700">
                  Empresa <span class="text-red-500">*</span>
                </label>
                <select
                  id="empresa_id"
                  v-model="form.empresa_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option v-for="empresa in empresas" :key="empresa.id" :value="empresa.id">
                    {{ empresa.razon_social }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Seleccione la empresa a la que pertenece este centro de costo
                </p>
              </div>

              <!-- Código -->
              <div>
                <label for="codigo" class="block text-sm font-medium text-gray-700">
                  Código <span class="text-red-500">*</span>
                </label>
                <input
                  id="codigo"
                  v-model="form.codigo"
                  type="text"
                  placeholder="Ej: ADMIN, FINANZAS, RH"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarCodigo"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Código único dentro de la empresa. Use letras mayúsculas y guiones bajos.
                </p>
              </div>

              <!-- Nombre -->
              <div>
                <label for="nombre" class="block text-sm font-medium text-gray-700">
                  Nombre <span class="text-red-500">*</span>
                </label>
                <input
                  id="nombre"
                  v-model="form.nombre"
                  type="text"
                  placeholder="Ej: Administración, Finanzas, Recursos Humanos"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Nombre descriptivo del centro de costo
                </p>
              </div>

              <!-- Centro Padre -->
              <div>
                <label for="padre_id" class="block text-sm font-medium text-gray-700">
                  Centro Padre
                </label>
                <select
                  id="padre_id"
                  v-model="form.padre_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  :disabled="!form.empresa_id"
                >
                  <option value="">Sin padre (centro raíz)</option>
                  <option v-for="opcion in opcionesPadreFiltradas" :key="opcion.value" :value="opcion.value">
                    {{ opcion.label }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Seleccione el centro padre si este será un subcentro. Deje vacío para crear un centro raíz.
                </p>
              </div>

              <!-- Estado -->
              <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Estado
                </label>
                <div class="flex items-center">
                  <input
                    id="activo"
                    v-model="form.activo"
                    type="checkbox"
                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                  />
                  <label for="activo" class="ml-2 block text-sm text-gray-900">
                    Activo
                  </label>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Los centros inactivos no pueden asignarse a nuevos empleados
                </p>
              </div>
            </div>
          </div>

          <!-- Advertencia de Cambios -->
          <div v-if="haCambiado()" class="px-6 pb-6">
            <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
              <div class="flex">
                <div class="flex-shrink-0">
                  <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                  </svg>
                </div>
                <div class="ml-3">
                  <h3 class="text-sm font-medium text-yellow-800">
                    Cambios sin guardar
                  </h3>
                  <div class="mt-2 text-sm text-yellow-700">
                    Ha realizado cambios en los datos del centro de costo. Asegúrese de guardar los cambios antes de salir.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Vista Previa de Jerarquía -->
          <div class="px-6 pb-6" v-if="form.empresa_id && opcionesPadreFiltradas.length > 0">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Estructura Actual</h3>
            <div class="bg-gray-50 rounded-lg p-4 max-h-64 overflow-y-auto">
              <div class="space-y-2">
                <div 
                  v-for="opcion in opcionesPadreFiltradas" 
                  :key="opcion.value"
                  class="flex items-center"
                  :style="{ paddingLeft: `${getNivelIndentacion(opcion.nivel)}px` }"
                >
                  <svg 
                    v-if="opcion.nivel > 0" 
                    class="w-4 h-4 text-gray-400 mr-2" 
                    fill="none" 
                    stroke="currentColor" 
                    viewBox="0 0 24 24"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                  </svg>
                  <div class="flex-1">
                    <p class="text-sm font-medium" :class="getNivelColor(opcion.nivel)">
                      {{ opcion.label }}
                    </p>
                  </div>
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                    Nivel {{ opcion.nivel }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Información Adicional -->
          <div class="px-6 pb-6">
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
              <div class="flex">
                <div class="flex-shrink-0">
                  <svg class="h-5 w-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                </div>
                <div class="ml-3">
                  <h3 class="text-sm font-medium text-blue-800">
                    Consideraciones importantes
                  </h3>
                  <div class="mt-2 text-sm text-blue-700">
                    <ul class="list-disc list-inside space-y-1">
                      <li>El cambio de código puede afectar referencias en contratos existentes</li>
                      <li>No se puede asignar el centro como padre de sí mismo o de sus descendientes</li>
                      <li>El cambio de empresa requiere revalidar la estructura jerárquica</li>
                      <li>Desactivar un centro no elimina sus datos asociados</li>
                      <li>Los cambios se reflejarán inmediatamente en todo el sistema</li>
                      <li>Verifique que los datos sean correctos antes de guardar</li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Botones -->
          <div class="px-6 pb-6 flex justify-end space-x-3">
            <button type="button" @click="cancelar" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              Cancelar
            </button>
            <button
              type="submit"
              :disabled="form.processing || !haCambiado()"
              class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v11a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Estadísticas del Centro de Costo -->
      <div class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas Actuales</h3>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Nivel Jerárquico</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.nivel }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 3 0 00-3-3H6a3 3 0 00-3-3v-6a3 3 0 003-3z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Empresa</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.empresa?.razon_social }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003 3 3 3 0 00-3-3H6a3 3 0 00-3-3v-6a3 3 0 003-3z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 21v-6a3 3 0 003-3H6a3 3 0 00-3 3v6"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Estado</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.activo ? 'Activo' : 'Inactivo' }}</p>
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
                  <p class="text-2xl font-semibold text-gray-900">{{ centroCosto.total_empleados || 0 }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
