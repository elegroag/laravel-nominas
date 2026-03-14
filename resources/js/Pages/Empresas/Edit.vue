<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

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
}

interface Props {
  empresa: Empresa
}

const props = defineProps<Props>()

const form = useForm({
  nit: props.empresa.nit,
  razon_social: props.empresa.razon_social,
  codigo_pais: props.empresa.codigo_pais,
  activo: props.empresa.activo,
})

const paises = [
  { value: 'CO', label: 'Colombia' },
  { value: 'US', label: 'Estados Unidos' },
  { value: 'MX', label: 'México' },
  { value: 'ES', label: 'España' },
  { value: 'PE', label: 'Perú' },
  { value: 'AR', label: 'Argentina' },
  { value: 'CL', label: 'Chile' },
  { value: 'EC', label: 'Ecuador' },
]

const submit = () => {
  form.put(`/empresas/${props.empresa.id}`, {
    onSuccess: () => {
      router.visit('/empresas')
    },
    onError: (errors) => {
      alert('Error al actualizar la empresa. Verifique los datos.')
    }
  })
}

const validarNit = () => {
  form.nit = form.nit.replace(/[^0-9-]/g, '')
}

const cancelar = () => {
  router.visit('/empresas')
}

const haCambiado = () => {
  return (
    form.nit !== props.empresa.nit ||
    form.razon_social !== props.empresa.razon_social ||
    form.codigo_pais !== props.empresa.codigo_pais ||
    form.activo !== props.empresa.activo
  )
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Empresa</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique los datos de la empresa seleccionada
            </p>
          </div>
          <Link href="/empresas" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
              <h3 class="text-sm font-medium text-blue-800">Empresa Actual</h3>
              <p class="text-sm text-blue-700 mt-1">
                Editando: <strong>{{ empresa.razon_social }}</strong> (ID: {{ empresa.id }})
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
              <!-- NIT -->
              <div>
                <label for="nit" class="block text-sm font-medium text-gray-700">
                  NIT <span class="text-red-500">*</span>
                </label>
                <input
                  id="nit"
                  v-model="form.nit"
                  type="text"
                  placeholder="Ej: 123456789-1"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarNit"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Ingrese el NIT sin puntos y con dígito de verificación
                </p>
              </div>

              <!-- Razón Social -->
              <div>
                <label for="razon_social" class="block text-sm font-medium text-gray-700">
                  Razón Social <span class="text-red-500">*</span>
                </label>
                <input
                  id="razon_social"
                  v-model="form.razon_social"
                  type="text"
                  placeholder="Ej: COMFACA"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
              </div>

              <!-- Código País -->
              <div>
                <label for="codigo_pais" class="block text-sm font-medium text-gray-700">
                  País <span class="text-red-500">*</span>
                </label>
                <select
                  id="codigo_pais"
                  v-model="form.codigo_pais"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option v-for="pais in paises" :key="pais.value" :value="pais.value">
                    {{ pais.label }}
                  </option>
                </select>
              </div>

              <!-- Estado -->
              <div>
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
                    Activa
                  </label>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Las empresas inactivas no pueden generar nóminas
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
                    Ha realizado cambios en los datos de la empresa. Asegúrese de guardar los cambios antes de salir.
                  </div>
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
                      <li>El cambio de NIT puede afectar referencias en otros módulos</li>
                      <li>Desactivar una empresa no elimina sus datos asociados</li>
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V2"></path>
              </svg>
              {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Estadísticas de la Empresa -->
      <div class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas Actuales</h3>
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
    </div>
  </div>
</template>
