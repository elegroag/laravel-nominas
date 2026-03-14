<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

interface Empleado {
  id: number
  primer_nombre: string
  segundo_nombre?: string
  primer_apellido: string
  segundo_apellido?: string
  nombre_completo: string
  num_doc: string
}

interface Empresa {
  id: number
  razon_social: string
}

interface Cargo {
  id: number
  nombre: string
}

interface CentroCosto {
  id: number
  nombre: string
}

interface TipoContrato {
  id: number
  nombre: string
}

interface Contrato {
  id: number
  empleado: Empleado
  empresa: Empresa
  cargo: Cargo
  centro_costo?: CentroCosto
  tipo_contrato: TipoContrato
  fecha_ingreso: string
  fecha_fin?: string
  salario_base: number
  tipo_salario: string
  estado: string
  estado_texto: string
  salario_formateado: string
  antiguedad_dias: number
  esta_vigente: boolean
}

interface Props {
  contrato: Contrato
  empleados: Empleado[]
  empresas: Empresa[]
  cargos: Cargo[]
  centrosCosto: CentroCosto[]
  tiposContrato: TipoContrato[]
}

const props = defineProps<Props>()

const form = useForm({
  empleado_id: props.contrato.empleado.id.toString(),
  empresa_id: props.contrato.empresa.id.toString(),
  cargo_id: props.contrato.cargo.id.toString(),
  centro_costo_id: props.contrato.centro_costo?.id.toString() || '',
  tipo_contrato_id: props.contrato.tipo_contrato.id.toString(),
  fecha_ingreso: props.contrato.fecha_ingreso,
  fecha_fin: props.contrato.fecha_fin || '',
  salario_base: props.contrato.salario_base.toString(),
  tipo_salario: props.contrato.tipo_salario,
  estado: props.contrato.estado,
})

