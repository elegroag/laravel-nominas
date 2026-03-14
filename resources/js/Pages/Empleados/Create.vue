<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'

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

interface Props {
  empresas: Empresa[]
  cargos: Cargo[]
  centrosCosto: CentroCosto[]
  tiposContrato: TipoContrato[]
}

const props = defineProps<Props>()

const form = useForm({
  tipo_doc: '',
  num_doc: '',
  primer_nombre: '',
  segundo_nombre: '',
  primer_apellido: '',
  segundo_apellido: '',
  fecha_nacimiento: '',
  genero: '',
  email: '',
  telefono: '',
  contrato: {
    empresa_id: '',
    cargo_id: '',
    centro_costo_id: '',
    tipo_contrato_id: '',
    fecha_ingreso: '',
    fecha_fin: '',
    salario_base: '',
    tipo_salario: 'ORDINARIO'
  }
})

const submit = () => {
  form.post('/empleados', {
    onSuccess: () => {
      router.visit('/empleados')
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  router.visit('/empleados')
}

const haCambiado = () => {
  return form.isDirty
}

const validarDocumento = () => {
  form.num_doc = form.num_doc.replace(/[^0-9]/g, '').toUpperCase()
}

const validarNombres = () => {
  form.primer_nombre = form.primer_nombre.replace(/[^a-zA-ZáéíóúñÁÉÍÓÚÑ\s]/g, '').replace(/\b\w/g, l => l.toUpperCase())
  form.segundo_nombre = form.segundo_nombre.replace(/[^a-zA-ZáéíóúñÁÉÍÓÚÑ\s]/g, '').replace(/\b\w/g, l => l.toUpperCase())
  form.primer_apellido = form.primer_apellido.replace(/[^a-zA-ZáéíóúñÁÉÍÓÚÑ\s]/g, '').replace(/\b\w/g, l => l.toUpperCase())
  form.segundo_apellido = form.segundo_apellido.replace(/[^a-zA-ZáéíóúñÁÉÍÓÚÑ\s]/g, '').replace(/\b\w/g, l => l.toUpperCase())
}

const validarEmail = () => {
  form.email = form.email.toLowerCase().trim()
}

const validarTelefono = () => {
  form.telefono = form.telefono.replace(/[^0-9+\-\s]/g, '')
}

const getFechaMinima = () => {
  const today = new Date()
  const minDate = new Date(today.setFullYear(today.getFullYear() - 100))
  return minDate.toISOString().split('T')[0]
}

const getFechaMaxima = () => {
  const today = new Date()
  return today.toISOString().split('T')[0]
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
  const salario = parseFloat(form.contrato.salario_base)
  if (!isNaN(salario)) {
    form.contrato.salario_base = salario.toFixed(2)
  }
}

const nombreCompleto = computed(() => {
  const nombre = `${form.primer_nombre} ${form.segundo_nombre}`.trim()
  const apellido = `${form.primer_apellido} ${form.segundo_apellido}`.trim()
  return `${nombre} ${apellido}`.trim()
})

const documentoCompleto = computed(() => {
  return `${form.tipo_doc} ${form.num_doc}`.trim()
})

const tieneContrato = computed(() => {
  return form.contrato.empresa_id && form.contrato.cargo_id && form.contrato.tipo_contrato_id
})

const getGeneroIcon = (genero: string) => {
  switch (genero) {
    case 'M': return 'M'
    case 'F': return 'F'
    case 'N': return 'NB'
    default: return '?'
  }
}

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
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Nuevo Empleado</h1>
            <p class="mt-1 text-sm text-gray-600">
              Registre un nuevo empleado en el sistema
            </p>
          </div>
          <Link href="/empleados" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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
        <!-- Información Básica -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Información Personal</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Tipo y Número de Documento -->
              <div>
                <label for="tipo_doc" class="block text-sm font-medium text-gray-700">
                  Tipo de Documento <span class="text-red-500">*</span>
                </label>
                <select
                  id="tipo_doc"
                  v-model="form.tipo_doc"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="">Seleccione...</option>
                  <option value="CC">Cédula de Ciudadanía</option>
                  <option value="CE">Cédula de Extranjería</option>
                  <option value="TI">Tarjeta de Identidad</option>
                  <option value="PP">Pasaporte</option>
                </select>
              </div>

              <div>
                <label for="num_doc" class="block text-sm font-medium text-gray-700">
                  Número de Documento <span class="text-red-500">*</span>
                </label>
                <input
                  id="num_doc"
                  v-model="form.num_doc"
                  type="text"
                  placeholder="Ej: 123456789"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarDocumento"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  Solo números, sin puntos ni guiones
                </p>
              </div>

              <!-- Nombres -->
              <div>
                <label for="primer_nombre" class="block text-sm font-medium text-gray-700">
                  Primer Nombre <span class="text-red-500">*</span>
                </label>
                <input
                  id="primer_nombre"
                  v-model="form.primer_nombre"
                  type="text"
                  placeholder="Ej: Juan"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarNombres"
                  required
                />
              </div>

              <div>
                <label for="segundo_nombre" class="block text-sm font-medium text-gray-700">
                  Segundo Nombre
                </label>
                <input
                  id="segundo_nombre"
                  v-model="form.segundo_nombre"
                  type="text"
                  placeholder="Ej: Carlos"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarNombres"
                />
              </div>

              <!-- Apellidos -->
              <div>
                <label for="primer_apellido" class="block text-sm font-medium text-gray-700">
                  Primer Apellido <span class="text-red-500">*</span>
                </label>
                <input
                  id="primer_apellido"
                  v-model="form.primer_apellido"
                  type="text"
                  placeholder="Ej: Pérez"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarNombres"
                  required
                />
              </div>

              <div>
                <label for="segundo_apellido" class="block text-sm font-medium text-gray-700">
                  Segundo Apellido
                </label>
                <input
                  id="segundo_apellido"
                  v-model="form.segundo_apellido"
                  type="text"
                  placeholder="Ej: García"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarNombres"
                />
              </div>

              <!-- Fecha de Nacimiento y Género -->
              <div>
                <label for="fecha_nacimiento" class="block text-sm font-medium text-gray-700">
                  Fecha de Nacimiento
                </label>
                <input
                  id="fecha_nacimiento"
                  v-model="form.fecha_nacimiento"
                  type="date"
                  :min="getFechaMinima()"
                  :max="getFechaMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
              </div>

              <div>
                <label for="genero" class="block text-sm font-medium text-gray-700">
                  Género
                </label>
                <select
                  id="genero"
                  v-model="form.genero"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                >
                  <option value="">Seleccione...</option>
                  <option value="M">Masculino</option>
                  <option value="F">Femenino</option>
                  <option value="N">No Binario</option>
                </select>
              </div>

              <!-- Contacto -->
              <div>
                <label for="email" class="block text-sm font-medium text-gray-700">
                  Correo Electrónico
                </label>
                <input
                  id="email"
                  v-model="form.email"
                  type="email"
                  placeholder="ejemplo@correo.com"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarEmail"
                />
              </div>

              <div>
                <label for="telefono" class="block text-sm font-medium text-gray-700">
                  Teléfono
                </label>
                <input
                  id="telefono"
                  v-model="form.telefono"
                  type="tel"
                  placeholder="Ej: 3001234567"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarTelefono"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Información de Contrato -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
              <h3 class="text-lg font-medium text-gray-900">Información de Contrato</h3>
              <div class="flex items-center">
                <input
                  type="checkbox"
                  id="crear_contrato"
                  v-model="tieneContrato"
                  class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                />
                <label for="crear_contrato" class="ml-2 text-sm text-gray-700">
                  Crear contrato inicial
                </label>
              </div>
            </div>
          </div>
          
          <div v-if="tieneContrato" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              <!-- Empresa -->
              <div>
                <label for="empresa_id" class="block text-sm font-medium text-gray-700">
                  Empresa <span class="text-red-500">*</span>
                </label>
                <select
                  id="empresa_id"
                  v-model="form.contrato.empresa_id"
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
                  v-model="form.contrato.cargo_id"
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
                  v-model="form.contrato.centro_costo_id"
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
                  v-model="form.contrato.tipo_contrato_id"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="">Seleccione...</option>
                  <option v-for="tipo in props.tiposContrato" :key="tipo.id" :value="tipo.id">
                    {{ tipo.nombre }}
                  </option>
                </select>
              </div>

              <!-- Fecha de Ingreso -->
              <div>
                <label for="fecha_ingreso" class="block text-sm font-medium text-gray-700">
                  Fecha de Ingreso <span class="text-red-500">*</span>
                </label>
                <input
                  id="fecha_ingreso"
                  v-model="form.contrato.fecha_ingreso"
                  type="date"
                  :min="getFechaIngresoMinima()"
                  :max="getFechaIngresoMaxima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                />
              </div>

              <!-- Fecha Fin -->
              <div>
                <label for="fecha_fin" class="block text-sm font-medium text-gray-700">
                  Fecha Fin (Término Fijo)
                </label>
                <input
                  id="fecha_fin"
                  v-model="form.contrato.fecha_fin"
                  type="date"
                  :min="form.contrato.fecha_ingreso || getFechaIngresoMinima()"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p class="mt-1 text-sm text-gray-500">
                  Dejar en blanco para término indefinido
                </p>
              </div>

              <!-- Salario -->
              <div>
                <label for="salario_base" class="block text-sm font-medium text-gray-700">
                  Salario Base <span class="text-red-500">*</span>
                </label>
                <input
                  id="salario_base"
                  v-model="form.contrato.salario_base"
                  type="number"
                  step="0.01"
                  placeholder="Ej: 1300000"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  @blur="validarSalario"
                  required
                />
                <p class="mt-1 text-sm text-gray-500">
                  {{ formatearSalario(form.contrato.salario_base) }}
                </p>
              </div>

              <!-- Tipo de Salario -->
              <div>
                <label for="tipo_salario" class="block text-sm font-medium text-gray-700">
                  Tipo de Salario <span class="text-red-500">*</span>
                </label>
                <select
                  id="tipo_salario"
                  v-model="form.contrato.tipo_salario"
                  class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                  required
                >
                  <option value="ORDINARIO">Ordinario</option>
                  <option value="INTEGRAL">Integral</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        <!-- Vista Previa -->
        <div v-if="nombreCompleto || documentoCompleto" class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Vista Previa</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div>
                <h4 class="text-sm font-medium text-gray-500 mb-2">Información Personal</h4>
                <div class="space-y-2">
                  <div class="flex items-center">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mr-2">
                      {{ getGeneroIcon(form.genero) }}
                    </span>
                    <span class="text-sm text-gray-900 font-medium">{{ nombreCompleto }}</span>
                  </div>
                  <div class="text-sm text-gray-600">
                    Documento: {{ documentoCompleto }}
                  </div>
                  <div v-if="form.email" class="text-sm text-gray-600">
                    Email: {{ form.email }}
                  </div>
                  <div v-if="form.telefono" class="text-sm text-gray-600">
                    Teléfono: {{ form.telefono }}
                  </div>
                </div>
              </div>
              
              <div v-if="tieneContrato">
                <h4 class="text-sm font-medium text-gray-500 mb-2">Información de Contrato</h4>
                <div class="space-y-2">
                  <div class="text-sm text-gray-900">
                    Empresa: {{ props.empresas.find(e => e.id === parseInt(form.contrato.empresa_id))?.razon_social || 'No seleccionada' }}
                  </div>
                  <div class="text-sm text-gray-900">
                    Cargo: {{ props.cargos.find(c => c.id === parseInt(form.contrato.cargo_id))?.nombre || 'No seleccionado' }}
                  </div>
                  <div class="text-sm text-gray-900">
                    Salario: {{ formatearSalario(form.contrato.salario_base) }}
                  </div>
                  <div class="text-sm text-gray-900">
                    Ingreso: {{ form.contrato.fecha_ingreso || 'No definida' }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Advertencia de Cambios -->
        <div v-if="haCambiado()" class="bg-yellow-50 border border-yellow-200 rounded-md p-4">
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
                Ha realizado cambios en los datos del empleado. Asegúrese de guardar los cambios antes de salir.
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
            {{ form.processing ? 'Guardando...' : 'Guardar Empleado' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
