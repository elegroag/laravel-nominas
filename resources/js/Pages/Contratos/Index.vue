<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Contrato {
  id: number
  empleado: {
    id: number
    primer_nombre: string
    segundo_nombre?: string
    primer_apellido: string
    segundo_apellido?: string
    nombre_completo: string
    num_doc: string
  }
  empresa: {
    id: number
    razon_social: string
  }
  cargo: {
    id: number
    nombre: string
  }
  centro_costo?: {
    id: number
    nombre: string
  }
  tipo_contrato: {
    id: number
    nombre: string
  }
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
  contratos: {
    data: Contrato[]
    links: Array<{ url: string | null; label: string; active: boolean }>
    meta: {
      current_page: number
      last_page: number
      per_page: number
      total: number
      from?: number
      to?: number
    }
  }
  filters: {
    search?: string
    empresa_id?: string
    cargo_id?: string
    centro_costo_id?: string
    tipo_contrato_id?: string
    estado?: string
    tipo_salario?: string
    fecha_ingreso_desde?: string
    fecha_ingreso_hasta?: string
    salario_min?: string
    salario_max?: string
    vigentes?: string
  }
  empresas: Array<{ id: number; razon_social: string }>
  cargos: Array<{ id: number; nombre: string }>
  centrosCosto: Array<{ id: number; nombre: string }>
  tiposContrato: Array<{ id: number; nombre: string }>
  estadisticas: {
    total_contratos: number
    activos: number
    suspendidos: number
    retirados: number
    vigentes: number
    salario_promedio: number
  }
}

const props = defineProps<Props>()

const search = ref(props.filters.search || '')
const empresaId = ref(props.filters.empresa_id || '')
const cargoId = ref(props.filters.cargo_id || '')
const centroCostoId = ref(props.filters.centro_costo_id || '')
const tipoContratoId = ref(props.filters.tipo_contrato_id || '')
const estado = ref(props.filters.estado || '')
const tipoSalario = ref(props.filters.tipo_salario || '')
const fechaIngresoDesde = ref(props.filters.fecha_ingreso_desde || '')
const fechaIngresoHasta = ref(props.filters.fecha_ingreso_hasta || '')
const salarioMin = ref(props.filters.salario_min || '')
const salarioMax = ref(props.filters.salario_max || '')
const vigentes = ref(props.filters.vigentes || '')

const aplicarFiltros = () => {
  router.get('/contratos', {
    search: search.value,
    empresa_id: empresaId.value,
    cargo_id: cargoId.value,
    centro_costo_id: centroCostoId.value,
    tipo_contrato_id: tipoContratoId.value,
    estado: estado.value,
    tipo_salario: tipoSalario.value,
    fecha_ingreso_desde: fechaIngresoDesde.value,
    fecha_ingreso_hasta: fechaIngresoHasta.value,
    salario_min: salarioMin.value,
    salario_max: salarioMax.value,
    vigentes: vigentes.value,
  }, { preserveState: true })
}

const limpiarFiltros = () => {
  search.value = ''
  empresaId.value = ''
  cargoId.value = ''
  centroCostoId.value = ''
  tipoContratoId.value = ''
  estado.value = ''
  tipoSalario.value = ''
  fechaIngresoDesde.value = ''
  fechaIngresoHasta.value = ''
  salarioMin.value = ''
  salarioMax.value = ''
  vigentes.value = ''
  aplicarFiltros()
}

