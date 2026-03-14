<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empresa {
  id: number
  razon_social: string
}

interface Props {
  empresas: Empresa[]
}

const props = defineProps<Props>()

const form = useForm({
  nit: '',
  razon_social: '',
  codigo_pais: 'CO',
  activo: true,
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
  { value: 'VE', label: 'Venezuela' },
  { value: 'BO', label: 'Bolivia' },
  { value: 'PY', label: 'Paraguay' },
  { value: 'UY', label: 'Uruguay' },
  { value: 'PA', label: 'Panamá' },
  { value: 'CR', label: 'Costa Rica' },
  { value: 'GT', label: 'Guatemala' },
  { value: 'SV', label: 'El Salvador' },
  { value: 'HN', label: 'Honduras' },
  { value: 'NI', label: 'Nicaragua' },
  { value: 'DO', label: 'República Dominicana' },
]

const submit = () => {
  form.post('/empresas', {
    onSuccess: () => {
      router.visit('/empresas')
    },
    onError: (errors) => {
      alert('Error al crear la empresa. Verifique los datos.')
    }
  })
}

const validarNit = () => {
  form.nit = form.nit.replace(/[^0-9-]/g, '')
}

const cancelar = () => {
  router.visit('/empresas')
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Nueva Empresa</h1>
            <p class="mt-1 text-sm text-gray-600">
              Complete los datos para registrar una nueva empresa en el sistema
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
                    Información importante
                  </h3>
                  <div class="mt-2 text-sm text-blue-700">
                    <ul class="list-disc list-inside space-y-1">
                      <li>El NIT debe ser único en el sistema</li>
                      <li>El código de país debe tener 2 caracteres (ISO 3166-1)</li>
                      <li>La razón social debe tener entre 3 y 200 caracteres</li>
                      <li>Una vez creada, la empresa podrá configurar centros de costo, cargos y períodos de nómina</li>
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
              :disabled="form.processing"
              class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V2"></path>
              </svg>
              {{ form.processing ? 'Guardando...' : 'Guardar Empresa' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Empresas Existentes -->
      <div v-if="empresas.length > 0" class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Empresas Registradas</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="empresa in empresas.slice(0, 6)"
              :key="empresa.id"
              class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
            >
              <div class="flex items-center justify-between">
                <div>
                  <p class="font-medium text-gray-900">{{ empresa.razon_social }}</p>
                  <p class="text-sm text-gray-500">ID: {{ empresa.id }}</p>
                </div>
                <div class="flex-shrink-0">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    Activa
                  </span>
                </div>
              </div>
            </div>
          </div>
          <div v-if="empresas.length > 6" class="mt-4 text-center">
            <Link href="/empresas" class="text-blue-600 hover:text-blue-800 text-sm">
              Ver todas las empresas →
            </Link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
