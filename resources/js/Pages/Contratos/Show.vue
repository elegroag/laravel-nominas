<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Empleado {
  id: number
  primer_nombre: string
  segundo_nombre?: string
  primer_apellido: string
  segundo_apellido?: string
  nombre_completo: string
  num_doc: string
  email?: string
  telefono?: string
}

interface Empresa {
  id: number
  razon_social: string
  nit: string
}

interface Cargo {
  id: number
  nombre: string
  nivel?: number
}

interface CentroCosto {
  id: number
  nombre: string
}

interface TipoContrato {
  id: number
  nombre: string
}

interface LiquidacionEmpleado {
  id: number
  periodo_nomina_id: number
  fecha_liquidacion: string
  total_devengado: number
  total_deducciones: number
  neto_pagar: number
}

interface Novedad {
  id: number
  tipo: string
  descripcion: string
  valor: number
  fecha: string
}

interface AfiliacionSS {
  id: number
  tipo: string
  entidad: string
  numero_afiliacion: string
  fecha_afiliacion: string
}

interface DeduccionEmpleado {
  id: number
  tipo: string
  descripcion: string
  valor: number
  porcentaje: number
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
  antiguedad_meses: number
  antiguedad_anios: number
  esta_vigente: boolean
  dias_para_vencer?: number
  tiene_fecha_fin: boolean
  liquidacionesEmpleado: LiquidacionEmpleado[]
  novedades: Novedad[]
  afiliacionesSS: AfiliacionSS[]
  deduccionesEmpleado: DeduccionEmpleado[]
}

interface Props {
  contrato: Contrato
  estadisticas: {
    antiguedad_dias: number
    antiguedad_meses: number
    antiguedad_anios: number
    esta_vigente: boolean
    tiene_fecha_fin: boolean
    dias_para_vencer: number | null
    total_liquidaciones: number
    total_novedades: number
    total_afiliaciones: number
    total_deducciones: number
  }
}

const props = defineProps<Props>()

