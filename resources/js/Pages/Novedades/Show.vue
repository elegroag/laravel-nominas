<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'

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
  updated_at: string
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
  usuario_aprobacion?: {
    id: number
    nombre: string
  }
  usuario_creador?: {
    id: number
    nombre: string
  }
}

interface Props {
  novedad: Novedad
  estadisticas: {
    dias_calculados: number
    horas_calculadas: number
    valor_calculado: number
    valor_formateado: string
    categoria_texto: string
    requiere_soporte: boolean
    tiene_soporte: boolean
    descuenta_dias: boolean
    es_aprobable: boolean
    es_editable: boolean
    es_eliminarable: boolean
  }
}

const props = defineProps<Props>()

const aprobarNovedad = () => {
  if (confirm(`¿Está seguro de aprobar la novedad #${props.novedad.id}?`)) {
    router.post(`/novedades/${props.novedad.id}/aprobar`, {}, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const rechazarNovedad = () => {
  const motivo = prompt('Motivo del rechazo:')
  if (motivo) {
    router.post(`/novedades/${props.novedad.id}/rechazar`, { motivo }, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarNovedad = () => {
  if (confirm(`¿Está seguro de eliminar la novedad #${props.novedad.id}?`)) {
    router.delete(`/novedades/${props.novedad.id}`, {
      onSuccess: () => {
        router.visit('/novedades')
      },
      onError: (errors) => {
        alert(errors.message || 'Error al eliminar la novedad')
      }
    })
  }
}

const getEstadoColor = (estado: string) => {
  switch (estado) {
    case 'PENDIENTE': return 'bg-yellow-100 text-yellow-800'
    case 'APROBADO': return 'bg-green-100 text-green-800'
    case 'RECHAZADO': return 'bg-red-100 text-red-800'
    default: return 'bg-gray-100 text-gray-800'
  }
}

const getEstadoIcon = (estado: string) => {
  switch (estado) {
    case 'PENDIENTE': return 'clock'
    case 'APROBADO': return 'check-circle'
    case 'RECHAZADO': return 'x-circle'
    default: return 'question-mark-circle'
  }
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

const getNaturalezaColor = (naturaleza: string) => {
  return naturaleza === 'DEVENGADO' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const formatearFechaCorta = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const formatearMoneda = (valor: number) => {
  return new Intl.NumberFormat('es-CO', {
    style: 'currency',
    currency: 'COP',
    minimumFractionDigits: 2
  }).format(valor)
}

const formatearDuracion = () => {
  if (props.novedad.tipo_novedad?.categoria === 'HE') {
    return `${props.novedad.cantidad} horas`
  }
  
  if (props.novedad.fecha_inicio && props.novedad.fecha_fin) {
    const inicio = new Date(props.novedad.fecha_inicio)
    const fin = new Date(props.novedad.fecha_fin)
    const dias = Math.ceil((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24)) + 1
    return `${dias} días`
  }
  
  return '1 día'
}

const activeTab = ref('general')

const tabs = [
  { id: 'general', name: 'Información General', icon: 'information-circle' },
  { id: 'detalles', name: 'Detalles y Cálculos', icon: 'calculator' },
  { id: 'historial', name: 'Historial', icon: 'clock' }
]

const esHorasExtra = computed(() => props.novedad.tipo_novedad?.categoria === 'HE')
const esVacacion = computed(() => props.novedad.tipo_novedad?.categoria === 'VACACIONES')
const esAusentismo = computed(() => props.novedad.tipo_novedad?.categoria === 'AUSENTISMO')
const esBonificacion = computed(() => props.novedad.tipo_novedad?.categoria === 'BONIFICACION')
const esDescuento = computed(() => props.novedad.tipo_novedad?.categoria === 'DESCUENTO')
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Detalle de Novedad</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información completa de la novedad #{{ novedad.id }}
            </p>
          </div>
          <div class="flex space-x-3">
            <Link href="/novedades" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
              </svg>
              Volver
            </Link>
            <Link v-if="estadisticas.es_editable" :href="`/novedades/${novedad.id}/edit`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <!-- Novedad Info Card -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-4 py-5 sm:p-6">
          <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
              <div class="flex-shrink-0">
                <div class="h-12 w-12 bg-blue-100 rounded-full flex items-center justify-center">
                  <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                  </svg>
                </div>
              </div>
              <div>
                <h2 class="text-xl font-semibold text-gray-900">Novedad #{{ novedad.id }}</h2>
                <p class="text-sm text-gray-500">{{ novedad.tipo_novedad?.nombre }} - {{ novedad.contrato?.empleado?.nombre_completo }}</p>
              </div>
            </div>
            <div class="flex items-center space-x-2">
              <span :class="getEstadoColor(novedad.estado)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                {{ novedad.estado }}
              </span>
              <span :class="getCategoriaColor(novedad.tipo_novedad?.categoria || '')" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                {{ estadisticas.categoria_texto }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="bg-white shadow rounded-lg">
        <div class="border-b border-gray-200">
          <nav class="flex -mb-px">
            <button
              v-for="tab in tabs"
              :key="tab.id"
              @click="activeTab = tab.id"
              :class="[
                activeTab === tab.id
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                'group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm'
              ]"
            >
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
              </svg>
              {{ tab.name }}
            </button>
          </nav>
        </div>

        <div class="p-6">
          <!-- General Tab -->
          <div v-if="activeTab === 'general'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-4">
                <div>
                  <h3 class="text-sm font-medium text-gray-900">Información del Empleado</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Empleado:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.contrato?.empleado?.nombre_completo }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Documento:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.contrato?.empleado?.documento }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Salario:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ formatearMoneda(novedad.contrato?.salario || 0) }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Contrato:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ formatearFecha(novedad.contrato?.fecha_inicio || '') }}</dd>
                    </div>
                  </dl>
                </div>

                <div>
                  <h3 class="text-sm font-medium text-gray-900">Tipo de Novedad</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Tipo:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.tipo_novedad?.nombre }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Código:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.tipo_novedad?.codigo }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Categoría:</dt>
                      <dd>
                        <span :class="getCategoriaColor(novedad.tipo_novedad?.categoria || '')" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                          {{ estadisticas.categoria_texto }}
                        </span>
                      </dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Concepto:</dt>
                      <dd v-if="novedad.tipo_novedad?.concepto">
                        <span :class="getNaturalezaColor(novedad.tipo_novedad.concepto.naturaleza)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                          {{ novedad.tipo_novedad.concepto.nombre }}
                        </span>
                      </dd>
                      <dd v-else class="text-sm text-gray-400">Sin concepto</dd>
                    </div>
                  </dl>
                </div>
              </div>

              <div class="space-y-4">
                <div>
                  <h3 class="text-sm font-medium text-gray-900">Período y Fechas</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Período:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.periodo_nomina?.nombre }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Fecha Inicio:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ formatearFecha(novedad.fecha_inicio) }}</dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Fecha Fin:</dt>
                      <dd class="text-sm font-medium text-gray-900">
                        {{ novedad.fecha_fin ? formatearFecha(novedad.fecha_fin) : 'No aplica' }}
                      </dd>
                    </div>
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Duración:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ formatearDuracion() }}</dd>
                    </div>
                  </dl>
                </div>

                <div>
                  <h3 class="text-sm font-medium text-gray-900">Estado y Aprobación</h3>
                  <dl class="mt-2 space-y-2">
                    <div class="flex justify-between">
                      <dt class="text-sm text-gray-500">Estado:</dt>
                      <dd>
                        <span :class="getEstadoColor(novedad.estado)" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium">
                          {{ novedad.estado }}
                        </span>
                      </dd>
                    </div>
                    <div v-if="novedad.usuario_aprobacion" class="flex justify-between">
                      <dt class="text-sm text-gray-500">Aprobado por:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ novedad.usuario_aprobacion.nombre }}</dd>
                    </div>
                    <div v-if="novedad.fecha_aprobacion" class="flex justify-between">
                      <dt class="text-sm text-gray-500">Fecha Aprobación:</dt>
                      <dd class="text-sm font-medium text-gray-900">{{ formatearFecha(novedad.fecha_aprobacion) }}</dd>
                    </div>
                    <div v-if="novedad.motivo_rechazo" class="flex justify-between">
                      <dt class="text-sm text-gray-500">Motivo Rechazo:</dt>
                      <dd class="text-sm font-medium text-red-600">{{ novedad.motivo_rechazo }}</dd>
                    </div>
                  </dl>
                </div>
              </div>
            </div>

            <div class="mt-6">
              <h3 class="text-sm font-medium text-gray-900 mb-2">Observaciones</h3>
              <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-900">
                  {{ novedad.observaciones || 'Sin observaciones' }}
                </p>
              </div>
            </div>

            <div class="mt-6">
              <h3 class="text-sm font-medium text-gray-900 mb-2">Acciones</h3>
              <div class="flex space-x-3">
                <button
                  v-if="estadisticas.es_aprobable && novedad.estado === 'PENDIENTE'"
                  @click="aprobarNovedad"
                  class="inline-flex items-center px-3 py-2 border border-green-300 text-sm font-medium rounded-md text-green-700 bg-white hover:bg-green-50"
                >
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  Aprobar
                </button>
                <button
                  v-if="estadisticas.es_aprobable && novedad.estado === 'PENDIENTE'"
                  @click="rechazarNovedad"
                  class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
                >
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                  </svg>
                  Rechazar
                </button>
                <button
                  v-if="estadisticas.es_eliminarable"
                  @click="eliminarNovedad"
                  class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
                >
                  <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                  </svg>
                  Eliminar
                </button>
              </div>
            </div>
          </div>

          <!-- Detalles Tab -->
          <div v-if="activeTab === 'detalles'" class="space-y-6">
            <h3 class="text-lg font-medium text-gray-900">Detalles y Cálculos</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-gray-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-900 mb-3">Información Cuantitativa</h4>
                <div class="space-y-2">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Cantidad:</span>
                    <span class="text-sm font-medium text-gray-900">
                      {{ esHorasExtra ? `${novedad.cantidad} horas` : `${estadisticas.dias_calculados} días` }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Valor:</span>
                    <span class="text-sm font-medium text-gray-900">{{ estadisticas.valor_formateado }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Valor Unitario:</span>
                    <span class="text-sm font-medium text-gray-900">
                      {{ formatearMoneda(estadisticas.valor_calculado / (esHorasExtra ? (novedad.cantidad || 1) : estadisticas.dias_calculados || 1)) }}
                    </span>
                  </div>
                </div>
              </div>

              <div class="bg-gray-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-900 mb-3">Características</h4>
                <div class="space-y-2">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Requiere Soporte:</span>
                    <span class="text-sm font-medium" :class="estadisticas.requiere_soporte ? 'text-blue-600' : 'text-gray-400'">
                      {{ estadisticas.requiere_soporte ? 'Sí' : 'No' }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Tiene Soporte:</span>
                    <span class="text-sm font-medium" :class="estadisticas.tiene_soporte ? 'text-green-600' : 'text-red-600'">
                      {{ estadisticas.tiene_soporte ? 'Sí' : 'No' }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-600">Descuenta Días:</span>
                    <span class="text-sm font-medium" :class="estadisticas.descuenta_dias ? 'text-orange-600' : 'text-gray-400'">
                      {{ estadisticas.descuenta_dias ? 'Sí' : 'No' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Detalles por categoría -->
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
              <h4 class="text-sm font-medium text-blue-900 mb-3">Cálculo por Categoría</h4>
              <div class="text-sm text-blue-800">
                <div v-if="esHorasExtra">
                  <p class="font-medium">Horas Extra:</p>
                  <ul class="mt-1 list-disc list-inside text-xs">
                    <li>Valor hora: {{ formatearMoneda((novedad.contrato?.salario || 0) / 240) }}</li>
                    <li>Factor aplicado: 1.25 (hora extra doble)</li>
                    <li>Valor total: {{ estadisticas.valor_formateado }}</li>
                  </ul>
                </div>
                <div v-else-if="esAusentismo">
                  <p class="font-medium">Ausentismo:</p>
                  <ul class="mt-1 list-disc list-inside text-xs">
                    <li>Días de ausencia: {{ estadisticas.dias_calculados }}</li>
                    <li>Valor por día: {{ formatearMoneda((novedad.contrato?.salario || 0) / 30) }}</li>
                    <li>Valor total: {{ estadisticas.valor_formateado }}</li>
                    <li>Descuenta días trabajados: Sí</li>
                  </ul>
                </div>
                <div v-else-if="esVacacion">
                  <p class="font-medium">Vacaciones:</p>
                  <ul class="mt-1 list-disc list-inside text-xs">
                    <li>Días de vacaciones: {{ estadisticas.dias_calculados }}</li>
                    <li>Valor por día: {{ formatearMoneda((novedad.contrato?.salario || 0) / 30) }}</li>
                    <li>Valor total: {{ estadisticas.valor_formateado }}</li>
                    <li>No descuenta días trabajados</li>
                  </ul>
                </div>
                <div v-else-if="esBonificacion">
                  <p class="font-medium">Bonificación:</p>
                  <ul class="mt-1 list-disc list-inside text-xs">
                    <li>Valor manual: {{ estadisticas.valor_formateado }}</li>
                    <li>Naturaleza: Devengado</li>
                    <li>No descuenta días trabajados</li>
                  </ul>
                </div>
                <div v-else-if="esDescuento">
                  <p class="font-medium">Descuento:</p>
                  <ul class="mt-1 list-disc list-inside text-xs">
                    <li>Valor manual: {{ estadisticas.valor_formateado }}</li>
                    <li>Naturaleza: Deducción</li>
                    <li>Generalmente no descuenta días</li>
                  </ul>
                </div>
              </div>
            </div>
          </div>

          <!-- Historial Tab -->
          <div v-if="activeTab === 'historial'" class="space-y-6">
            <h3 class="text-lg font-medium text-gray-900">Historial de Cambios</h3>
            
            <div class="space-y-4">
              <div class="bg-gray-50 rounded-lg p-4">
                <div class="flex items-center justify-between">
                  <div>
                    <div class="text-sm font-medium text-gray-900">Creación de la novedad</div>
                    <div class="text-xs text-gray-500">Creado por: {{ novedad.usuario_creador?.nombre || 'Sistema' }}</div>
                  </div>
                  <div class="text-right">
                    <div class="text-sm text-gray-900">{{ formatearFechaCorta(novedad.created_at) }}</div>
                    <div class="text-xs text-gray-500">{{ formatearFecha(novedad.created_at) }}</div>
                  </div>
                </div>
              </div>

              <div v-if="novedad.updated_at !== novedad.created_at" class="bg-gray-50 rounded-lg p-4">
                <div class="flex items-center justify-between">
                  <div>
                    <div class="text-sm font-medium text-gray-900">Última actualización</div>
                    <div class="text-xs text-gray-500">Modificado por: Usuario</div>
                  </div>
                  <div class="text-right">
                    <div class="text-sm text-gray-900">{{ formatearFechaCorta(novedad.updated_at) }}</div>
                    <div class="text-xs text-gray-500">{{ formatearFecha(novedad.updated_at) }}</div>
                  </div>
                </div>
              </div>

              <div v-if="novedad.fecha_aprobacion" class="bg-green-50 rounded-lg p-4">
                <div class="flex items-center justify-between">
                  <div>
                    <div class="text-sm font-medium text-green-900">Aprobación</div>
                    <div class="text-xs text-green-700">Aprobado por: {{ novedad.usuario_aprobacion?.nombre }}</div>
                  </div>
                  <div class="text-right">
                    <div class="text-sm text-green-900">{{ formatearFechaCorta(novedad.fecha_aprobacion) }}</div>
                    <div class="text-xs text-green-700">{{ formatearFecha(novedad.fecha_aprobacion) }}</div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
