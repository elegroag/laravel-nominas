<script setup lang="ts">
import { ref } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Props {
  clavesExistentes: string[]
}

const props = defineProps<Props>()

const form = useForm({
  clave: '',
  valor: 0,
  vigencia_ini: '',
  vigencia_fin: '',
  descripcion: '',
})

const submit = () => {
  form.post('/tabla-parametros', {
    onSuccess: () => {
      router.visit('/tabla-parametros')
    },
    onError: (errors) => {
      alert('Error al crear el parámetro. Verifique los datos.')
    }
  })
}

const cancelar = () => {
  router.visit('/tabla-parametros')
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
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Nuevo Parámetro</h1>
            <p class="mt-1 text-sm text-gray-600">
              Complete los datos para registrar un nuevo parámetro del sistema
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
                <div v-if="clavesExistentes.includes(form.clave)" class="mt-1 text-sm text-red-600">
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
                    Información importante
                  </h3>
                  <div class="mt-2 text-sm text-blue-700">
                    <ul class="list-disc list-inside space-y-1">
                      <li>La clave debe ser única en el sistema</li>
                      <li>El valor debe ser numérico con hasta 6 decimales</li>
                      <li>Las fechas de vigencia determinan cuándo el parámetro está activo</li>
                      <li>No se pueden crear parámetros con vigencias solapadas para la misma clave</li>
                      <li>Los parámetros se usan en cálculos de nómina y configuraciones del sistema</li>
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
              :disabled="form.processing || clavesExistentes.includes(form.clave)"
              class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v11a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              {{ form.processing ? 'Guardando...' : 'Crear Parámetro' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Parámetros Existentes -->
      <div v-if="clavesExistentes.length > 0" class="bg-white shadow rounded-lg mt-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">Parámetros Existentes</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="clave in clavesExistentes.slice(0, 9)"
              :key="clave"
              class="border border-gray-200 rounded-lg p-4 hover:bg-gray-50"
            >
              <div class="flex items-center justify-between">
                <div class="flex-1">
                  <p class="font-medium text-gray-900">{{ clave }}</p>
                  <p class="text-sm text-gray-500">Clave existente</p>
                </div>
                <div class="flex-shrink-0 ml-2">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                    En uso
                  </span>
                </div>
              </div>
            </div>
          </div>
          <div v-if="clavesExistentes.length > 9" class="mt-4 text-center">
            <Link href="/tabla-parametros" class="text-blue-600 hover:text-blue-800 text-sm">
              Ver todos los parámetros →
            </Link>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
