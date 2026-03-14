<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface TablaParametro {
  id: number
  clave: string
  valor: number
  vigencia_ini: string
  vigencia_fin: string
  descripcion?: string
}

interface Props {
  parametro: TablaParametro
  clavesExistentes: string[]
}

const props = defineProps<Props>()

const form = useForm({
  clave: props.parametro.clave,
  valor: props.parametro.valor,
  vigencia_ini: props.parametro.vigencia_ini,
  vigencia_fin: props.parametro.vigencia_fin,
  descripcion: props.parametro.descripcion || '',
})

const submit = () => {
  form.put(`/tabla-parametros/${props.parametro.id}`, {
    onSuccess: () => {
      router.visit('/tabla-parametros')
    },
    onError: (errors) => {
      alert('Error al actualizar el parámetro. Verifique los datos.')
    }
  })
}

const cancelar = () => {
  router.visit('/tabla-parametros')
}

const haCambiado = () => {
  return (
    form.clave !== props.parametro.clave ||
    form.valor !== props.parametro.valor ||
    form.vigencia_ini !== props.parametro.vigencia_ini ||
    form.vigencia_fin !== props.parametro.vigencia_fin ||
    form.descripcion !== props.parametro.descripcion
  )
}

const validarClave = () => {
  form.clave = form.clave.replace(/[^a-zA-Z0-9_-]/g, '').toUpperCase()
}

const validarValor = () => {
  // Asegurarse que sea un número con hasta 6 decimales
  const valor = parseFloat(form.valor.toString())
  if (!isNaN(valor)) {
    form.valor = Math.round(valor * 1000000) / 1000000
  }
}

const getFechaMinima = () => {
  const today = new Date()
  return today.toISOString().split('T')[0]
}

const getFechaMaxima = () => {
  const today = new Date()
  const maxDate = new Date(today.setFullYear(today.getFullYear() + 10))
  return maxDate.toISOString().split('T')[0]
}

const validarFechas = () => {
  if (form.vigencia_ini && form.vigencia_fin) {
    const inicio = new Date(form.vigencia_ini)
    const fin = new Date(form.vigencia_fin)
    
    if (fin <= inicio) {
      alert('La fecha fin debe ser posterior a la fecha inicio')
      form.vigencia_fin = ''
    }
  }
}

