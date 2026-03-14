<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empresa {
  id: number
  razon_social: string
}

interface Props {
  empresas: Empresa[]
  empresaSeleccionada?: Empresa
}

const props = defineProps<Props>()

const form = useForm({
  empresa_id: props.empresaSeleccionada?.id || '',
  tipo: 'MENSUAL',
  estado: 'ABIERTO',
  fecha_inicio: '',
  fecha_fin: '',
  descripcion: '',
})

const tipos = [
  { value: 'MENSUAL', label: 'Mensual' },
  { value: 'QUINCENAL', label: 'Quincenal' },
  { value: 'SEMANAL', label: 'Semanal' },
]

const estados = [
  { value: 'ABIERTO', label: 'Abierto' },
  { value: 'LIQUIDADO', label: 'Liquidado' },
  { value: 'CERRADO', label: 'Cerrado' },
]

const submit = () => {
  form.post('/periodos-nomina', {
    onSuccess: () => {
      router.visit('/periodos-nomina')
    },
    onError: (errors) => {
      alert('Error al crear el período de nómina. Verifique los datos.')
    }
  })
}

const cancelar = () => {
  router.visit('/periodos-nomina')
}

const getFechaMinima = () => {
  const today = new Date()
  return today.toISOString().split('T')[0]
}

const getFechaMaxima = () => {
  const today = new Date()
  const maxDate = new Date(today.setMonth(today.getMonth() + 12))
  return maxDate.toISOString().split('T')[0]
}

const actualizarDescripcion = () => {
  if (form.fecha_inicio && form.fecha_fin && form.tipo) {
    const inicio = new Date(form.fecha_inicio)
    const fin = new Date(form.fecha_fin)
    const tipoLabel = tipos.find(t => t.value === form.tipo)?.label || form.tipo
    
    form.descripcion = `Período ${tipoLabel}: ${inicio.toLocaleDateString('es-CO')} - ${fin.toLocaleDateString('es-CO')}`
  }
}

const validarFechas = () => {
  if (form.fecha_inicio && form.fecha_fin) {
    const inicio = new Date(form.fecha_inicio)
    const fin = new Date(form.fecha_fin)
    
    if (fin <= inicio) {
      alert('La fecha fin debe ser posterior a la fecha inicio')
      form.fecha_fin = ''
    }
  }
}

