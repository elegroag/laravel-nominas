<script setup lang="ts">
import { ref, computed, watch } from 'vue'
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

interface Empleado {
  id: number
  tipo_doc: string
  num_doc: string
  primer_nombre: string
  segundo_nombre?: string
  primer_apellido: string
  segundo_apellido?: string
  fecha_nacimiento?: string
  genero?: string
  email?: string
  telefono?: string
  nombre_completo?: string
  nombre_con_documento?: string
  genero_texto?: string
  edad?: number
  tiene_contrato_activo?: boolean
  contrato_activo?: {
    id: number
    empresa: { id: number; razon_social: string }
    cargo: { id: number; nombre: string }
    centro_costo: { id: number; nombre: string }
    tipo_contrato: { id: number; nombre: string }
  }
  banco_principal?: {
    id: number
    banco_codigo: string
    tipo_cuenta: string
    num_cuenta: string
    nombre_banco: string
    tipo_cuenta_texto: string
  }
}

interface Props {
  empleado: Empleado
  empresas: Empresa[]
  cargos: Cargo[]
  centrosCosto: CentroCosto[]
  tiposContrato: TipoContrato[]
}

const props = defineProps<Props>()

const form = useForm({
  tipo_doc: props.empleado.tipo_doc,
  num_doc: props.empleado.num_doc,
  primer_nombre: props.empleado.primer_nombre,
  segundo_nombre: props.empleado.segundo_nombre || '',
  primer_apellido: props.empleado.primer_apellido,
  segundo_apellido: props.empleado.segundo_apellido || '',
  fecha_nacimiento: props.empleado.fecha_nacimiento || '',
  genero: props.empleado.genero || '',
  email: props.empleado.email || '',
  telefono: props.empleado.telefono || '',
})

const submit = () => {
  form.put(`/empleados/${props.empleado.id}`, {
    onSuccess: () => {
      router.visit(`/empleados/${props.empleado.id}`)
    },
    onError: (errors) => {
      console.error('Errores de validación:', errors)
    }
  })
}

