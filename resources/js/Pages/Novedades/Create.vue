<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empleado {
  id: number
  nombre_completo: string
  documento: string
  contrato?: {
    id: number
    fecha_inicio: string
    fecha_fin?: string
    salario: number
  }
}

interface TipoNovedad {
  id: number
  codigo: string
  nombre: string
  categoria: string
  categoria_texto?: string
  requiere_soporte: boolean
  descuenta_dias: boolean
  concepto?: {
    id: number
    codigo: string
    nombre: string
    naturaleza: string
    naturaleza_texto?: string
  }
}

interface PeriodoNomina {
  id: number
  nombre: string
  fecha_inicio: string
  fecha_fin: string
  estado: string
}

interface Props {
  empleados: Empleado[]
  tiposNovedad: TipoNovedad[]
  periodosNomina: PeriodoNomina[]
}

const props = defineProps<Props>()

const form = useForm({
  contrato_id: '',
  tipo_novedad_id: '',
  periodo_nomina_id: '',
  fecha_inicio: '',
  fecha_fin: '',
  cantidad: '',
  valor: '',
  observaciones: '',
  soporte_file: null as File | null
})

const submit = () => {
  form.post('/novedades', {
    onSuccess: () => {
      router.visit('/novedades')
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  if (form.isDirty) {
    if (confirm('¿Está seguro de salir? Los cambios no guardados se perderán.')) {
      router.visit('/novedades')
    }
  } else {
    router.visit('/novedades')
  }
}

const empleadoSeleccionado = computed(() => {
  return props.empleados.find(e => e.id === parseInt(form.contrato_id))
})

const tipoNovedadSeleccionado = computed(() => {
  return props.tiposNovedad.find(t => t.id === parseInt(form.tipo_novedad_id))
})

const periodoSeleccionado = computed(() => {
  return props.periodosNomina.find(p => p.id === parseInt(form.periodo_nomina_id))
})

const esHorasExtra = computed(() => tipoNovedadSeleccionado.value?.categoria === 'HE')
const esVacacion = computed(() => tipoNovedadSeleccionado.value?.categoria === 'VACACIONES')
const esAusentismo = computed(() => tipoNovedadSeleccionado.value?.categoria === 'AUSENTISMO')
const esBonificacion = computed(() => tipoNovedadSeleccionado.value?.categoria === 'BONIFICACION')
const esDescuento = computed(() => tipoNovedadSeleccionado.value?.categoria === 'DESCUENTO')

const requiereValorManual = computed(() => {
  return esBonificacion.value || esDescuento.value
})

const requiereCantidad = computed(() => {
  return esHorasExtra.value
})

const requiereFechas = computed(() => {
  return !esHorasExtra.value
})

const calcularValor = () => {
  if (!esHorasExtra.value || !form.cantidad || !empleadoSeleccionado.value?.contrato) {
    return
  }

  const cantidad = parseFloat(form.cantidad)
  const salario = empleadoSeleccionado.value.contrato.salario
  
  // Cálculo de horas extra (ejemplo: valor hora = salario/240 * 1.25)
  const valorHora = salario / 240
  const factor = 1.25 // Factor para horas extra dobles (ejemplo)
  
  form.valor = (valorHora * cantidad * factor).toFixed(2)
}

const validarFechas = () => {
  if (form.fecha_inicio && form.fecha_fin) {
    const inicio = new Date(form.fecha_inicio)
    const fin = new Date(form.fecha_fin)
    
    if (fin < inicio) {
      alert('La fecha fin no puede ser anterior a la fecha inicio')
      form.fecha_fin = ''
    }
  }
}

const validarPeriodo = () => {
  if (form.fecha_inicio && periodoSeleccionado.value) {
    const fechaNovedad = new Date(form.fecha_inicio)
    const inicioPeriodo = new Date(periodoSeleccionado.value.fecha_inicio)
    const finPeriodo = new Date(periodoSeleccionado.value.fecha_fin)
    
    if (fechaNovedad < inicioPeriodo || fechaNovedad > finPeriodo) {
      alert('La fecha de la novedad debe estar dentro del período seleccionado')
      form.fecha_inicio = ''
    }
  }
}

const getPreviewData = computed(() => {
  const empleado = empleadoSeleccionado.value
  const tipo = tipoNovedadSeleccionado.value
  const periodo = periodoSeleccionado.value
  
  return {
    empleado: empleado ? empleado.nombre_completo : 'Sin empleado',
    documento: empleado ? empleado.documento : 'Sin documento',
    tipo: tipo ? tipo.nombre : 'Sin tipo',
    categoria: tipo ? tipo.categoria_texto : 'Sin categoría',
    periodo: periodo ? periodo.nombre : 'Sin período',
    fecha_inicio: form.fecha_inicio || 'Sin fecha',
    fecha_fin: form.fecha_fin || 'Sin fecha',
    cantidad: form.cantidad || 'Sin cantidad',
    valor: form.valor ? parseFloat(form.valor) : 0,
    valor_formateado: form.valor ? new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP' }).format(parseFloat(form.valor)) : 'Sin valor',
    observaciones: form.observaciones || 'Sin observaciones',
    requiere_soporte: tipo?.requiere_soporte || false,
    tiene_soporte: !!form.soporte_file
  }
})

// Auto-cálculo cuando cambia la cantidad
watch(() => form.cantidad, () => {
  if (esHorasExtra.value) {
    calcularValor()
  }
})

// Validación de período cuando cambia la fecha
watch(() => form.fecha_inicio, () => {
  if (requiereFechas.value) {
    validarPeriodo()
  }
})

watch(() => form.fecha_fin, () => {
  if (requiereFechas.value) {
    validarFechas()
  }
})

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

const getNaturalezaColor = (naturaleza: string) => {
  return naturaleza === 'DEVENGADO' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 2
  }).format(valor)
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Nueva Novedad</h1>
            <p class="mt-1 text-sm text-gray-600">
              Registrar una nueva novedad para un empleado
            </p>
          </div>
          <Link href="/novedades" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
            <!-- Selección Básica -->
            <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Información Básica</h3>
              
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                  <label for="contrato_id" class="block text-sm font-medium text-gray-700">Empleado *</label>
                  <select
                    id="contrato_id"
                    v-model="form.contrato_id"
                    required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  >
                    <option value="">Seleccione un empleado...</option>
                    <option v-for="empleado in empleados" :key="empleado.id" :value="empleado.id">
                      {{ empleado.nombre_completo }} - {{ empleado.documento }}
                    </option>
                  </select>
                  <div v-if="form.errors.contrato_id" class="mt-1 text-sm text-red-600">{{ form.errors.contrato_id }}</div>
                </div>

                <div>
                  <label for="tipo_novedad_id" class="block text-sm font-medium text-gray-700">Tipo de Novedad *</label>
                  <select
                    id="tipo_novedad_id"
                    v-model="form.tipo_novedad_id"
                    required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  >
                    <option value="">Seleccione un tipo...</option>
                    <option v-for="tipo in tiposNovedad" :key="tipo.id" :value="tipo.id">
                      {{ tipo.codigo }} - {{ tipo.nombre }}
                    </option>
                  </select>
                  <div v-if="form.errors.tipo_novedad_id" class="mt-1 text-sm text-red-600">{{ form.errors.tipo_novedad_id }}</div>
                </div>

                <div>
                  <label for="periodo_nomina_id" class="block text-sm font-medium text-gray-700">Período de Nómina *</label>
                  <select
                    id="periodo_nomina_id"
                    v-model="form.periodo_nomina_id"
                    required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  >
                    <option value="">Seleccione un período...</option>
                    <option v-for="periodo in periodosNomina" :key="periodo.id" :value="periodo.id">
                      {{ periodo.nombre }} ({{ periodo.estado }})
                    </option>
                  </select>
                  <div v-if="form.errors.periodo_nomina_id" class="mt-1 text-sm text-red-600">{{ form.errors.periodo_nomina_id }}</div>
                </div>
              </div>

              <!-- Información del Empleado y Tipo -->
              <div v-if="empleadoSeleccionado" class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-md">
                <h4 class="text-sm font-medium text-blue-900 mb-2">Información del Empleado</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                  <div>
                    <span class="font-medium text-blue-700">Salario:</span>
                    <span class="text-blue-900 ml-1">{{ formatearMoneda(empleadoSeleccionado.contrato?.salario || 0) }}</span>
                  </div>
                  <div>
                    <span class="font-medium text-blue-700">Contrato:</span>
                    <span class="text-blue-900 ml-1">{{ formatearFecha(empleadoSeleccionado.contrato?.fecha_inicio || '') }}</span>
                  </div>
                </div>
              </div>

              <div v-if="tipoNovedadSeleccionado" class="mt-4 p-4 bg-green-50 border border-green-200 rounded-md">
                <h4 class="text-sm font-medium text-green-900 mb-2">Información del Tipo de Novedad</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                  <div>
                    <span class="font-medium text-green-700">Categoría:</span>
                    <div class="mt-1">
                      <span :class="getCategoriaColor(tipoNovedadSeleccionado.categoria)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                        {{ tipoNovedadSeleccionado.categoria_texto }}
                      </span>
                    </div>
                  </div>
                  <div>
                    <span class="font-medium text-green-700">Concepto:</span>
                    <div class="mt-1">
                      <span v-if="tipoNovedadSeleccionado.concepto" :class="getNaturalezaColor(tipoNovedadSeleccionado.concepto.naturaleza)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                        {{ tipoNovedadSeleccionado.concepto.nombre }}
                      </span>
                      <span v-else class="text-gray-500">Sin concepto asociado</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Detalles de la Novedad -->
            <div class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Detalles de la Novedad</h3>
              
              <div class="space-y-6">
                <!-- Fechas -->
                <div v-if="requiereFechas">
                  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                      <label for="fecha_inicio" class="block text-sm font-medium text-gray-700">Fecha Inicio *</label>
                      <input
                        id="fecha_inicio"
                        v-model="form.fecha_inicio"
                        type="date"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                      />
                      <div v-if="form.errors.fecha_inicio" class="mt-1 text-sm text-red-600">{{ form.errors.fecha_inicio }}</div>
                    </div>

                    <div>
                      <label for="fecha_fin" class="block text-sm font-medium text-gray-700">Fecha Fin</label>
                      <input
                        id="fecha_fin"
                        v-model="form.fecha_fin"
                        type="date"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                      />
                      <p class="mt-1 text-xs text-gray-500">
                        <span v-if="esVacacion">Opcional para vacaciones</span>
                        <span v-else-if="esAusentismo">Opcional para ausentismos</span>
                        <span v-else>Según el tipo de novedad</span>
                      </p>
                      <div v-if="form.errors.fecha_fin" class="mt-1 text-sm text-red-600">{{ form.errors.fecha_fin }}</div>
                    </div>
                  </div>
                </div>

                <!-- Cantidad (para horas extra) -->
                <div v-if="requiereCantidad">
                  <label for="cantidad" class="block text-sm font-medium text-gray-700">Cantidad de Horas *</label>
                  <input
                    id="cantidad"
                    v-model="form.cantidad"
                    type="number"
                    step="0.5"
                    min="0.5"
                    max="12"
                    required
                    placeholder="Ej: 2.5"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  />
                  <p class="mt-1 text-xs text-gray-500">Número de horas extra trabajadas</p>
                  <div v-if="form.errors.cantidad" class="mt-1 text-sm text-red-600">{{ form.errors.cantidad }}</div>
                </div>

                <!-- Valor (para bonificaciones y descuentos) -->
                <div v-if="requiereValorManual">
                  <label for="valor" class="block text-sm font-medium text-gray-700">Valor *</label>
                  <div class="mt-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                      <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                      </svg>
                    </div>
                    <input
                      id="valor"
                      v-model="form.valor"
                      type="number"
                      step="0.01"
                      min="0"
                      required
                      placeholder="0.00"
                      class="mt-1 block w-full pl-10 pr-12 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                      <span class="text-gray-500 text-sm">COP</span>
                    </div>
                  </div>
                  <p class="mt-1 text-xs text-gray-500">
                    <span v-if="esBonificacion">Valor de la bonificación</span>
                    <span v-else-if="esDescuento">Valor del descuento</span>
                  </p>
                  <div v-if="form.errors.valor" class="mt-1 text-sm text-red-600">{{ form.errors.valor }}</div>
                </div>

                <!-- Valor calculado (para horas extra) -->
                <div v-if="esHorasExtra && form.valor">
                  <label class="block text-sm font-medium text-gray-700">Valor Calculado</label>
                  <div class="mt-1 p-3 bg-green-50 border border-green-200 rounded-md">
                    <div class="text-2xl font-bold text-green-900">{{ formatearMoneda(parseFloat(form.valor)) }}</div>
                    <div class="text-xs text-green-700 mt-1">Basado en {{ form.cantidad }} horas y salario de ${{ formatearMoneda(empleadoSeleccionado?.contrato?.salario || 0) }}</div>
                  </div>
                </div>

                <!-- Observaciones -->
                <div>
                  <label for="observaciones" class="block text-sm font-medium text-gray-700">Observaciones</label>
                  <textarea
                    id="observaciones"
                    v-model="form.observaciones"
                    rows="4"
                    maxlength="500"
                    placeholder="Descripción detallada de la novedad..."
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  ></textarea>
                  <p class="mt-1 text-xs text-gray-500">Máximo 500 caracteres</p>
                  <div v-if="form.errors.observaciones" class="mt-1 text-sm text-red-600">{{ form.errors.observaciones }}</div>
                </div>

                <!-- Soporte -->
                <div v-if="tipoNovedadSeleccionado?.requiere_soporte">
                  <label for="soporte_file" class="block text-sm font-medium text-gray-700">Soporte Documental *</label>
                  <div class="mt-1">
                    <input
                      id="soporte_file"
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      @change="form.soporte_file = $event.target.files[0]"
                      class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                    />
                  </div>
                  <p class="mt-1 text-xs text-gray-500">PDF, JPG, JPEG o PNG (máximo 5MB)</p>
                  <div v-if="form.errors.soporte_file" class="mt-1 text-sm text-red-600">{{ form.errors.soporte_file }}</div>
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
                {{ form.processing ? 'Guardando...' : 'Registrar Novedad' }}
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
                <div class="text-sm font-medium text-gray-900">Nueva Novedad</div>
                <div class="text-lg font-semibold text-gray-900">{{ getPreviewData.tipo }}</div>
                <div class="text-sm text-gray-500">{{ getPreviewData.empleado }}</div>
              </div>

              <div class="grid grid-cols-1 gap-4 text-sm">
                <div>
                  <span class="font-medium text-gray-700">Empleado:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.empleado }}</div>
                  <div class="text-xs text-gray-500">{{ getPreviewData.documento }}</div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Categoría:</span>
                  <div class="mt-1">
                    <span :class="getCategoriaColor(tipoNovedadSeleccionado?.categoria || '')" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.categoria }}
                    </span>
                  </div>
                </div>
                <div>
                  <span class="font-medium text-gray-700">Período:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.periodo }}</div>
                </div>
                <div v-if="requiereFechas">
                  <span class="font-medium text-gray-700">Fechas:</span>
                  <div class="mt-1 text-gray-900">
                    <div>Inicio: {{ getPreviewData.fecha_inicio }}</div>
                    <div v-if="getPreviewData.fecha_fin !== 'Sin fecha'">Fin: {{ getPreviewData.fecha_fin }}</div>
                  </div>
                </div>
                <div v-if="requiereCantidad">
                  <span class="font-medium text-gray-700">Cantidad:</span>
                  <div class="mt-1 text-gray-900">{{ getPreviewData.cantidad }} horas</div>
                </div>
                <div v-if="getPreviewData.valor > 0">
                  <span class="font-medium text-gray-700">Valor:</span>
                  <div class="mt-1 font-mono text-gray-900">{{ getPreviewData.valor_formateado }}</div>
                </div>
              </div>

              <div class="text-sm">
                <span class="font-medium text-gray-700">Observaciones:</span>
                <div class="mt-1 text-gray-900">{{ getPreviewData.observaciones }}</div>
              </div>

              <div class="text-sm">
                <span class="font-medium text-gray-700">Soporte:</span>
                <div class="mt-1">
                  <div v-if="getPreviewData.requiere_soporte" class="flex items-center">
                    <svg v-if="getPreviewData.tiene_soporte" class="w-3 h-3 mr-1 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span :class="getPreviewData.tiene_soporte ? 'text-green-600' : 'text-red-600'">
                      {{ getPreviewData.tiene_soporte ? 'Archivado' : 'Pendiente' }}
                    </span>
                  </div>
                  <div v-else class="text-gray-400">
                    No requiere soporte
                  </div>
                </div>
              </div>

              <!-- Validaciones -->
              <div v-if="!form.contrato_id || !form.tipo_novedad_id || !form.periodo_nomina_id" class="mt-4 p-3 bg-red-50 border border-red-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-red-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <span class="text-sm font-medium text-red-800">Información incompleta</span>
                </div>
                <p class="mt-1 text-xs text-red-700">Complete los campos obligatorios</p>
              </div>

              <div v-else-if="getPreviewData.requiere_soporte && !getPreviewData.tiene_soporte" class="mt-4 p-3 bg-orange-50 border border-orange-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-orange-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                  </svg>
                  <span class="text-sm font-medium text-orange-800">Soporte requerido</span>
                </div>
                <p class="mt-1 text-xs text-orange-700">Adjunte el documento de soporte</p>
              </div>

              <div v-else class="mt-4 p-3 bg-green-50 border border-green-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <span class="text-sm font-medium text-green-800">Información completa</span>
                </div>
                <p class="mt-1 text-xs text-green-700">La novedad está lista para registrar</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
