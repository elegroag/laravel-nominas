<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface TipoContrato {
  id: number
  codigo: string
  nombre: string
  aplica_prestaciones: boolean
  aplica_seguridad: boolean
  tipo?: string
  descripcion?: string
}

interface Props {
  tipoContrato: TipoContrato
}

const props = defineProps<Props>()

const form = useForm({
  codigo: props.tipoContrato.codigo,
  nombre: props.tipoContrato.nombre,
  aplica_prestaciones: props.tipoContrato.aplica_prestaciones,
  aplica_seguridad: props.tipoContrato.aplica_seguridad,
  tipo: props.tipoContrato.tipo || 'laboral',
  descripcion: props.tipoContrato.descripcion || '',
})

const tipos = [
  { value: 'laboral', label: 'Laboral' },
  { value: 'no_laboral', label: 'No Laboral' },
  { value: 'prestacion_servicios', label: 'Prestación de Servicios' },
  { value: 'termino_indefinido', label: 'Término Indefinido' },
  { value: 'termino_fijo', label: 'Término Fijo' },
]

const submit = () => {
  form.put(`/tipos-contrato/${props.tipoContrato.id}`, {
    onSuccess: () => {
      router.visit('/tipos-contrato')
    },
    onError: (errors) => {
      alert('Error al actualizar el tipo de contrato. Verifique los datos.')
    }
  })
}

const cancelar = () => {
  router.visit('/tipos-contrato')
}

const haCambiado = () => {
  return (
    form.codigo !== props.tipoContrato.codigo ||
    form.nombre !== props.tipoContrato.nombre ||
    form.aplica_prestaciones !== props.tipoContrato.aplica_prestaciones ||
    form.aplica_seguridad !== props.tipoContrato.aplica_seguridad ||
    form.tipo !== props.tipoContrato.tipo ||
    form.descripcion !== props.tipoContrato.descripcion
  )
}

const validarCodigo = () => {
  form.codigo = form.codigo.replace(/[^a-zA-Z0-9_-]/g, '').toUpperCase()
}

const getTipoColor = (tipo: string) => {
  switch (tipo) {
    case 'laboral': return 'bg-blue-100 text-blue-800'
    case 'no_laboral': return 'bg-gray-100 text-gray-800'
    case 'prestacion_servicios': return 'bg-purple-100 text-purple-800'
    case 'termino_indefinido': return 'bg-green-100 text-green-800'
    case 'termino_fijo': return 'bg-yellow-100 text-yellow-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const puedeEliminar = () => {
  // En una implementación real, esto verificaría si hay contratos asociados
  return true // Por ahora, permitimos la eliminación
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Tipo de Contrato</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique los datos del tipo de contrato seleccionado
            </p>
          </div>
          <Link href="/tipos-contrato" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
              <h3 class="text-sm font-medium text-blue-800">Tipo de Contrato Actual</h3>
              <p class="text-sm text-blue-700 mt-1">
                Editando: <strong>{{ tipoContrato.nombre }}</strong> (ID: {{ tipoContrato.id }})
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
              <!-- Código -->
              <div>
                <label for="codigo" class="block text-sm font-medium text-gray-700">
                  Código <span class="text-red-500">*</span>
                </label>
                <input
                  id="codigo"
                  v-model="form.codigo"
                  type="text"
                  placeholder="Ej: PREST, INDEF, FIJO, PRACT"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarCodigo"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Código único. Use letras mayúsculas y guiones bajos.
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
                  placeholder="Ej: Prestación de Servicios, Indefinido, Término Fijo"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Nombre descriptivo del tipo de contrato
                </p>
              </div>

              <!-- Tipo -->
              <div>
                <label for="tipo" class="block text-sm font-medium text-gray-700">
                  Tipo <span class="text-red-500">*</span>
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
                  Clasificación del tipo de contrato
                </p>
              </div>

              <!-- Descripción -->
              <div>
                <label for="descripcion" class="block text-sm font-medium text-gray-700">
                  Descripción
                </label>
                <textarea
                  id="descripcion"
                  v-model="form.descripcion"
                  rows="3"
                  placeholder="Descripción detallada del tipo de contrato"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                ></textarea>
                <p class="mt-1 text-sm text-gray-500">
                  Información adicional sobre el tipo de contrato
                </p>
              </div>

              <!-- Prestaciones -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Prestaciones Sociales
                </label>
                <div class="flex items-center">
                  <input
                    id="aplica_prestaciones"
                    v-model="form.aplica_prestaciones"
                    type="checkbox"
                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                  />
                  <label for="aplica_prestaciones" class="ml-2 block text-sm text-gray-900">
                    Aplica Prestaciones Sociales
                  </label>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Indica si este tipo de contrato aplica prestaciones sociales (cesantías, prima, etc.)
                </p>
              </div>

              <!-- Seguridad Social -->
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  Seguridad Social
                </label>
                <div class="flex items-center">
                  <input
                    id="aplica_seguridad"
                    v-model="form.aplica_seguridad"
                    type="checkbox"
                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                  />
                  <label for="aplica_seguridad" class="ml-2 block text-sm text-gray-900">
                    Aplica Seguridad Social
                  </label>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Indica si este tipo de contrato aplica cotizaciones de seguridad social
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
                    Ha realizado cambios en los datos del tipo de contrato. Asegúrese de guardar los cambios antes de salir.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Vista Previa -->
          <div class="px-6 pb-6" v-if="form.codigo || form.nombre">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Vista Previa</h3>
            <div class="bg-gray-50 rounded-lg p-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Información Básica</h4>
                  <div class="space-y-2">
                    <div class="flex items-center">
                      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2 bg-gray-100 text-gray-800">
                        {{ form.codigo }}
                      </span>
                      <span class="text-sm text-gray-900">{{ form.nombre }}</span>
                    </div>
                    <div>
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                        getTipoColor(form.tipo)
                      ]">
                        {{ tipos.find(t => t.value === form.tipo)?.label }}
                      </span>
                    </div>
                  </div>
                </div>
                
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Configuraciones</h4>
                  <div class="space-y-2">
                    <div class="flex items-center">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                        form.aplica_prestaciones ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ form.aplica_prestaciones ? 'Sí' : 'No' }}
                      </span>
                      <span class="text-sm text-gray-900">Prestaciones</span>
                    </div>
                    <div class="flex items-center">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                        form.aplica_seguridad ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                      ]">
                        {{ form.aplica_seguridad ? 'Sí' : 'No' }}
                      </span>
                      <span class="text-sm text-gray-900">Seguridad Social</span>
                    </div>
                  </div>
                </div>
                
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Descripción</h4>
                  <div class="text-sm text-gray-900">
                    {{ form.descripcion || 'Sin descripción' }}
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
                      <li>El cambio de código puede afectar referencias en contratos existentes</li>
                      <li>Las configuraciones de prestaciones y seguridad social afectan los cálculos de nómina</li>
                      <li>Los contratos de tipo laboral están sujetos al Código Sustantivo del Trabajo</li>
                      <li>Los contratos de prestación de servicios no tienen relación laboral</li>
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

      <!-- Estadísticas del Tipo de Contrato -->
      <div class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas Actuales</h3>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Código</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.codigo }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Prestaciones</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.aplica_prestaciones ? 'Aplica' : 'No Aplica' }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Seguridad Social</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.aplica_seguridad ? 'Aplica' : 'No Aplica' }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Tipo</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ tipoContrato.tipo || 'laboral' }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