const cambiarEstado = (contrato: Contrato) => {
  const nuevoEstado = contrato.estado === 'ACTIVO' ? 'SUSPENDIDO' : 'ACTIVO'
  if (confirm(`¿Está seguro de cambiar el estado del contrato a ${nuevoEstado}?`)) {
    router.post(`/contratos/${contrato.id}/cambiar-estado`, {
      estado: nuevoEstado
    }, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarContrato = (contrato: Contrato) => {
  if (confirm(`¿Está seguro de eliminar el contrato de ${contrato.empleado.nombre_completo}? Esta acción no se puede deshacer.`)) {
    router.delete(`/contratos/${contrato.id}`, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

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

const getVigenciaColor = (estaVigente: boolean) => {
  return estaVigente ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const calcularAntiguedad = (dias: number) => {
  const años = Math.floor(dias / 365)
  const meses = Math.floor((dias % 365) / 30)
  if (años > 0) {
    return `${años}a ${meses}m`
  }
  return `${meses}m`
}

const getIconPath = (iconName: string) => {
  const icons: Record<string, string> = {
    'briefcase': 'M21 13.255A13.18 13.18 0 0112 21c-4.47 0-8.268-2.943-9.543-7a13.18 13.18 0 019.543-7A13.18 13.18 0 0121 13.255z',
    'calendar': 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    'dollar-sign': 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    'check-circle': 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    'x-circle': 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z'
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
            <h1 class="text-2xl font-semibold text-gray-900">Contratos</h1>
            <p class="mt-1 text-sm text-gray-600">
              Gestión de contratos laborales y relaciones con empleados
            </p>
          </div>
          <Link href="/contratos/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            Nuevo Contrato
          </Link>
        </div>
      </div>
    </div>

    <!-- Statistics Cards -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Total</p>
              <p class="text-lg font-semibold text-gray-900">{{ estadisticas.total_contratos }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Activos</p>
              <p class="text-lg font-semibold text-gray-900">{{ estadisticas.activos }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Suspendidos</p>
              <p class="text-lg font-semibold text-gray-900">{{ estadisticas.suspendidos }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Retirados</p>
              <p class="text-lg font-semibold text-gray-900">{{ estadisticas.retirados }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Salario Promedio</p>
              <p class="text-lg font-semibold text-gray-900">${{ Math.round(estadisticas.salario_promedio).toLocaleString() }}</p>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
              </div>
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Vigentes</p>
              <p class="text-lg font-semibold text-gray-900">{{ estadisticas.vigentes }}</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Buscar</label>
            <input
              v-model="search"
              type="text"
              placeholder="Empleado, empresa, cargo..."
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @keyup.enter="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Empresa</label>
            <select
              v-model="empresaId"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todas</option>
              <option v-for="empresa in empresas" :key="empresa.id" :value="empresa.id">
                {{ empresa.razon_social }}
              </option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cargo</label>
            <select
              v-model="cargoId"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option v-for="cargo in cargos" :key="cargo.id" :value="cargo.id">
                {{ cargo.nombre }}
              </option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
            <select
              v-model="estado"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option value="ACTIVO">Activo</option>
              <option value="SUSPENDIDO">Suspendido</option>
              <option value="RETIRADO">Retirado</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo Contrato</label>
            <select
              v-model="tipoContratoId"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option v-for="tipo in tiposContrato" :key="tipo.id" :value="tipo.id">
                {{ tipo.nombre }}
              </option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tipo Salario</label>
            <select
              v-model="tipoSalario"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option value="ORDINARIO">Ordinario</option>
              <option value="INTEGRAL">Integral</option>
            </select>
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Ingreso Desde</label>
            <input
              v-model="fechaIngresoDesde"
              type="date"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Ingreso Hasta</label>
            <input
              v-model="fechaIngresoHasta"
              type="date"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Salario Mínimo</label>
            <input
              v-model="salarioMin"
              type="number"
              placeholder="0"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Salario Máximo</label>
            <input
              v-model="salarioMax"
              type="number"
              placeholder="0"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            />
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Vigencia</label>
            <select
              v-model="vigentes"
              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              @change="aplicarFiltros"
            >
              <option value="">Todos</option>
              <option value="si">Vigentes</option>
              <option value="no">Vencidos</option>
            </select>
          </div>
          
          <div class="flex items-end space-x-2">
            <button
              @click="aplicarFiltros"
              class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
            >
              Filtrar
            </button>
            <button
              @click="limpiarFiltros"
              class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
            >
              Limpiar
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Results -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <div class="bg-white shadow rounded-lg">
        <div class="overflow-hidden">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empleado
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Empresa / Cargo
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Período
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Salario
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Estado
                </th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Acciones
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="contrato in props.contratos.data" :key="contrato.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">
                        {{ contrato.empleado.nombre_completo }}
                      </div>
                      <div class="text-sm text-gray-500">
                        {{ contrato.empleado.num_doc }}
                      </div>
                    </div>
                  </div>
                </td>
                
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    <div class="font-medium">{{ contrato.empresa.razon_social }}</div>
                    <div class="text-gray-500">{{ contrato.cargo.nombre }}</div>
                  </div>
                </td>
                
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    <div>{{ formatearFecha(contrato.fecha_ingreso) }}</div>
                    <div v-if="contrato.fecha_fin" class="text-gray-500">
                      {{ formatearFecha(contrato.fecha_fin) }}
                    </div>
                    <div class="text-xs text-gray-500">
                      {{ calcularAntiguedad(contrato.antiguedad_dias) }}
                    </div>
                  </div>
                </td>
                
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    <div class="font-medium">{{ contrato.salario_formateado }}</div>
                    <div class="text-xs">
                      <span :class="getTipoSalarioColor(contrato.tipo_salario)">
                        {{ contrato.tipo_salario }}
                      </span>
                    </div>
                  </div>
                </td>
                
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex flex-col space-y-1">
                    <span :class="getEstadoColor(contrato.estado)">
                      {{ contrato.estado_texto }}
                    </span>
                    <span :class="getVigenciaColor(contrato.esta_vigente)">
                      {{ contrato.esta_vigente ? 'Vigente' : 'Vencido' }}
                    </span>
                  </div>
                </td>
                
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                  <div class="flex items-center justify-end space-x-2">
                    <Link :href="`/contratos/${contrato.id}`" class="text-blue-600 hover:text-blue-900">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link :href="`/contratos/${contrato.id}/edit`" class="text-indigo-600 hover:text-indigo-900">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      @click="cambiarEstado(contrato)"
                      class="text-yellow-600 hover:text-yellow-900"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                      </svg>
                    </button>
                    <button
                      @click="eliminarContrato(contrato)"
                      class="text-red-600 hover:text-red-900"
                    >
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        
        <!-- Pagination -->
        <div class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6">
          <div class="flex-1 flex justify-between sm:hidden">
            <Link :href="props.contratos.links[0]?.url || '#'" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              Previous
            </Link>
            <Link :href="props.contratos.links[props.contratos.links.length - 1]?.url || '#'" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              Next
            </Link>
          </div>
          <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
              <p class="text-sm text-gray-700">
                Mostrando
                <span class="font-medium">{{ props.contratos.meta.from || 0 }}</span>
                a
                <span class="font-medium">{{ props.contratos.meta.to || 0 }}</span>
                de
                <span class="font-medium">{{ props.contratos.meta.total }}</span>
                resultados
              </p>
            </div>
            <div>
              <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                <Link
                  v-for="(link, index) in props.contratos.links"
                  :key="index"
                  :href="link.url || '#'"
                  :class="[
                    'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
                    link.active
                      ? 'z-10 bg-blue-50 border-blue-500 text-blue-600'
                      : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50'
                  ]"
                  v-html="link.label"
                />
              </nav>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