const cancelar = () => {
  router.visit(`/empleados/${props.empleado.id}`)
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

const nombreCompleto = computed(() => {
  const nombre = `${form.primer_nombre} ${form.segundo_nombre}`.trim()
  const apellido = `${form.primer_apellido} ${form.segundo_apellido}`.trim()
  return `${nombre} ${apellido}`.trim()
})

const documentoCompleto = computed(() => {
  return `${form.tipo_doc} ${form.num_doc}`.trim()
})

const getGeneroIcon = (genero: string) => {
  switch (genero) {
    case 'M': return 'M'
    case 'F': return 'F'
    case 'N': return 'NB'
    default: return '?'
  }
}

// Watch for changes to show warning
const showWarning = ref(false)

watch(form, () => {
  showWarning.value = haCambiado()
}, { deep: true })
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Editar Empleado</h1>
            <p class="mt-1 text-sm text-gray-600">
              Modifique la información del empleado
            </p>
          </div>
          <Link :href="`/empleados/${empleado.id}`" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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

        <!-- Información Adicional -->
        <div class="bg-white shadow rounded-lg">
          <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Información Adicional</h3>
          </div>
          <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div v-if="empleado.contrato_activo" class="bg-blue-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-blue-900 mb-2">Contrato Actual</h4>
                <div class="space-y-2">
                  <div class="text-sm text-blue-800">
                    <span class="font-medium">Empresa:</span> {{ empleado.contrato_activo.empresa.razon_social }}
                  </div>
                  <div class="text-sm text-blue-800">
                    <span class="font-medium">Cargo:</span> {{ empleado.contrato_activo.cargo.nombre }}
                  </div>
                  <div class="text-sm text-blue-800">
                    <span class="font-medium">Centro Costo:</span> {{ empleado.contrato_activo.centro_costo.nombre }}
                  </div>
                  <div class="text-sm text-blue-800">
                    <span class="font-medium">Tipo Contrato:</span> {{ empleado.contrato_activo.tipo_contrato.nombre }}
                  </div>
                </div>
                <div class="mt-3">
                  <Link :href="`/contratos/${empleado.contrato_activo.id}/edit`" class="inline-flex items-center px-3 py-1 border border-blue-300 text-xs font-medium rounded-md text-blue-700 bg-blue-50 hover:bg-blue-100">
                    Editar Contrato
                  </Link>
                </div>
              </div>

              <div v-if="empleado.banco_principal" class="bg-green-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-green-900 mb-2">Cuenta Bancaria Principal</h4>
                <div class="space-y-2">
                  <div class="text-sm text-green-800">
                    <span class="font-medium">Banco:</span> {{ empleado.banco_principal.nombre_banco }}
                  </div>
                  <div class="text-sm text-green-800">
                    <span class="font-medium">Tipo:</span> {{ empleado.banco_principal.tipo_cuenta_texto }}
                  </div>
                  <div class="text-sm text-green-800">
                    <span class="font-medium">Cuenta:</span> ****{{ empleado.banco_principal.num_cuenta.slice(-4) }}
                  </div>
                </div>
                <div class="mt-3">
                  <Link :href="`/bancos-empleado/${empleado.banco_principal.id}/edit`" class="inline-flex items-center px-3 py-1 border border-green-300 text-xs font-medium rounded-md text-green-700 bg-green-50 hover:bg-green-100">
                    Editar Cuenta
                  </Link>
                </div>
              </div>

              <div v-if="!empleado.contrato_activo" class="bg-yellow-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-yellow-900 mb-2">Sin Contrato Activo</h4>
                <div class="text-sm text-yellow-800">
                  Este empleado no tiene un contrato activo. 
                  <Link :href="`/contratos/create?empleado_id=${empleado.id}`" class="text-yellow-600 hover:text-yellow-800 underline">
                    Crear un contrato
                  </Link>
                </div>
              </div>

              <div v-if="!empleado.banco_principal" class="bg-yellow-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-yellow-900 mb-2">Sin Cuenta Bancaria Principal</h4>
                <div class="text-sm text-yellow-800">
                  Este empleado no tiene una cuenta bancaria principal.
                  <Link :href="`/bancos-empleado/create?empleado_id=${empleado.id}`" class="text-yellow-600 hover:text-yellow-800 underline">
                    Agregar una cuenta
                  </Link>
                </div>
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
                  <div v-if="form.fecha_nacimiento" class="text-sm text-gray-600">
                    Nacimiento: {{ new Date(form.fecha_nacimiento).toLocaleDateString('es-CO') }}
                  </div>
                </div>
              </div>
              
              <div>
                <h4 class="text-sm font-medium text-gray-500 mb-2">Cambios Detectados</h4>
                <div class="space-y-2">
                  <div v-if="form.primer_nombre !== empleado.primer_nombre" class="text-sm text-orange-600">
                    <span class="font-medium">Nombre:</span> {{ empleado.primer_nombre }} → {{ form.primer_nombre }}
                  </div>
                  <div v-if="form.primer_apellido !== empleado.primer_apellido" class="text-sm text-orange-600">
                    <span class="font-medium">Apellido:</span> {{ empleado.primer_apellido }} → {{ form.primer_apellido }}
                  </div>
                  <div v-if="form.email !== empleado.email" class="text-sm text-orange-600">
                    <span class="font-medium">Email:</span> {{ empleado.email || 'N/A' }} → {{ form.email || 'N/A' }}
                  </div>
                  <div v-if="form.telefono !== empleado.telefono" class="text-sm text-orange-600">
                    <span class="font-medium">Teléfono:</span> {{ empleado.telefono || 'N/A' }} → {{ form.telefono || 'N/A' }}
                  </div>
                  <div v-if="form.genero !== empleado.genero" class="text-sm text-orange-600">
                    <span class="font-medium">Género:</span> {{ empleado.genero || 'N/A' }} → {{ form.genero || 'N/A' }}
                  </div>
                </div>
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
            {{ form.processing ? 'Guardando...' : 'Guardar Cambios' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