const submit = () => {
  form.put(`/contratos/${props.contrato.id}`, {
    onSuccess: () => {
      router.visit(`/contratos/${props.contrato.id}`)
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  router.visit(`/contratos/${props.contrato.id}`)
}

const haCambiado = () => {
  return form.isDirty
}

const getFechaIngresoMinima = () => {
  const today = new Date()
  const minDate = new Date(today.setFullYear(today.getFullYear() - 50))
  return minDate.toISOString().split('T')[0]
}

const getFechaIngresoMaxima = () => {
  return new Date().toISOString().split('T')[0]
}

const validarSalario = () => {
  const salario = parseFloat(form.salario_base)
  if (!isNaN(salario)) {
    form.salario_base = salario.toFixed(2)
  }
}

const empleadoSeleccionado = computed(() => {
  return props.empleados.find(e => e.id === parseInt(form.empleado_id))
})

const empresaSeleccionada = computed(() => {
  return props.empresas.find(e => e.id === parseInt(form.empresa_id))
})

const cargoSeleccionado = computed(() => {
  return props.cargos.find(c => c.id === parseInt(form.cargo_id))
})

const tipoContratoSeleccionado = computed(() => {
  return props.tiposContrato.find(t => t.id === parseInt(form.tipo_contrato_id))
})

const centroCostoSeleccionado = computed(() => {
  return props.centrosCosto.find(c => c.id === parseInt(form.centro_costo_id))
})

const formatearSalario = (valor: string) => {
  const salario = parseFloat(valor)
  if (!isNaN(salario)) {
    return new Intl.NumberFormat('es-CO', {
      style: 'currency',
      currency: 'COP',
      minimumFractionDigits: 0,
      maximumFractionDigits: 2,
    }).format(salario)
  }
  return '$0'
}

const getDescripcionAutomatica = () => {
  if (empleadoSeleccionado.value && empresaSeleccionada.value && cargoSeleccionado.value) {
    return `Contrato de ${empleadoSeleccionado.value.nombre_completo} en ${empresaSeleccionada.value.razon_social} como ${cargoSeleccionado.value.nombre}`
  }
  return ''
}

const getDuracionContrato = () => {
  if (form.fecha_ingreso && form.fecha_fin) {
    const inicio = new Date(form.fecha_ingreso)
    const fin = new Date(form.fecha_fin)
    const diff = fin.getTime() - inicio.getTime()
    const dias = Math.floor(diff / (1000 * 60 * 60 * 24))
    return `${dias} días`
  }
  return form.fecha_ingreso ? 'Término indefinido' : ''
}

// Watch para mostrar advertencia de cambios
const showWarning = ref(false)

watch(form, () => {
  showWarning.value = haCambiado()
}, { deep: true })

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'ACTIVO': return 'bg-green-100 text-green-800'
    case 'SUSPENDIDO': return 'bg-yellow-100 text-yellow-800'
    case 'RETIRADO': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getTipoSalarioColor = (tipo: string) => {
  return tipo === 'INTEGRAL' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'
}

const getIconPath = (iconName: string) => {
  const icons: Record<string, string> = {
    'briefcase': 'M21 13.255A13.18 13.18 0 0112 21c-4.47 0-8.268-2.943-9.543-7a13.18 13.18 0 019.543-7A13.18 13.18 0 0121 13.255z',
    'calendar': 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    'dollar-sign': 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    'user': 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    'building': 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'
  }
  return icons[iconName] || icons['briefcase']
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Contrato</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique la información del contrato laboral
            </p>
          </div>
          <Link :href="`/contratos/${contrato.id}`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
      <form @submit.prevent="submit" class="space-y-6">
        <!-- Información del Contrato -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Información del Contrato</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Empleado -->
              <div>
                <label for="empleado_id" class="block text-sm font-medium text-gray-700">
                  Empleado <span class="text-red-500">*</span>
                </label>
                <select
                  id="empleado_id"
                  v-model="form.empleado_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="">Seleccione...</option>
                  <option v-for="empleado in props.empleados" :key="empleado.id" :value="empleado.id">
                    {{ empleado.nombre_completo }} ({{ empleado.num_doc }})
                  </option>
                </select>
              </div>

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
                  <option value="">Seleccione...</option>
                  <option v-for="empresa in props.empresas" :key="empresa.id" :value="empresa.id">
                    {{ empresa.razon_social }}
                  </option>
                </select>
              </div>

              <!-- Cargo -->
              <div>
                <label for="cargo_id" class="block text-sm font-medium text-gray-700">
                  Cargo <span class="text-red-500">*</span>
                </label>
                <select
                  id="cargo_id"
                  v-model="form.cargo_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="">Seleccione...</option>
                  <option v-for="cargo in props.cargos" :key="cargo.id" :value="cargo.id">
                    {{ cargo.nombre }}
                  </option>
                </select>
              </div>

              <!-- Centro de Costo -->
              <div>
                <label for="centro_costo_id" class="block text-sm font-medium text-gray-700">
                  Centro de Costo
                </label>
                <select
                  id="centro_costo_id"
                  v-model="form.centro_costo_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                  <option value="">Seleccione...</option>
                  <option v-for="centro in props.centrosCosto" :key="centro.id" :value="centro.id">
                    {{ centro.nombre }}
                  </option>
                </select>
              </div>

              <!-- Tipo de Contrato -->
              <div>
                <label for="tipo_contrato_id" class="block text-sm font-medium text-gray-700">
                  Tipo de Contrato <span class="text-red-500">*</span>
                </label>
                <select
                  id="tipo_contrato_id"
                  v-model="form.tipo_contrato_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="">Seleccione...</option>
                  <option v-for="tipo in props.tiposContrato" :key="tipo.id" :value="tipo.id">
                    {{ tipo.nombre }}
                  </option>
                </select>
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
                  <option value="ACTIVO">Activo</option>
                  <option value="SUSPENDIDO">Suspendido</option>
                  <option value="RETIRADO">Retirado</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- Fechas y Duración -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Fechas y Duración</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Fecha de Ingreso -->
              <div>
                <label for="fecha_ingreso" class="block text-sm font-medium text-gray-700">
                  Fecha de Ingreso <span class="text-red-500">*</span>
                </label>
                <input
                  id="fecha_ingreso"
                  v-model="form.fecha_ingreso"
                  type="date"
                  :min="getFechaIngresoMinima()"
                  :max="getFechaIngresoMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Fecha en que el empleado comenzó a trabajar
                </p>
              </div>

              <!-- Fecha Fin -->
              <div>
                <label for="fecha_fin" class="block text-sm font-medium text-gray-700">
                  Fecha Fin (Término Fijo)
                </label>
                <input
                  id="fecha_fin"
                  v-model="form.fecha_fin"
                  type="date"
                  :min="form.fecha_ingreso || getFechaIngresoMinima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p class="mt-1 text-sm text-gray-500">
                  Dejar en blanco para término indefinido
                </p>
              </div>

              <!-- Duración Calculada -->
              <div>
                <label class="block text-sm font-medium text-gray-700">
                  Duración del Contrato
                </label>
                <div class="mt-1">
                  <div class="text-sm text-gray-900 font-medium">
                    {{ getDuracionContrato() }}
                  </div>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Calculada automáticamente según las fechas
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Información Salarial -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Información Salarial</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Salario Base -->
              <div>
                <label for="salario_base" class="block text-sm font-medium text-gray-700">
                  Salario Base <span class="text-red-500">*</span>
                </label>
                <input
                  id="salario_base"
                  v-model="form.salario_base"
                  type="number"
                  step="0.01"
                  placeholder="Ej: 1300000"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarSalario"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  {{ formatearSalario(form.salario_base) }}
                </p>
              </div>

              <!-- Tipo de Salario -->
              <div>
                <label for="tipo_salario" class="block text-sm font-medium text-gray-700">
                  Tipo de Salario <span class="text-red-500">*</span>
                </label>
                <select
                  id="tipo_salario"
                  v-model="form.tipo_salario"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="ORDINARIO">Ordinario</option>
                  <option value="INTEGRAL">Integral</option>
                </select>
                <p class="mt-1 text-sm text-gray-500">
                  Ordinario: todas las prestaciones. Integral: parte del salario incluye prestaciones
                </p>
              </div>

              <!-- Salario Mensualizado -->
              <div>
                <label class="block text-sm font-medium text-gray-700">
                  Salario Mensual
                </label>
                <div class="mt-1">
                  <div class="text-sm text-gray-900 font-medium">
                    {{ formatearSalario(form.salario_base) }}
                  </div>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                  Basado en el salario base mensual
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Vista Previa -->
        <div v-if="empleadoSeleccionado && empresaSeleccionada && cargoSeleccionado" class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Vista Previa del Contrato</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h4 class="text-sm font-medium text-gray-500 mb-2">Información del Empleado</h4>
                <div class="space-y-2">
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Empleado:</span> {{ empleadoSeleccionado.nombre_completo }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Documento:</span> {{ empleadoSeleccionado.num_doc }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Empresa:</span> {{ empresaSeleccionada.razon_social }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Cargo:</span> {{ cargoSeleccionado.nombre }}
                  </div>
                  <div v-if="centroCostoSeleccionado" class="text-sm text-gray-900">
                    <span class="font-medium">Centro Costo:</span> {{ centroCostoSeleccionado.nombre }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Tipo Contrato:</span> {{ tipoContratoSeleccionado?.nombre || 'No seleccionado' }}
                  </div>
                </div>
              </div>
              
              <div>
                <h4 class="text-sm font-medium text-gray-500 mb-2">Condiciones del Contrato</h4>
                <div class="space-y-2">
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Estado:</span> 
                    <span :class="getEstadoColor(form.estado)">
                      {{ form.estado }}
                    </span>
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Fecha Ingreso:</span> {{ form.fecha_ingreso || 'No definida' }}
                  </div>
                  <div v-if="form.fecha_fin" class="text-sm text-gray-900">
                    <span class="font-medium">Fecha Fin:</span> {{ form.fecha_fin }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Duración:</span> {{ getDuracionContrato() }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Salario:</span> {{ formatearSalario(form.salario_base) }}
                  </div>
                  <div class="text-sm text-gray-900">
                    <span class="font-medium">Tipo Salario:</span> {{ form.tipo_salario }}
                  </div>
                </div>
              </div>
            </div>
            
            <div class="mt-4 p-3 bg-blue-50 rounded-md">
              <div class="text-sm text-blue-800">
                <span class="font-medium">Descripción:</span> {{ getDescripcionAutomatica() }}
              </div>
            </div>
          </div>
        </div>

        <!-- Cambios Detectados -->
        <div v-if="showWarning" class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Cambios Detectados</h3>
          </div>
          <div class="p-6">
            <div class="space-y-2">
              <div v-if="form.empleado_id !== contrato.empleado.id.toString()" class="text-sm text-orange-600">
                <span class="font-medium">Empleado:</span> {{ contrato.empleado.nombre_completo }} → {{ empleadoSeleccionado?.nombre_completo || 'No seleccionado' }}
              </div>
              <div v-if="form.empresa_id !== contrato.empresa.id.toString()" class="text-sm text-orange-600">
                <span class="font-medium">Empresa:</span> {{ contrato.empresa.razon_social }} → {{ empresaSeleccionada?.razon_social || 'No seleccionada' }}
              </div>
              <div v-if="form.cargo_id !== contrato.cargo.id.toString()" class="text-sm text-orange-600">
                <span class="font-medium">Cargo:</span> {{ contrato.cargo.nombre }} → {{ cargoSeleccionado?.nombre || 'No seleccionado' }}
              </div>
              <div v-if="form.estado !== contrato.estado" class="text-sm text-orange-600">
                <span class="font-medium">Estado:</span> {{ contrato.estado_texto }} → {{ form.estado }}
              </div>
              <div v-if="form.fecha_ingreso !== contrato.fecha_ingreso" class="text-sm text-orange-600">
                <span class="font-medium">Fecha Ingreso:</span> {{ contrato.fecha_ingreso }} → {{ form.fecha_ingreso }}
              </div>
              <div v-if="form.fecha_fin !== (contrato.fecha_fin || '')" class="text-sm text-orange-600">
                <span class="font-medium">Fecha Fin:</span> {{ contrato.fecha_fin || 'N/A' }} → {{ form.fecha_fin || 'N/A' }}
              </div>
              <div v-if="parseFloat(form.salario_base) !== contrato.salario_base" class="text-sm text-orange-600">
                <span class="font-medium">Salario:</span> {{ contrato.salario_formateado }} → {{ formatearSalario(form.salario_base) }}
              </div>
              <div v-if="form.tipo_salario !== contrato.tipo_salario" class="text-sm text-orange-600">
                <span class="font-medium">Tipo Salario:</span> {{ contrato.tipo_salario }} → {{ form.tipo_salario }}
              </div>
            </div>
          </div>
        </div>

        <!-- Advertencia de Cambios -->
        <div v-if="showWarning" class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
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
                Ha realizado cambios en los datos del contrato. Asegúrese de guardar los cambios antes de salir.
              </div>
            </div>
          </div>
        </div>

        <!-- Botones -->
        <div class="flex justify-end space-x-3">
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
  </div>
</template>
