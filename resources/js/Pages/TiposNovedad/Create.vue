<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Concepto {
  id: number
  codigo: string
  nombre: string
  naturaleza: string
  naturaleza_texto?: string
  tipo: string
}

interface Props {
  categorias: Record<string, string>
  conceptos: Concepto[]
}

const props = defineProps<Props>()

const form = useForm({
  codigo: '',
  nombre: '',
  categoria: '',
  concepto_id: '',
  requiere_soporte: false,
  descuenta_dias: false
})

const submit = () => {
  form.post('/tipos-novedad', {
    onSuccess: () => {
      router.visit('/tipos-novedad')
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  if (form.isDirty) {
    if (confirm('¿Está seguro de salir? Los cambios no guardados se perderán.')) {
      router.visit('/tipos-novedad')
    }
  } else {
    router.visit('/tipos-novedad')
  }
}

const validarCodigo = () => {
  form.codigo = form.codigo.toUpperCase().replace(/[^A-Z0-9_-]/g, '')
}

const validarNombre = () => {
  form.nombre = form.nombre.trim()
}

const getCategoriaColor = (categoria: string) => {
  switch (categoria) {
    case 'HE': return 'bg-blue-100 text-blue-800'
    case 'AUSENTISMO': return 'bg-red-100 text-red-800'
    case 'VACACIONES': return 'bg-green-100 text-green-800'
    case 'BONIFICACION': return 'bg-yellow-100 text-yellow-800'
    case 'DESCUENTO': return 'bg-orange-100 text-orange-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getCategoriaIcon = (categoria: string) => {
  switch (categoria) {
    case 'HE': return 'clock'
    case 'AUSENTISMO': return 'user-x'
    case 'VACACIONES': return 'calendar-days'
    case 'BONIFICACION': return 'star'
    case 'DESCUENTO': return 'minus-circle'
    default: return 'question-mark-circle'
  }
}

const getConceptosSugeridos = computed(() => {
  if (!form.categoria) return []
  
  return props.conceptos.filter(concepto => {
    switch (form.categoria) {
      case 'HE':
        return concepto.naturaleza === 'DEVENGADO' && concepto.tipo === 'SALARIAL'
      case 'AUSENTISMO':
      case 'DESCUENTO':
        return concepto.naturaleza === 'DEDUCCION'
      case 'VACACIONES':
        return concepto.naturaleza === 'DEVENGADO' && concepto.tipo === 'PRESTACION'
      case 'BONIFICACION':
        return concepto.naturaleza === 'DEVENGADO' && concepto.tipo === 'BONIFICACION'
      default:
        return false
    }
  })
})

const getConceptoSeleccionado = computed(() => {
  return props.conceptos.find(c => c.id === parseInt(form.concepto_id))
})

const getPreviewData = computed(() => {
  const categoria = props.categorias[form.categoria]
  const concepto = getConceptoSeleccionado.value
  
  return {
    codigo: form.codigo || 'SIN_CODIGO',
    nombre: form.nombre || 'Sin nombre',
    categoria: categoria || 'Sin categoría',
    concepto: concepto ? `${concepto.codigo} - ${concepto.nombre}` : 'Sin concepto',
    requiere_soporte: form.requiere_soporte,
    descuenta_dias: form.descuenta_dias,
    naturaleza: concepto ? concepto.naturaleza_texto : 'Sin naturaleza'
  }
})

const esHorasExtra = computed(() => form.categoria === 'HE')
const esAusentismo = computed(() => form.categoria === 'AUSENTISMO')
const esVacacion = computed(() => form.categoria === 'VACACIONES')
const esBonificacion = computed(() => form.categoria === 'BONIFICACION')
const esDescuento = computed(() => form.categoria === 'DESCUENTO')

// Auto-seleccionar concepto sugerido cuando cambia la categoría
const seleccionarConceptoSugerido = () => {
  const sugeridos = getConceptosSugeridos.value
  if (sugeridos.length === 1) {
    form.concepto_id = sugeridos[0].id.toString()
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
            <h1 class="text-2xl font-semibold text-gray-900">Nuevo Tipo de Novedad</h1>
            <p class="mt-1 text-sm text-gray-600">
              Crear un nuevo tipo de novedad para el sistema
            </p>
          </div>
          <Link href="/tipos-novedad" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver
          </Link>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form -->
        <div class="lg:col-span-2">
          <form @submit.prevent="submit" class="space-y-6">
            <!-- Información Básica -->
            <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Información Básica</h3>
              
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label for="codigo" class="block text-sm font-medium text-gray-700">Código *</label>
                  <input
                    id="codigo"
                    v-model="form.codigo"
                    type="text"
                    required
                    maxlength="30"
                    placeholder="Ej: HE_DOBLE"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    @input="validarCodigo"
                  />
                  <p class="mt-1 text-xs text-gray-500">Solo letras mayúsculas, números, guiones y guiones bajos</p>
                  <div v-if="form.errors.codigo" class="mt-1 text-sm text-red-600">{{ form.errors.codigo }}</div>
                </div>

                <div>
                  <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre *</label>
                  <input
                    id="nombre"
                    v-model="form.nombre"
                    type="text"
                    required
                    maxlength="150"
                    placeholder="Ej: Hora Extra Doble"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    @input="validarNombre"
                  />
                  <div v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">{{ form.errors.nombre }}</div>
                </div>

                <div>
                  <label for="categoria" class="block text-sm font-medium text-gray-700">Categoría *</label>
                  <select
                    id="categoria"
                    v-model="form.categoria"
                    required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    @change="seleccionarConceptoSugerido"
                  >
                    <option value="">Seleccione...</option>
                    <option v-for="(label, value) in categorias" :key="value" :value="value">
                      {{ label }}
                    </option>
                  </select>
                  <div v-if="form.errors.categoria" class="mt-1 text-sm text-red-600">{{ form.errors.categoria }}</div>
                </div>

                <div>
                  <label for="concepto_id" class="block text-sm font-medium text-gray-700">Concepto Asociado</label>
                  <select
                    id="concepto_id"
                    v-model="form.concepto_id"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  >
                    <option value="">Seleccione...</option>
                    <option v-for="concepto in getConceptosSugeridos" :key="concepto.id" :value="concepto.id">
                      {{ concepto.codigo }} - {{ concepto.nombre }} ({{ concepto.naturaleza_texto }})
                    </option>
                  </select>
                  <p class="mt-1 text-xs text-gray-500">
                    <span v-if="esHorasExtra">Opcional para horas extra</span>
                    <span v-else-if="esAusentismo || esDescuento">Requerido para ausentismos y descuentos</span>
                    <span v-else-if="esVacacion">Requerido para vacaciones</span>
                    <span v-else-if="esBonificacion">Requerido para bonificaciones</span>
                    <span v-else>Seleccione una categoría primero</span>
                  </p>
                  <div v-if="form.errors.concepto_id" class="mt-1 text-sm text-red-600">{{ form.errors.concepto_id }}</div>
                </div>
              </div>

              <!-- Información de la Categoría Seleccionada -->
              <div v-if="form.categoria" class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-md">
                <h4 class="text-sm font-medium text-blue-900 mb-2">Información de la Categoría</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                  <div>
                    <span class="font-medium text-blue-700">Categoría:</span>
                    <div class="mt-1">
                      <span :class="getCategoriaColor(form.categoria)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                        {{ categorias[form.categoria] }}
                      </span>
                    </div>
                  </div>
                  <div>
                    <span class="font-medium text-blue-700">Conceptos sugeridos:</span>
                    <div class="mt-1 text-blue-900">{{ getConceptosSugeridos.length }} disponibles</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Características -->
            <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Características</h3>
              
              <div class="space-y-4">
                <div class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
                  <div class="flex">
                    <div class="flex-shrink-0">
                      <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </div>
                    <div class="ml-3">
                      <h3 class="text-sm font-medium text-yellow-800">Información sobre características</h3>
                      <div class="mt-2 text-sm text-yellow-700">
                        <p>Estas características definen el comportamiento del tipo de novedad en el sistema:</p>
                        <ul class="mt-1 list-disc list-inside">
                          <li><strong>Requiere soporte:</strong> El usuario debe adjuntar documentos</li>
                          <li><strong>Descuenta días:</strong> Afecta el conteo de días trabajados</li>
                        </ul>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div class="flex items-center">
                    <input
                      id="requiere_soporte"
                      v-model="form.requiere_soporte"
                      type="checkbox"
                      class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />
                    <label for="requiere_soporte" class="ml-2 block text-sm text-gray-900">
                      <div class="font-medium">Requiere Soporte</div>
                      <div class="text-gray-500">Se debe adjuntar documentación</div>
                    </label>
                  </div>

                  <div class="flex items-center">
                    <input
                      id="descuenta_dias"
                      v-model="form.descuenta_dias"
                      type="checkbox"
                      class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />
                    <label for="descuenta_dias" class="ml-2 block text-sm text-gray-900">
                      <div class="font-medium">Descuenta Días</div>
                      <div class="text-gray-500">Afecta días trabajados</div>
                    </label>
                  </div>
                </div>

                <!-- Recomendaciones por categoría -->
                <div v-if="form.categoria" class="bg-gray-50 border border-gray-200 rounded-md p-4">
                  <h4 class="text-sm font-medium text-gray-900 mb-2">Recomendaciones para {{ categorias[form.categoria] }}</h4>
                  <div class="text-sm text-gray-700">
                    <div v-if="esHorasExtra">
                      <p>• Generalmente no requiere concepto asociado (se calcula automáticamente)</p>
                      <p>• No descuenta días trabajados</p>
                      <p>• Puede requerir soporte según políticas de la empresa</p>
                    </div>
                    <div v-else-if="esAusentismo">
                      <p>• Requiere concepto de deducción asociado</p>
                      <p>• Generalmente descuenta días trabajados</p>
                      <p>• Siempre requiere soporte documental</p>
                    </div>
                    <div v-else-if="esVacacion">
                      <p>• Requiere concepto de devengado (prestación)</p>
                      <p>• No descuenta días trabajados</p>
                      <p>• Requiere soporte (solicitud de vacaciones)</p>
                    </div>
                    <div v-else-if="esBonificacion">
                      <p>• Requiere concepto de devengado (bonificación)</p>
                      <p>• No descuenta días trabajados</p>
                      <p>• Puede requerir soporte según el tipo</p>
                    </div>
                    <div v-else-if="esDescuento">
                      <p>• Requiere concepto de deducción asociado</p>
                      <p>• Generalmente no descuenta días</p>
                      <p>• Puede requerir soporte según el descuento</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-3">
              <button
                type="button"
                @click="cancelar"
                class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
              >
                Cancelar
              </button>
              <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50"
              >
                <svg v-if="form.processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                {{ form.processing ? 'Guardando...' : 'Guardar Tipo de Novedad' }}
              </button>
            </div>
          </form>
        </div>

        <!-- Preview -->
        <div class="lg:col-span-1">
          <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6 sticky top-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Vista Previa</h3>
            
            <div class="space-y-4">
              <div class="border-l-4 border-blue-500 pl-4">
                <div class="text-sm font-medium text-gray-900">Tipo de Novedad</div>
                <div class="text-lg font-semibold text-gray-900">{{ getPreviewData.codigo }}</div>
                <div class="text-sm text-gray-500">{{ getPreviewData.nombre }}</div>
              </div>

              <div class="grid grid-cols-1 gap-4 text-sm">
                <div>
                  <span class="font-medium text-gray-700">Categoría:</span>
                  <div class="mt-1">
                    <span :class="getCategoriaColor(form.categoria)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.categoria }}
                    </span>
                  </div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Concepto:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.concepto }}</div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Naturaleza:</span>
                  <div class="mt-1">
                    <span v-if="getPreviewData.naturaleza !== 'Sin naturaleza'" :class="getPreviewData.naturaleza === 'DEVENGADO' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.naturaleza }}
                    </span>
                    <span v-else class="text-gray-400">Sin naturaleza</span>
                  </div>
                </div>
              </div>

              <div class="text-sm">
                <span class="font-medium text-gray-700">Características:</span>
                <div class="mt-1 space-y-1">
                  <div v-if="getPreviewData.requiere_soporte" class="flex items-center text-xs">
                    <svg class="w-3 h-3 mr-1 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    Requiere soporte
                  </div>
                  <div v-if="getPreviewData.descuenta_dias" class="flex items-center text-xs">
                    <svg class="w-3 h-3 mr-1 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Descuenta días
                  </div>
                  <div v-if="!getPreviewData.requiere_soporte && !getPreviewData.descuenta_dias" class="text-xs text-gray-500">
                    Sin características especiales
                  </div>
                </div>
              </div>

              <!-- Validaciones -->
              <div v-if="!form.codigo || !form.nombre || !form.categoria" class="mt-4 p-3 bg-red-50 border border-red-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <span class="text-sm font-medium text-red-800">Información incompleta</span>
                </div>
                <p class="mt-1 text-xs text-red-700">Complete los campos obligatorios</p>
              </div>

              <div v-else class="mt-4 p-3 bg-green-50 border border-green-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <span class="text-sm font-medium text-green-800">Información completa</span>
                </div>
                <p class="mt-1 text-xs text-green-700">El tipo de novedad está listo para guardar</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
