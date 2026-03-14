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

interface Novedad {
  id: number
  contrato_id: number
  tipo_novedad_id: number
  periodo_nomina_id: number
  fecha_inicio: string
  fecha_fin?: string
  cantidad?: number
  valor?: number
  observaciones?: string
  estado: string
  motivo_rechazo?: string
  usuario_aprobacion_id?: number
  fecha_aprobacion?: string
  created_at: string
  contrato?: {
    id: number
    empleado?: {
      id: number
      nombre_completo: string
      documento: string
    }
    fecha_inicio: string
    fecha_fin?: string
    salario: number
  }
  tipo_novedad?: {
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
  periodo_nomina?: {
    id: number
    nombre: string
    fecha_inicio: string
    fecha_fin: string
    estado: string
  }
}

interface Props {
  novedad: Novedad
  empleados: Empleado[]
  tiposNovedad: TipoNovedad[]
  periodosNomina: PeriodoNomina[]
}

const props = defineProps<Props>()

const form = useForm({
  contrato_id: props.novedad.contrato_id.toString(),
  tipo_novedad_id: props.novedad.tipo_novedad_id.toString(),
  periodo_nomina_id: props.novedad.periodo_nomina_id.toString(),
  fecha_inicio: props.novedad.fecha_inicio,
  fecha_fin: props.novedad.fecha_fin || '',
  cantidad: props.novedad.cantidad?.toString() || '',
  valor: props.novedad.valor?.toString() || '',
  observaciones: props.novedad.observaciones || '',
  soporte_file: null as File | null
})

const submit = () => {
  form.put(`/novedades/${props.novedad.id}`, {
    onSuccess: () => {
      router.visit(`/novedades/${props.novedad.id}`)
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  if (form.isDirty) {
    if (confirm('¿Está seguro de salir? Los cambios no guardados se perderán.')) {
      router.visit(`/novedades/${props.novedad.id}`)
    }
  } else {
    router.visit(`/novedades/${props.novedad.id}`)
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

const puedeEditar = computed(() => {
  return props.novedad.estado === 'PENDIENTE'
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
    tiene_soporte: !!form.soporte_file,
    estado: props.novedad.estado
  }
})

// Detectar cambios
const cambios = ref({
  contrato_id: false,
  tipo_novedad_id: false,
  periodo_nomina_id: false,
  fecha_inicio: false,
  fecha_fin: false,
  cantidad: false,
  valor: false,
  observaciones: false,
  soporte_file: false
})

watch(() => form.contrato_id, (newValue: string) => {
  cambios.value.contrato_id = newValue !== props.novedad.contrato_id.toString()
})

watch(() => form.tipo_novedad_id, (newValue: string) => {
  cambios.value.tipo_novedad_id = newValue !== props.novedad.tipo_novedad_id.toString()
})

watch(() => form.periodo_nomina_id, (newValue: string) => {
  cambios.value.periodo_nomina_id = newValue !== props.novedad.periodo_nomina_id.toString()
})

watch(() => form.fecha_inicio, (newValue: string) => {
  cambios.value.fecha_inicio = newValue !== props.novedad.fecha_inicio
})

watch(() => form.fecha_fin, (newValue: string) => {
  cambios.value.fecha_fin = newValue !== (props.novedad.fecha_fin || '')
})

watch(() => form.cantidad, (newValue: string) => {
  cambios.value.cantidad = newValue !== (props.novedad.cantidad?.toString() || '')
})

watch(() => form.valor, (newValue: string) => {
  cambios.value.valor = newValue !== (props.novedad.valor?.toString() || '')
})

watch(() => form.observaciones, (newValue: string) => {
  cambios.value.observaciones = newValue !== (props.novedad.observaciones || '')
})

watch(() => form.soporte_file, () => {
  cambios.value.soporte_file = !!form.soporte_file
})

const hayCambios = computed(() => {
  return Object.values(cambios.value).some(cambio => cambio)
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

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'PENDIENTE': return 'bg-yellow-100 text-yellow-800'
    case 'APROBADO': return 'bg-green-100 text-green-800'
    case 'RECHAZADO': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 2
  }).format(valor)
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO')
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Novedad</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modificar la novedad #{{ novedad.id }}
            </p>
          </div>
          <Link :href="`/novedades/${novedad.id}`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver
          </Link>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <!-- Estado Warning -->
      <div v-if="!puedeEditar" class="bg-yellow-50 border border-yellow-200 rounded-md p-4 mb-6">
        <div class="flex">
          <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
            </svg>
          </div>
          <div class="ml-3">
            <h3 class="text-sm font-medium text-yellow-800">Novedad no editable</h3>
            <div class="mt-2 text-sm text-yellow-700">
              <p>Esta novedad está en estado <strong>{{ novedad.estado }}</strong> y no puede ser modificada.</p>
              <p class="mt-1">Solo las novedades en estado PENDIENTE pueden ser editadas.</p>
            </div>
          </div>
        </div>
      </div>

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
                  <div class="mt-1 relative">
                    <select
                      id="contrato_id"
                      v-model="form.contrato_id"
                      required
                      :disabled="!puedeEditar"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.contrato_id ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
                    >
                      <option value="">Seleccione un empleado...</option>
                      <option v-for="empleado in empleados" :key="empleado.id" :value="empleado.id">
                        {{ empleado.nombre_completo }} - {{ empleado.documento }}
                      </option>
                    </select>
                    <div v-if="cambios.contrato_id" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div v-if="form.errors.contrato_id" class="mt-1 text-sm text-red-600">{{ form.errors.contrato_id }}</div>
                </div>

                <div>
                  <label for="tipo_novedad_id" class="block text-sm font-medium text-gray-700">Tipo de Novedad *</label>
                  <div class="mt-1 relative">
                    <select
                      id="tipo_novedad_id"
                      v-model="form.tipo_novedad_id"
                      required
                      :disabled="!puedeEditar"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.tipo_novedad_id ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
                    >
                      <option value="">Seleccione un tipo...</option>
                      <option v-for="tipo in tiposNovedad" :key="tipo.id" :value="tipo.id">
                        {{ tipo.codigo }} - {{ tipo.nombre }}
                      </option>
                    </select>
                    <div v-if="cambios.tipo_novedad_id" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <div v-if="form.errors.tipo_novedad_id" class="mt-1 text-sm text-red-600">{{ form.errors.tipo_novedad_id }}</div>
                </div>

                <div>
                  <label for="periodo_nomina_id" class="block text-sm font-medium text-gray-700">Período de Nómina *</label>
                  <div class="mt-1 relative">
                    <select
                      id="periodo_nomina_id"
                      v-model="form.periodo_nomina_id"
                      required
                      :disabled="!puedeEditar"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.periodo_nomina_id ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
                    >
                      <option value="">Seleccione un período...</option>
                      <option v-for="periodo in periodosNomina" :key="periodo.id" :value="periodo.id">
                        {{ periodo.nombre }} ({{ periodo.estado }})
                      </option>
                    </select>
                    <div v-if="cambios.periodo_nomina_id" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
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
                      <div class="mt-1 relative">
                        <input
                          id="fecha_inicio"
                          v-model="form.fecha_inicio"
                          type="date"
                          required
                          :disabled="!puedeEditar"
                          :class="[
                            'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                            cambios.fecha_inicio ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                            !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                          ]"
                        />
                        <div v-if="cambios.fecha_inicio" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                          <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                          </svg>
                        </div>
                      </div>
                      <div v-if="form.errors.fecha_inicio" class="mt-1 text-sm text-red-600">{{ form.errors.fecha_inicio }}</div>
                    </div>

                    <div>
                      <label for="fecha_fin" class="block text-sm font-medium text-gray-700">Fecha Fin</label>
                      <div class="mt-1 relative">
                        <input
                          id="fecha_fin"
                          v-model="form.fecha_fin"
                          type="date"
                          :disabled="!puedeEditar"
                          :class="[
                            'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                            cambios.fecha_fin ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                            !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                          ]"
                        />
                        <div v-if="cambios.fecha_fin" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                          <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                          </svg>
                        </div>
                      </div>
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
                  <div class="mt-1 relative">
                    <input
                      id="cantidad"
                      v-model="form.cantidad"
                      type="number"
                      step="0.5"
                      min="0.5"
                      max="12"
                      required
                      placeholder="Ej: 2.5"
                      :disabled="!puedeEditar"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.cantidad ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
                    />
                    <div v-if="cambios.cantidad" class="absolute inset-y-0 right-0 pr-3 flex items-center">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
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
                      :disabled="!puedeEditar"
                      :class="[
                        'mt-1 block w-full pl-10 pr-12 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.valor ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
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
                  <div class="mt-1 relative">
                    <textarea
                      id="observaciones"
                      v-model="form.observaciones"
                      rows="4"
                      maxlength="500"
                      placeholder="Descripción detallada de la novedad..."
                      :disabled="!puedeEditar"
                      :class="[
                        'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                        cambios.observaciones ? 'border-yellow-300 bg-yellow-50' : 'border-gray-300',
                        !puedeEditar ? 'bg-gray-100 cursor-not-allowed' : ''
                      ]"
                    ></textarea>
                    <div v-if="cambios.observaciones" class="absolute top-2 right-2">
                      <svg class="h-4 w-4 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </div>
                  </div>
                  <p class="mt-1 text-xs text-gray-500">Máximo 500 caracteres</p>
                  <div v-if="form.errors.observaciones" class="mt-1 text-sm text-red-600">{{ form.errors.observaciones }}</div>
                </div>

                <!-- Soporte -->
                <div v-if="tipoNovedadSeleccionado?.requiere_soporte">
                  <label for="soporte_file" class="block text-sm font-medium text-gray-700">Soporte Documental</label>
                  <div class="mt-1">
                    <input
                      id="soporte_file"
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      :disabled="!puedeEditar"
                      @change="form.soporte_file = $event.target.files[0]"
                      :class="[
                        'block w-full text-sm',
                        !puedeEditar ? 'text-gray-400 cursor-not-allowed' : 'text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100'
                      ]"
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
                :disabled="form.processing || !puedeEditar"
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
                <div class="text-sm font-medium text-gray-900">Novedad #{{ novedad.id }}</div>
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
                <div>
                  <span class="font-medium text-gray-700">Estado:</span>
                  <div class="mt-1">
                    <span :class="getEstadoColor(getPreviewData.estado)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                      {{ getPreviewData.estado }}
                    </span>
                  </div>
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

              <div v-else class="mt-4 p-3 bg-green-50 border border-green-200 rounded-md">
                <div class="flex items-center">
                  <svg class="h-4 w-4 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  <span class="text-sm font-medium text-green-800">Sin cambios</span>
                </div>
                <p class="mt-1 text-xs text-green-700">No hay cambios por guardar</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