const tabActiva = ref('informacion')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const cambiarEstado = () => {
  const nuevoEstado = props.contrato.estado === 'ACTIVO' ? 'SUSPENDIDO' : 'ACTIVO'
  if (confirm(`¿Está seguro de cambiar el estado del contrato a ${nuevoEstado}?`)) {
    router.post(`/contratos/${props.contrato.id}/cambiar-estado`, {
      estado: nuevoEstado
    }, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarContrato = () => {
  if (confirm(`¿Está seguro de eliminar el contrato de ${props.contrato.empleado.nombre_completo}? Esta acción no se puede deshacer.`)) {
    router.delete(`/contratos/${props.contrato.id}`, {
      onSuccess: () => {
        router.visit('/contratos')
      }
    })
  }
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatearSalario = (salario: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(salario)
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 0,
    maximumFractionDigits: 2,
  }).format(valor)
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

const getVigenciaColor = (estaVigente: boolean, diasParaVencer?: number | null) => {
  if (!estaVigente) return 'bg-red-100 text-red-800'
  if (diasParaVencer && diasParaVencer <= 30) return 'bg-yellow-100 text-yellow-800'
  return 'bg-green-100 text-green-800'
}

const getVigenciaTexto = (estaVigente: boolean, diasParaVencer?: number | null) => {
  if (!estaVigente) return 'Vencido'
  if (!diasParaVencer) return 'Indefinido'
  if (diasParaVencer <= 30) return `Por vencer (${diasParaVencer} días)`
  return 'Vigente'
}

const getIconPath = (iconName: string) => {
  const icons: Record<string, string> = {
    'briefcase': 'M21 13.255A13.18 13.18 0 0112 21c-4.47 0-8.268-2.943-9.543-7a13.18 13.18 0 019.543-7A13.18 13.18 0 0121 13.255z',
    'calendar': 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    'dollar-sign': 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    'user': 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    'building': 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    'shield': 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
    'document': 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'
  }
  return icons[iconName] || icons['briefcase']
}

// Computed properties para estadísticas adicionales
const totalLiquidaciones = computed(() => {
  return props.contrato.liquidacionesEmpleado.reduce((sum, l) => sum + l.neto_pagar, 0)
})

const totalDeducciones = computed(() => {
  return props.contrato.deduccionesEmpleado.reduce((sum, d) => sum + d.valor, 0)
})

const promedioNovedades = computed(() => {
  if (props.contrato.novedades.length === 0) return 0
  const total = props.contrato.novedades.reduce((sum, n) => sum + Math.abs(n.valor), 0)
  return total / props.contrato.novedades.length
})
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Contrato</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información detallada del contrato laboral
            </p>
          </div>
          <div class="flex space-x-3">
            <Link href="/contratos" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
              </svg>
              Volver
            </Link>
            <Link :href="`/contratos/${contrato.id}/edit`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Contract Info Card -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-6 py-4 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <div class="flex-shrink-0 h-12 w-12">
                <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                  <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path :d="getIconPath('briefcase')"></path>
                  </svg>
                </div>
              </div>
              <div class="ml-4">
                <h2 class="text-xl font-semibold text-gray-900">{{ contrato.empleado.nombre_completo }}</h2>
                <p class="text-sm text-gray-600">{{ contrato.empresa.razon_social }} - {{ contrato.cargo.nombre }}</p>
              </div>
            </div>
            <div class="flex items-center space-x-2">
              <span :class="getEstadoColor(contrato.estado)">
                {{ contrato.estado_texto }}
              </span>
              <span :class="getVigenciaColor(contrato.esta_vigente, estadisticas.dias_para_vencer)">
                {{ getVigenciaTexto(contrato.esta_vigente, estadisticas.dias_para_vencer) }}
              </span>
            </div>
          </div>
        </div>
        
        <div class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Información del Contrato</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Empleado:</span> {{ contrato.empleado.nombre_completo }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Documento:</span> {{ contrato.empleado.num_doc }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Empresa:</span> {{ contrato.empresa.razon_social }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Cargo:</span> {{ contrato.cargo.nombre }}
                </div>
                <div v-if="contrato.centro_costo" class="text-sm text-gray-900">
                  <span class="font-medium">Centro Costo:</span> {{ contrato.centro_costo.nombre }}
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Fechas y Duración</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Fecha Ingreso:</span> {{ formatearFecha(contrato.fecha_ingreso) }}
                </div>
                <div v-if="contrato.fecha_fin" class="text-sm text-gray-900">
                  <span class="font-medium">Fecha Fin:</span> {{ formatearFecha(contrato.fecha_fin) }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Antigüedad:</span> {{ estadisticas.antiguedad_anios }} años, {{ estadisticas.antiguedad_meses }} meses
                </div>
                <div v-if="estadisticas.dias_para_vencer" class="text-sm text-gray-900">
                  <span class="font-medium">Días para vencer:</span> {{ estadisticas.dias_para_vencer }}
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Información Salarial</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Salario Base:</span> {{ contrato.salario_formateado }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Tipo Salario:</span> 
                  <span :class="getTipoSalarioColor(contrato.tipo_salario)">
                    {{ contrato.tipo_salario }}
                  </span>
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Tipo Contrato:</span> {{ contrato.tipo_contrato.nombre }}
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Contacto del Empleado</h3>
              <div class="space-y-2">
                <div v-if="contrato.empleado.email" class="text-sm text-gray-900">
                  <span class="font-medium">Email:</span> {{ contrato.empleado.email }}
                </div>
                <div v-if="contrato.empleado.telefono" class="text-sm text-gray-900">
                  <span class="font-medium">Teléfono:</span> {{ contrato.empleado.telefono }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="bg-white shadow rounded-lg">
        <div class="border-b border-gray-200">
          <nav class="flex -mb-px">
            <button
              @click="cambiarTab('informacion')"
              :class="[
                'py-4 px-6 border-b-2 font-medium text-sm',
                tabActiva === 'informacion'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Información General
            </button>
            <button
              @click="cambiarTab('progreso')"
              :class="[
                'py-4 px-6 border-b-2 font-medium text-sm',
                tabActiva === 'progreso'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Progreso
            </button>
            <button
              @click="cambiarTab('liquidaciones')"
              :class="[
                'py-4 px-6 border-b-2 font-medium text-sm',
                tabActiva === 'liquidaciones'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Liquidaciones
            </button>
          </nav>
        </div>

        <!-- Tab Content -->
        <div class="p-6">
          <!-- Información General Tab -->
          <div v-if="tabActiva === 'informacion'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Detalles del Contrato</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Tipo de Contrato:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ contrato.tipo_contrato.nombre }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Estado:</span>
                    <span :class="getEstadoColor(contrato.estado)">
                      {{ contrato.estado_texto }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Vigencia:</span>
                    <span :class="getVigenciaColor(contrato.esta_vigente, estadisticas.dias_para_vencer)">
                      {{ getVigenciaTexto(contrato.esta_vigente, estadisticas.dias_para_vencer) }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Término:</span>
                    <span class="text-sm text-gray-900 font-medium">
                      {{ contrato.tiene_fecha_fin ? 'Término fijo' : 'Indefinido' }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="bg-blue-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información Salarial</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Salario Base:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ contrato.salario_formateado }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Tipo de Salario:</span>
                    <span :class="getTipoSalarioColor(contrato.tipo_salario)">
                      {{ contrato.tipo_salario }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Salario Anual:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ formatearSalario(contrato.salario_base * 12) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Salario Mensual:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ contrato.salario_formateado }}</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-green-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Tiempo Laboral</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Fecha de Ingreso:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ formatearFecha(contrato.fecha_ingreso) }}</span>
                  </div>
                  <div v-if="contrato.fecha_fin" class="flex justify-between">
                    <span class="text-sm text-gray-500">Fecha de Fin:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ formatearFecha(contrato.fecha_fin) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Antigüedad:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.antiguedad_anios }} años</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Meses trabajados:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.antiguedad_meses }} meses</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Días trabajados:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.antiguedad_dias }} días</span>
                  </div>
                </div>
              </div>

              <div class="bg-purple-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Resumen de Actividad</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Total Liquidaciones:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.total_liquidaciones }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Total Novedades:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.total_novedades }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Total Afiliaciones SS:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.total_afiliaciones }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Total Deducciones:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.total_deducciones }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Progreso Tab -->
          <div v-if="tabActiva === 'progreso'" class="space-y-6">
            <div class="bg-gray-50 rounded-lg p-6">
              <h3 class="text-lg font-medium text-gray-900 mb-4">Progreso del Contrato</h3>
              <div class="space-y-4">
                <div>
                  <div class="flex justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Antigüedad</span>
                    <span class="text-sm text-gray-500">{{ estadisticas.antiguedad_dias }} días</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-blue-600 h-2 rounded-full" :style="{ width: `${Math.min((estadisticas.antiguedad_dias / 3650) * 100, 100)}%` }"></div>
                  </div>
                  <p class="text-xs text-gray-500 mt-1">{{ Math.round((estadisticas.antiguedad_dias / 3650) * 100) }}% de 10 años</p>
                </div>

                <div v-if="contrato.fecha_fin">
                  <div class="flex justify-between mb-2">
                    <span class="text-sm font-medium text-gray-700">Tiempo restante</span>
                    <span class="text-sm text-gray-500">{{ estadisticas.dias_para_vencer || 0 }} días</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-2">
                    <div :class="estadisticas.dias_para_vencer && estadisticas.dias_para_vencer <= 30 ? 'bg-yellow-600' : 'bg-green-600'" class="h-2 rounded-full" :style="{ width: `${Math.min(((estadisticas.dias_para_vencer || 0) / 365) * 100, 100)}%` }"></div>
                  </div>
                  <p class="text-xs text-gray-500 mt-1">{{ Math.round(((estadisticas.dias_para_vencer || 0) / 365) * 100) }}% del período</p>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <div class="bg-blue-50 rounded-lg p-4">
                <div class="flex items-center">
                  <div class="flex-shrink-0">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                  </div>
                  <div class="ml-3">
                    <p class="text-sm font-medium text-gray-900">Estado Vigente</p>
                    <p class="text-lg font-semibold text-gray-900">{{ contrato.esta_vigente ? 'Sí' : 'No' }}</p>
                  </div>
                </div>
              </div>

              <div class="bg-green-50 rounded-lg p-4">
                <div class="flex items-center">
                  <div class="flex-shrink-0">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                  </div>
                  <div class="ml-3">
                    <p class="text-sm font-medium text-gray-900">Liquidaciones</p>
                    <p class="text-lg font-semibold text-gray-900">{{ estadisticas.total_liquidaciones }}</p>
                  </div>
                </div>
              </div>

              <div class="bg-yellow-50 rounded-lg p-4">
                <div class="flex items-center">
                  <div class="flex-shrink-0">
                    <svg class="w-8 h-8 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                  </div>
                  <div class="ml-3">
                    <p class="text-sm font-medium text-gray-900">Novedades</p>
                    <p class="text-lg font-semibold text-gray-900">{{ estadisticas.total_novedades }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Liquidaciones Tab -->
          <div v-if="tabActiva === 'liquidaciones'" class="space-y-4">
            <div v-if="contrato.liquidacionesEmpleado && contrato.liquidacionesEmpleado.length > 0">
              <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                <table class="min-w-full divide-y divide-gray-300">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Período
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Fecha
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Devengado
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Deducciones
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Neto
                      </th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="liquidacion in contrato.liquidacionesEmpleado" :key="liquidacion.id">
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ liquidacion.periodo_nomina_id }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ formatearFecha(liquidacion.fecha_liquidacion) }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ formatearMoneda(liquidacion.total_devengado) }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ formatearMoneda(liquidacion.total_deducciones) }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ formatearMoneda(liquidacion.neto_pagar) }}
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
              
              <div class="mt-4 bg-gray-50 rounded-lg p-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div class="text-center">
                    <p class="text-sm text-gray-500">Total Devengado</p>
                    <p class="text-lg font-semibold text-gray-900">{{ formatearMoneda(totalLiquidaciones) }}</p>
                  </div>
                  <div class="text-center">
                    <p class="text-sm text-gray-500">Total Deducciones</p>
                    <p class="text-lg font-semibold text-gray-900">{{ formatearMoneda(totalDeducciones) }}</p>
                  </div>
                  <div class="text-center">
                    <p class="text-sm text-gray-500">Promedio Neto</p>
                    <p class="text-lg font-semibold text-gray-900">
                      {{ formatearMoneda(totalLiquidaciones / contrato.liquidacionesEmpleado.length) }}
                    </p>
                  </div>
                </div>
              </div>
            </div>
            <div v-else class="text-center py-8">
              <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
              </svg>
              <h3 class="mt-2 text-sm font-medium text-gray-900">Sin liquidaciones</h3>
              <p class="mt-1 text-sm text-gray-500">Este contrato no tiene liquidaciones registradas.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="mt-6 flex justify-end space-x-3">
        <button
          @click="cambiarEstado"
          class="inline-flex items-center px-4 py-2 border border-yellow-300 text-sm font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Cambiar Estado
        </button>
        <button
          @click="eliminarContrato"
          class="inline-flex items-center px-4 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
          </svg>
          Eliminar Contrato
        </button>
      </div>
    </div>
  </div>
</template>
