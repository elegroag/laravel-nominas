<script setup lang="ts">
import { ref, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empresa {
  id: number
  razon_social: string
}

interface Cargo {
  id: number
  codigo: string
  nombre: string
  nivel: number
  empresa_id: number
}

interface Props {
  empresas: Empresa[]
  empresaSeleccionada?: Empresa
  niveles: Array<{ value: number; label: string }>
}

const props = defineProps<Props>()

const form = useForm({
  empresa_id: props.empresaSeleccionada?.id || '',
  codigo: '',
  nombre: '',
  nivel: 1,
  activo: true,
})

const submit = () => {
  form.post('/cargos', {
    onSuccess: () => {
      router.visit('/cargos')
    },
    onError: (errors) => {
      alert('Error al crear el cargo. Verifique los datos.')
    }
  })
}

const validarCodigo = () => {
  form.codigo = form.codigo.replace(/[^a-zA-Z0-9_-]/g, '').toUpperCase()
}

const cancelar = () => {
  router.visit('/cargos')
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
            <h1 class="text-2xl font-semibold text-gray-900">Nuevo Cargo</h1>
            <p class="mt-1 text-sm text-gray-600">
              Complete los datos para registrar un nuevo cargo en la estructura organizacional
            </p>
          </div>
          <Link href="/cargos" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
      <!-- Información de Empresa -->
      <div v-if="empresaSeleccionada" class="bg-blue-50 border border-blue-200 rounded-lg mb-6">
        <div class="p-6">
          <div class="flex items-center">
            <svg class="h-5 w-5 text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
              <h3 class="text-sm font-medium text-blue-800">Empresa Seleccionada</h3>
              <p class="text-sm text-blue-700 mt-1">
                Creando cargo para: <strong>{{ empresaSeleccionada.razon_social }}</strong>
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
                  <option value="">Seleccione una empresa</option>
                  <option v-for="empresa in empresas" :key="empresa.id" :value="empresa.id">
                    {{ empresa.razon_social }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Seleccione la empresa a la que pertenecerá este cargo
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
                  placeholder="Ej: GERENTE, ANALISTA, ASISTENTE"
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
                  placeholder="Ej: Gerente General, Analista Financiero"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Nombre descriptivo del cargo
                </p>
              </div>

              <!-- Nivel -->
              <div>
                <label for="nivel" class="block text-sm font-medium text-gray-700">
                  Nivel Jerárquico <span class="text-red-500">*</span>
                </label>
                <select
                  id="nivel"
                  v-model="form.nivel"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option v-for="nivel in niveles" :key="nivel.value" :value="nivel.value">
                    {{ nivel.label }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Defina el nivel jerárquico del cargo en la estructura organizacional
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
                  Los cargos inactivos no pueden asignarse a nuevos empleados
                </p>
              </div>
            </div>
          </div>

          <!-- Vista Previa de Niveles -->
          <div class="px-6 pb-6" v-if="form.nivel">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Niveles Jerárquicos</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div 
                v-for="nivel in niveles.slice(0, 6)" 
                :key="nivel.value"
                class="border border-gray-200 rounded-lg p-4"
                :class="nivel.value === form.nivel ? 'border-blue-500 bg-blue-50' : ''"
              >
                <div class="flex items-center justify-between">
                  <div class="flex items-center">
                    <span :class="[
                      'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                      getNivelBadgeColor(nivel.value)
                    ]">
                      Nivel {{ nivel.value }}
                    </span>
                    <div>
                      <p class="font-medium text-gray-900">{{ nivel.label }}</p>
                    </div>
                  </div>
                  <div v-if="nivel.value === form.nivel" class="flex-shrink-0">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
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
                    Información importante
                  </h3>
                  <div class="mt-2 text-sm text-blue-700">
                    <ul class="list-disc list-inside space-y-1">
                      <li>El código debe ser único dentro de la empresa</li>
                      <li>Los niveles jerárquicos definen la estructura organizacional</li>
                      <li>Nivel 1-2: Operativo, Nivel 3: Táctico, Nivel 4-5: Directivo/Ejecutivo</li>
                      <li>El nivel afecta el análisis salarial y la estructura organizacional</li>
                      <li>Una vez creado, el cargo podrá asignarse a contratos de empleados</li>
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
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v11a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              {{ form.processing ? 'Guardando...' : 'Guardar Cargo' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Cargos Existentes -->
      <div v-if="form.empresa_id" class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Cargos Existentes en la Empresa</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="nivel in niveles.slice(0, 6)"
              :key="nivel.value"
              class="border border-gray-200 rounded-lg p-4"
            >
              <div class="flex items-center justify-between mb-3">
                <span :class="[
                  'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                  getNivelBadgeColor(nivel.value)
                ]">
                  {{ nivel.label }}
                </span>
                <span class="text-sm text-gray-500">
                  Nivel {{ nivel.value }}
                </span>
              </div>
              <div class="text-sm text-gray-500 text-center">
                Cargos existentes en este nivel
              </div>
            </div>
          </div>
          <div class="mt-4 text-center">
            <Link href="/cargos" class="text-blue-600 hover:text-blue-800 text-sm">
              Ver todos los cargos →
            </Link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