const getTipoColor = (tipo: string) => {
  switch (tipo) {
    case 'MENSUAL': return 'bg-blue-100 text-blue-800'
    case 'QUINCENAL': return 'bg-purple-100 text-purple-800'
    case 'SEMANAL': return 'bg-green-100 text-green-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'ABIERTO': return 'bg-green-100 text-green-800'
    case 'LIQUIDADO': return 'bg-yellow-100 text-yellow-800'
    case 'CERRADO': return 'bg-gray-100 text-gray-800'
    default: return 'bg-gray-100 text-gray-800'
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
            <h1 class="text-2xl font-semibold text-gray-900">Nuevo Período de Nómina</h1>
            <p class="mt-1 text-sm text-gray-600">
              Complete los datos para registrar un nuevo período de liquidación
            </p>
          </div>
          <Link href="/periodos-nomina" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
                Creando período para: <strong>{{ empresaSeleccionada.razon_social }}</strong>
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
                  Seleccione la empresa para la que se creará este período
                </p>
              </div>

              <!-- Tipo -->
              <div>
                <label for="tipo" class="block text-sm font-medium text-gray-700">
                  Tipo de Período <span class="text-red-500">*</span>
                </label>
                <select
                  id="tipo"
                  v-model="form.tipo"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option v-for="tipo in tipos" :key="tipo.value" :value="tipo.value">
                    {{ tipo.label }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Defina la frecuencia del período de liquidación
                </p>
              </div>

              <!-- Fecha Inicio -->
              <div>
                <label for="fecha_inicio" class="block text-sm font-medium text-gray-700">
                  Fecha Inicio <span class="text-red-500">*</span>
                </label>
                <input
                  id="fecha_inicio"
                  v-model="form.fecha_inicio"
                  type="date"
                  :min="getFechaMinima()"
                  :max="getFechaMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @change="actualizarDescripcion"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Fecha de inicio del período de liquidación
                </p>
              </div>

              <!-- Fecha Fin -->
              <div>
                <label for="fecha_fin" class="block text-sm font-medium text-gray-700">
                  Fecha Fin <span class="text-red-500">*</span>
                </label>
                <input
                  id="fecha_fin"
                  v-model="form.fecha_fin"
                  type="date"
                  :min="form.fecha_inicio || getFechaMinima()"
                  :max="getFechaMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @change="actualizarDescripcion"
                  @blur="validarFechas"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Fecha de fin del período de liquidación
                </p>
              </div>

              <!-- Estado -->
              <div>
                <label for="estado" class="block text-sm font-medium text-gray-700">
                  Estado <span class="text-red-500">*</span>
                </label>
                <select
                  id="estado"
                  v-model="form.estado"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option v-for="estado in estados" :key="estado.value" :value="estado.value">
                    {{ estado.label }}
                  </option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Estado inicial del período
                </p>
              </div>

              <!-- Descripción -->
              <div class="md:col-span-2">
                <label for="descripcion" class="block text-sm font-medium text-gray-700">
                  Descripción
                </label>
                <input
                  id="descripcion"
                  v-model="form.descripcion"
                  type="text"
                  placeholder="Descripción del período (se genera automáticamente)"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p class="mt-1 text-sm text-gray-500">
                  Descripción descriptiva del período. Se genera automáticamente basado en las fechas y tipo.
                </p>
              </div>
            </div>
          </div>

          <!-- Vista Previa del Período -->
          <div class="px-6 pb-6" v-if="form.fecha_inicio && form.fecha_fin && form.tipo">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Vista Previa del Período</h3>
            <div class="bg-gray-50 rounded-lg p-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Información Básica</h4>
                  <div class="space-y-2">
                    <div class="flex items-center">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                        getTipoColor(form.tipo)
                      ]">
                        {{ tipos.find(t => t.value === form.tipo)?.label }}
                      </span>
                      <span class="text-sm text-gray-900">{{ form.descripcion }}</span>
                    </div>
                  </div>
                </div>
                
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Fechas</h4>
                  <div class="space-y-1">
                    <p class="text-sm text-gray-900">
                      Inicio: {{ new Date(form.fecha_inicio).toLocaleDateString('es-CO') }}
                    </p>
                    <p class="text-sm text-gray-900">
                      Fin: {{ new Date(form.fecha_fin).toLocaleDateString('es-CO') }}
                    </p>
                  </div>
                </div>
                
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Estado</h4>
                  <span :class="[
                    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                    getEstadoColor(form.estado)
                  ]">
                    {{ estados.find(e => e.value === form.estado)?.label }}
                  </span>
                </div>
              </div>
              
              <!-- Cálculo de días -->
              <div class="mt-4 pt-4 border-t border-gray-200">
                <div class="flex items-center justify-between">
                  <div class="text-sm text-gray-600">
                    Duración del período: 
                    <span class="font-medium text-gray-900">
                      {{ Math.ceil((new Date(form.fecha_fin) - new Date(form.fecha_inicio)) / (1000 * 60 * 60 * 24)) }} días
                    </span>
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
                      <li>Las fechas deben estar dentro del mismo período fiscal</li>
                      <li>No se pueden crear períodos con fechas solapadas para la misma empresa</li>
                      <li>Los períodos en estado ABIERTO pueden recibir liquidaciones</li>
                      <li>Los períodos LIQUIDADOS están listos para cerrarse</li>
                      <li>Los períodos CERRADOS no pueden modificarse</li>
                      <li>Una vez creado, el período podrá usarse para generar nóminas</li>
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
              {{ form.processing ? 'Guardando...' : 'Crear Período' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Períodos Existentes -->
      <div v-if="form.empresa_id" class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Períodos Existentes en la Empresa</h3>
          <div class="text-center py-8">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m0 4h.01M12 21h4.01M16 20h4M4 12h.01M8 12h.01"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Períodos Registrados</h3>
            <p class="mt-1 text-sm text-gray-500">
              Consulte los períodos existentes para evitar solapamientos
            </p>
            <div class="mt-6">
              <Link :href="`/periodos-nomina?empresa_id=${form.empresa_id}`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                </svg>
                Ver Períodos Existentes
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