const getEstadoVigencia = () => {
  if (!form.vigencia_ini || !form.vigencia_fin) return 'incompleto'
  
  const today = new Date()
  const inicio = new Date(form.vigencia_ini)
  const fin = new Date(form.vigencia_fin)
  
  if (today < inicio) return 'futuro'
  if (today > fin) return 'vencido'
  return 'vigente'
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'vigente': return 'bg-green-100 text-green-800'
    case 'futuro': return 'bg-blue-100 text-blue-800'
    case 'vencido': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getDiasVigencia = () => {
  if (!form.vigencia_ini || !form.vigencia_fin) return 0
  
  const inicio = new Date(form.vigencia_ini)
  const fin = new Date(form.vigencia_fin)
  
  return Math.ceil((fin - inicio) / (1000 * 60 * 60 * 24))
}

const claveDisponible = () => {
  // La clave está disponible si no está en las claves existentes o si es la misma del parámetro actual
  return !props.clavesExistentes.includes(form.clave) || form.clave === props.parametro.clave
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Parámetro</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique los datos del parámetro seleccionado
            </p>
          </div>
          <Link href="/tabla-parametros" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
              <h3 class="text-sm font-medium text-blue-800">Parámetro Actual</h3>
              <p class="text-sm text-blue-700 mt-1">
                Editando: <strong>{{ parametro.clave }}</strong> (ID: {{ parametro.id }})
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
              <!-- Clave -->
              <div>
                <label for="clave" class="block text-sm font-medium text-gray-700">
                  Clave <span class="text-red-500">*</span>
                </label>
                <input
                  id="clave"
                  v-model="form.clave"
                  type="text"
                  placeholder="Ej: SALARIO_MINIMO, AUX_TRANSPORTE, SMMLV"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarClave"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Clave única. Use letras mayúsculas y guiones bajos.
                </p>
                <div v-if="!claveDisponible()" class="mt-1 text-sm text-red-600">
                  Esta clave ya existe
                </div>
              </div>

              <!-- Valor -->
              <div>
                <label for="valor" class="block text-sm font-medium text-gray-700">
                  Valor <span class="text-red-500">*</span>
                </label>
                <input
                  id="valor"
                  v-model="form.valor"
                  type="number"
                  step="0.000001"
                  placeholder="Ej: 1300000, 140606, 0.08"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarValor"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Valor numérico del parámetro (hasta 6 decimales)
                </p>
              </div>

              <!-- Vigencia Inicio -->
              <div>
                <label for="vigencia_ini" class="block text-sm font-medium text-gray-700">
                  Vigencia Inicio <span class="text-red-500">*</span>
                </label>
                <input
                  id="vigencia_ini"
                  v-model="form.vigencia_ini"
                  type="date"
                  :min="getFechaMinima()"
                  :max="getFechaMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Fecha de inicio de vigencia del parámetro
                </p>
              </div>

              <!-- Vigencia Fin -->
              <div>
                <label for="vigencia_fin" class="block text-sm font-medium text-gray-700">
                  Vigencia Fin <span class="text-red-500">*</span>
                </label>
                <input
                  id="vigencia_fin"
                  v-model="form.vigencia_fin"
                  type="date"
                  :min="form.vigencia_ini || getFechaMinima()"
                  :max="getFechaMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarFechas"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Fecha de fin de vigencia del parámetro
                </p>
              </div>

              <!-- Descripción -->
              <div class="md:col-span-2">
                <label for="descripcion" class="block text-sm font-medium text-gray-700">
                  Descripción
                </label>
                <textarea
                  id="descripcion"
                  v-model="form.descripcion"
                  rows="3"
                  placeholder="Descripción detallada del parámetro"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                ></textarea>
                <p class="mt-1 text-sm text-gray-500">
                  Información adicional sobre el parámetro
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
                    Ha realizado cambios en los datos del parámetro. Asegúrese de guardar los cambios antes de salir.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Vista Previa -->
          <div class="px-6 pb-6" v-if="form.clave || form.valor || form.vigencia_ini">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Vista Previa</h3>
            <div class="bg-gray-50 rounded-lg p-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Información Básica</h4>
                  <div class="space-y-2">
                    <div class="flex items-center">
                      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2 bg-gray-100 text-gray-800">
                        {{ form.clave }}
                      </span>
                      <span class="text-sm text-gray-900">Valor: {{ form.valor }}</span>
                    </div>
                  </div>
                </div>
                
                <div>
                  <h4 class="text-sm font-medium text-gray-500 mb-2">Vigencia</h4>
                  <div class="space-y-2">
                    <div class="flex items-center">
                      <span :class="[
                        'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                        getEstadoColor(getEstadoVigencia())
                      ]">
                        {{ getEstadoVigencia().toUpperCase() }}
                      </span>
                    </div>
                    <div class="text-sm text-gray-900">
                      {{ form.vigencia_ini ? new Date(form.vigencia_ini).toLocaleDateString('es-CO') : 'Sin fecha' }} - 
                      {{ form.vigencia_fin ? new Date(form.vigencia_fin).toLocaleDateString('es-CO') : 'Sin fecha' }}
                    </div>
                    <div class="text-sm text-gray-500">
                      Duración: {{ getDiasVigencia() }} días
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
                      <li>El cambio de clave puede afectar referencias en cálculos del sistema</li>
                      <li>El cambio de valor afectará todos los cálculos que usen este parámetro</li>
                      <li>Las fechas de vigencia determinan cuándo el parámetro está activo</li>
                      <li>No se pueden crear parámetros con vigencias solapadas para la misma clave</li>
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
              :disabled="form.processing || !haCambiado() || !claveDisponible()"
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

      <!-- Estadísticas del Parámetro -->
      <div class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Estadísticas Actuales</h3>
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"></path>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Clave</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ parametro.clave }}</p>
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
                  <p class="text-sm font-medium text-gray-600">Valor</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ parametro.valor }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Vigencia Inicio</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ parametro.vigencia_ini }}</p>
                </div>
              </div>
            </div>
            
            <div class="bg-gray-50 rounded-lg p-4">
              <div class="flex items-center">
                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="ml-4">
                  <p class="text-sm font-medium text-gray-600">Vigencia Fin</p>
                  <p class="text-2xl font-semibold text-gray-900">{{ parametro.vigencia_fin }}</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
