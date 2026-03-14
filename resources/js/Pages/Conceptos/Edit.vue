<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Concepto {
  id: number
  codigo: string
  nombre: string
  naturaleza: string
  tipo: string
  formula?: string
  base_calculo?: string
  afecta_ibc: boolean
  afecta_retfuente: boolean
  orden_calculo: number
  activo: boolean
}

interface Props {
  concepto: Concepto
  tipos: Record<string, string>
  naturalezas: Record<string, string>
  bases_calculo: Record<string, string>
}

const props = defineProps<Props>()

const form = useForm({
  codigo: props.concepto.codigo,
  nombre: props.concepto.nombre,
  naturaleza: props.concepto.naturaleza,
  tipo: props.concepto.tipo,
  formula: props.concepto.formula || '',
  base_calculo: props.concepto.base_calculo || '',
  afecta_ibc: props.concepto.afecta_ibc,
  afecta_retfuente: props.concepto.afecta_retfuente,
  orden_calculo: props.concepto.orden_calculo,
  activo: props.concepto.activo
})

const submit = () => {
  form.put(`/conceptos/${props.concepto.id}`, {
    onSuccess: () => {
      router.visit(`/conceptos/${props.concepto.id}`)
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  if (form.isDirty) {
    if (confirm('¿Está seguro de salir? Los cambios no guardados se perderán.')) {
      router.visit(`/conceptos/${props.concepto.id}`)
    }
  } else {
    router.visit(`/conceptos/${props.concepto.id}`)
  }
}

const validarCodigo = () => {
  form.codigo = form.codigo.toUpperCase().replace(/[^A-Z0-9_-]/g, '')
}

const validarNombre = () => {
  form.nombre = form.nombre.trim()
}

const validarOrden = () => {
  const orden = parseInt(form.orden_calculo.toString())
  if (isNaN(orden) || orden < 1) {
    form.orden_calculo = 100
  } else if (orden > 999) {
    form.orden_calculo = 999
  } else {
    form.orden_calculo = orden
  }
}

const tieneFormula = computed(() => form.formula.trim() !== '')
const tieneBaseCalculo = computed(() => form.base_calculo !== '')

const getNaturalezaColor = (naturaleza: string) => {
  return naturaleza === 'DEVENGADO' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
}

const getTipoIcon = (tipo: string) => {
  switch (tipo) {
    case 'SALARIAL': return 'currency-dollar'
    case 'NO_SALARIAL': return 'banknote'
    case 'SEGURIDAD_SOCIAL': return 'shield-check'
    case 'PRESTACION': return 'gift'
    case 'BONIFICACION': return 'star'
    default: return 'question-mark-circle'
  }
}

const getPreviewData = computed(() => {
  return {
    codigo: form.codigo || 'SIN_CODIGO',
    nombre: form.nombre || 'Sin nombre',
    naturaleza: props.naturalezas[form.naturaleza] || 'Sin naturaleza',
    tipo: props.tipos[form.tipo] || 'Sin tipo',
    base_calculo: props.bases_calculo[form.base_calculo] || 'Sin base',
    afecta_ibc: form.afecta_ibc,
    afecta_retfuente: form.afecta_retfuente,
    orden_calculo: form.orden_calculo,
    activo: form.activo
  }
})

const validarFormula = () => {
  if (!form.formula) return
  
  // Validación básica de fórmula
  const formula = form.formula
  const variables = formula.match(/\b[a-zA-Z_][a-zA-Z0-9_]*\b/g) || []
  
  // Verificar paréntesis balanceados
  const abiertos = (formula.match(/\(/g) || []).length
  const cerrados = (formula.match(/\)/g) || []).length
  
  if (abiertos !== cerrados) {
    alert('Error: Paréntesis no balanceados en la fórmula')
    return
  }
  
  // Verificar caracteres permitidos
  if (!/^[0-9+\-*\/().\s_a-zA-Z]+$/.test(formula)) {
    alert('Error: La fórmula contiene caracteres no permitidos')
    return
  }
  
  alert('Fórmula válida sintácticamente')
}

// Detectar cambios
const cambios = ref({
  codigo: false,
  nombre: false,
  naturaleza: false,
  tipo: false,
  formula: false,
  base_calculo: false,
  afecta_ibc: false,
  afecta_retfuente: false,
  orden_calculo: false,
  activo: false
})

watch(() => form.codigo, (newValue, oldValue) => {
  cambios.value.codigo = newValue !== props.concepto.codigo
})

watch(() => form.nombre, (newValue, oldValue) => {
  cambios.value.nombre = newValue !== props.concepto.nombre
})

watch(() => form.naturaleza, (newValue, oldValue) => {
  cambios.value.naturaleza = newValue !== props.concepto.naturaleza
})

watch(() => form.tipo, (newValue, oldValue) => {
  cambios.value.tipo = newValue !== props.concepto.tipo
})

watch(() => form.formula, (newValue, oldValue) => {
  cambios.value.formula = newValue !== (props.concepto.formula || '')
})

watch(() => form.base_calculo, (newValue, oldValue) => {
  cambios.value.base_calculo = newValue !== (props.concepto.base_calculo || '')
})

watch(() => form.afecta_ibc, (newValue, oldValue) => {
  cambios.value.afecta_ibc = newValue !== props.concepto.afecta_ibc
})

watch(() => form.afecta_retfuente, (newValue, oldValue) => {
  cambios.value.afecta_retfuente = newValue !== props.concepto.afecta_retfuente
})

watch(() => form.orden_calculo, (newValue, oldValue) => {
  cambios.value.orden_calculo = newValue !== props.concepto.orden_calculo
})

watch(() => form.activo, (newValue, oldValue) => {
  cambios.value.activo = newValue !== props.concepto.activo
})

const hayCambios = computed(() => {
  return Object.values(cambios.value).some(cambio => cambio)
})
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Concepto</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modificar el concepto: {{ concepto.nombre_con_codigo }}
            </p>
          </div>
          <Link :href="`/conceptos/${concepto.id}`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
                  <div class="mt-1 relative">
                    <input
                      id="codigo"
                      v-model="form.codigo"
                      type="text"
                      required
                      maxlength="30"
                      placeholder="Ej: SALARIO_BASE"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.codigo ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                      @input="validarCodigo"
                    />
                    <div v-if="cambios.codigo" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <p class="mt-1 text-xs text-gray-500">Solo letras mayúsculas, números, guiones y guiones bajos</p>
                  <div v-if="form.errors.codigo" class="mt-1 text-sm text-red-600">{{ form.errors.codigo }}</div>
                </div>

                <div>
                  <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre *</label>
                  <div class="mt-1 relative">
                    <input
                      id="nombre"
                      v-model="form.nombre"
                      type="text"
                      required
                      maxlength="150"
                      placeholder="Ej: Salario Básico"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.nombre ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                      @input="validarNombre"
                    />
                    <div v-if="cambios.nombre" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div v-if="form.errors.nombre" class="mt-1 text-sm text-red-600">{{ form.errors.nombre }}</div>
                </div>

                <div>
                  <label for="naturaleza" class="block text-sm font-medium text-gray-700">Naturaleza *</label>
                  <div class="mt-1 relative">
                    <select
                      id="naturaleza"
                      v-model="form.naturaleza"
                      required
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.naturaleza ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                    >
                      <option value="">Seleccione...</option>
                      <option v-for="(label, value) in naturalezas" :key="value" :value="value">
                        {{ label }}
                      </option>
                    </select>
                    <div v-if="cambios.naturaleza" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div v-if="form.errors.naturaleza" class="mt-1 text-sm text-red-600">{{ form.errors.naturaleza }}</div>
                </div>

                <div>
                  <label for="tipo" class="block text-sm font-medium text-gray-700">Tipo *</label>
                  <div class="mt-1 relative">
                    <select
                      id="tipo"
                      v-model="form.tipo"
                      required
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.tipo ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                    >
                      <option value="">Seleccione...</option>
                      <option v-for="(label, value) in tipos" :key="value" :value="value">
                        {{ label }}
                      </option>
                    </select>
                    <div v-if="cambios.tipo" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div v-if="form.errors.tipo" class="mt-1 text-sm text-red-600">{{ form.errors.tipo }}</div>
                </div>

                <div>
                  <label for="orden_calculo" class="block text-sm font-medium text-gray-700">Orden de Cálculo *</label>
                  <div class="mt-1 relative">
                    <input
                      id="orden_calculo"
                      v-model.number="form.orden_calculo"
                      type="number"
                      required
                      min="1"
                      max="999"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.orden_calculo ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                      @input="validarOrden"
                    />
                    <div v-if="cambios.orden_calculo" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <p class="mt-1 text-xs text-gray-500">Prioridad en el cálculo (1-999)</p>
                  <div v-if="form.errors.orden_calculo" class="mt-1 text-sm text-red-600">{{ form.errors.orden_calculo }}</div>
                </div>

                <div class="flex items-center">
                  <input
                    id="activo"
                    v-model="form.activo"
                    type="checkbox"
                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                  />
                  <label for="activo" class="ml-2 block text-sm text-gray-900">Activo</label>
                  <div v-if="cambios.activo" class="ml-2">
                    <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                  </div>
                </div>
              </div>
            </div>

            <!-- Configuración de Cálculo -->
            <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Configuración de Cálculo</h3>
              
              <div class="space-y-6">
                <div>
                  <label for="base_calculo" class="block text-sm font-medium text-gray-700">Base de Cálculo</label>
                  <div class="mt-1 relative">
                    <select
                      id="base_calculo"
                      v-model="form.base_calculo"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.base_calculo ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                    >
                      <option value="">Seleccione...</option>
                      <option v-for="(label, value) in bases_calculo" :key="value" :value="value">
                        {{ label }}
                      </option>
                    </select>
                    <div v-if="cambios.base_calculo" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <p class="mt-1 text-xs text-gray-500">Requerido si especifica una fórmula</p>
                  <div v-if="form.errors.base_calculo" class="mt-1 text-sm text-red-600">{{ form.errors.base_calculo }}</div>
                </div>

                <div>
                  <label for="formula" class="block text-sm font-medium text-gray-700">Fórmula</label>
                  <div class="mt-1 relative">
                    <textarea
                      id="formula"
                      v-model="form.formula"
                      rows="4"
                      maxlength="1000"
                      placeholder="Ej: SALARIO_BASE * 0.08"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.formula ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300'
                      ]"
                    ></textarea>
                    <div v-if="cambios.formula" class="absolute top-2 right-2">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="mt-2 flex justify-between">
                    <p class="text-xs text-gray-500">Operaciones permitidas: +, -, *, /, () y variables</p>
                    <button
                      type="button"
                      @click="validarFormula"
                      class="text-xs text-blue-600 hover:text-blue-800"
                    >
                      Validar Fórmula
                    </button>
                  </div>
                  <div v-if="form.errors.formula" class="mt-1 text-sm text-red-600">{{ form.errors.formula }}</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <div class="flex items-center">
                    <input
                      id="afecta_ibc"
                      v-model="form.afecta_ibc"
                      type="checkbox"
                      class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />
                    <label for="afecta_ibc" class="ml-2 block text-sm text-gray-900">Afecta IBC</label>
                    <div v-if="cambios.afecta_ibc" class="ml-2">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>

                  <div class="flex items-center">
                    <input
                      id="afecta_retfuente"
                      v-model="form.afecta_retfuente"
                      type="checkbox"
                      class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                    />
                    <label for="afecta_retfuente" class="ml-2 block text-sm text-gray-900">Afecta Retención en la Fuente</label>
                    <div v-if="cambios.afecta_retfuente" class="ml-2">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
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
                {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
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
                <div class="text-sm font-medium text-gray-900">{{ getPreviewData.codigo }}</div>
                <div class="text-lg font-semibold text-gray-900">{{ getPreviewData.nombre }}</div>
              </div>

              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="font-medium text-gray-700">Naturaleza:</span>
                  <div class="mt-1">
                    <span :class="getNaturalezaColor(form.naturaleza)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.naturaleza }}
                    </span>
                  </div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Tipo:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.tipo }}</div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Orden:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.orden_calculo }}</div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Estado:</span>
                  <div class="mt-1">
                    <span :class="getPreviewData.activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.activo ? 'Activo' : 'Inactivo' }}
                    </span>
                  </div>
                </div>
              </div>

              <div v-if="getPreviewData.base_calculo !== 'Sin base'" class="text-sm">
                <span class="font-medium text-gray-700">Base de Cálculo:</span>
                <div class="mt-1 text-gray-900">{{ getPreviewData.base_calculo }}</div>
              </div>

              <div v-if="tieneFormula" class="text-sm">
                <span class="font-medium text-gray-700">Fórmula:</span>
                <div class="mt-1 p-2 bg-gray-50 rounded text-xs font-mono text-gray-900">
                  {{ form.formula }}
                </div>
              </div>

              <div class="text-sm">
                <span class="font-medium text-gray-700">Afectaciones:</span>
                <div class="mt-1 space-y-1">
                  <div v-if="getPreviewData.afecta_ibc" class="flex items-center text-xs">
                    <svg class="w-3 h-3 mr-1 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Afecta IBC
                  </div>
                  <div v-if="getPreviewData.afecta_retfuente" class="flex items-center text-xs">
                    <svg class="w-3 h-3 mr-1 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Afecta Retención en la Fuente
                  </div>
                  <div v-if="!getPreviewData.afecta_ibc && !getPreviewData.afecta_retfuente" class="text-xs text-gray-500">
                    Sin afectaciones especiales
                  </div>
                </div>
              </div>

              <!-- Cambios detectados -->
              <div v-if="hayCambios" class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-yellow-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                  </svg>
                  <span class="text-sm font-medium text-yellow-800">Cambios detectados</span>
                </div>
                <p class="mt-1 text-xs text-yellow-700">Hay cambios sin guardar en el formulario</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
