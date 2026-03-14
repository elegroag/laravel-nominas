<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    estadisticas: any
    ultimasActividades: any
}

const props = defineProps<Props>()

// Computed
const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'CALCULADA': 'Calculada',
        'APROBADA': 'Aprobada',
        'PAGADA': 'Pagada',
        'PENDIENTE': 'Pendiente',
        'PROCESADO': 'Procesado',
        'RECHAZADO': 'Rechazado',
        'GENERADA': 'Generada',
        'PROCESADA': 'Procesada',
        'ACTIVO': 'Activo',
        'INACTIVO': 'Inactivo',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string, tipo: string = 'default') => {
    if (tipo === 'liquidacion') {
        const colores: { [key: string]: string } = {
            'CALCULADA': 'text-gray-600 bg-gray-50',
            'APROBADA': 'text-yellow-600 bg-yellow-50',
            'PAGADA': 'text-green-600 bg-green-50',
        }
        return colores[estado] || 'text-gray-600 bg-gray-50'
    }
    
    if (tipo === 'pago') {
        const colores: { [key: string]: string } = {
            'PENDIENTE': 'text-yellow-600 bg-yellow-50',
            'PROCESADO': 'text-blue-600 bg-blue-50',
            'PAGADO': 'text-green-600 bg-green-50',
            'RECHAZADO': 'text-red-600 bg-red-50',
        }
        return colores[estado] || 'text-gray-600 bg-gray-50'
    }
    
    if (tipo === 'orden') {
        const colores: { [key: string]: string } = {
            'GENERADA': 'text-yellow-600 bg-yellow-50',
            'PROCESADA': 'text-blue-600 bg-blue-50',
            'PAGADA': 'text-green-600 bg-green-50',
        }
        return colores[estado] || 'text-gray-600 bg-gray-50'
    }
    
    return 'text-gray-600 bg-gray-50'
}

const getTipoOperadorColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getTipoOperadorLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getFechaFormateada = (fecha: string) => {
    return new Date(fecha).toLocaleString('es-CO')
}

const getFechaCorta = (fecha: string) => {
    return new Date(fecha).toLocaleDateString('es-CO')
}

const getDiasDesde = (fecha: string) => {
    const fechaDate = new Date(fecha)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - fechaDate.getTime()) / (1000 * 60 * 60 * 24))
}

const getMontoFormateado = (monto: number) => {
    return `$${monto?.toLocaleString('es-CO') || '0'}`
}

const getPorcentaje = (valor: number, total: number) => {
    if (total === 0) return 0
    return Math.round((valor / total) * 100)
}

const getProgresoColor = (porcentaje: number) => {
    if (porcentaje >= 80) return 'bg-green-500'
    if (porcentaje >= 50) return 'bg-yellow-500'
    return 'bg-red-500'
}

// Estadísticas calculadas
const totalDeducciones = computed(() => {
    return props.estadisticas?.deducciones_empleado?.total || 0
})

const totalLiquidacionesDefinitivas = computed(() => {
    return props.estadisticas?.liquidaciones_definitivas?.total || 0
})

const totalOrdenesPago = computed(() => {
    return props.estadisticas?.ordenes_pago?.total || 0
})

const totalPagosEmpleado = computed(() => {
    return props.estadisticas?.pagos_empleado?.total || 0
})

const totalOperadoresSS = computed(() => {
    return props.estadisticas?.operadores_ss?.total || 0
})

const totalAfiliacionesSS = computed(() => {
    return props.estadisticas?.afiliaciones_ss?.total || 0
})

const totalLiquidacionesSS = computed(() => {
    return props.estadisticas?.liquidaciones_ss?.total || 0
})

const totalTiposDeduccion = computed(() => {
    return props.estadisticas?.tipos_deduccion?.total || 0
})

// Estadísticas de montos
const totalMontoLiquidacionesDefinitivas = computed(() => {
    return props.estadisticas?.liquidaciones_definitivas?.monto_total || 0
})

const totalMontoOrdenesPago = computed(() => {
    return props.estadisticas?.ordenes_pago?.monto_total || 0
})

const totalMontoPagosEmpleado = computed(() => {
    return props.estadisticas?.pagos_empleado?.monto_total || 0
})

const totalMontoLiquidacionesSS = computed(() => {
    return props.estadisticas?.liquidaciones_ss?.monto_total || 0
})

// Estadísticas por estado
const liquidacionesDefinitivasPorEstado = computed(() => {
    return props.estadisticas?.liquidaciones_definitivas?.por_estado || {}
})

const pagosEmpleadoPorEstado = computed(() => {
    return props.estadisticas?.pagos_empleado?.por_estado || {}
})

const ordenesPagoPorEstado = computed(() => {
    return props.estadisticas?.ordenes_pago?.por_estado || {}
})

const liquidacionesSSPorEstado = computed(() => {
    return props.estadisticas?.liquidaciones_ss?.por_estado || {}
})

const afiliacionesSSActivas = computed(() => {
    return props.estadisticas?.afiliaciones_ss?.activas || 0
})

const operadoresSSActivos = computed(() => {
    return props.estadisticas?.operadores_ss?.activos || 0
})

// Operadores SS por tipo
const operadoresSSPorTipo = computed(() => {
    return props.estadisticas?.operadores_ss?.por_tipo || {}
})

// Liquidaciones SS por tipo de operador
const liquidacionesSSPorTipo = computed(() => {
    return props.estadisticas?.liquidaciones_ss?.por_tipo || {}
})

// Actividades recientes
const ultimasActividades = computed(() => {
    return props.ultimasActividades || []
})

const getTipoActividadIcon = (tipo: string) => {
    const iconos: { [key: string]: string } = {
        'deduccion': '💰',
        'liquidacion_definitiva': '📋',
        'orden_pago': '🏦',
        'pago_empleado': '💳',
        'operador_ss': '🏢',
        'afiliacion_ss': '👥',
        'liquidacion_ss': '📊',
        'tipo_deduccion': '📝',
    }
    return iconos[tipo] || '📄'
}

const getTipoActividadLabel = (tipo: string) => {
    const labels: { [key: string]: string } = {
        'deduccion': 'Deducción',
        'liquidacion_definitiva': 'Liquidación Definitiva',
        'orden_pago': 'Orden de Pago',
        'pago_empleado': 'Pago Empleado',
        'operador_ss': 'Operador SS',
        'afiliacion_ss': 'Afiliación SS',
        'liquidacion_ss': 'Liquidación SS',
        'tipo_deduccion': 'Tipo Deducción',
    }
    return labels[tipo] || tipo
}

const getAccionLabel = (accion: string) => {
    const acciones: { [key: string]: string } = {
        'created': 'Creado',
        'updated': 'Actualizado',
        'deleted': 'Eliminado',
        'approved': 'Aprobado',
        'processed': 'Procesado',
        'paid': 'Pagado',
        'rejected': 'Rechazado',
    }
    return acciones[accion] || accion
}

const getAccionColor = (accion: string) => {
    const colores: { [key: string]: string } = {
        'created': 'text-green-600',
        'updated': 'text-blue-600',
        'deleted': 'text-red-600',
        'approved': 'text-green-600',
        'processed': 'text-blue-600',
        'paid': 'text-green-600',
        'rejected': 'text-red-600',
    }
    return colores[accion] || 'text-gray-600'
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Dashboard de Deducciones y Pagos
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Vista general del sistema de gestión de deducciones y pagos
                </p>
            </div>
        </div>

        <!-- Tarjetas de Estadísticas Generales -->
        <div class="mt-8 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Deducciones -->
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">💰</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">
                                Deducciones
                            </dt>
                            <dd class="text-lg font-medium text-gray-900">
                                {{ totalDeducciones.toLocaleString('es-CO') }}
                            </dd>
                        </dl>
                    </div>
                </div>
                <div class="mt-4">
                    <Link href="/deducciones-empleado" class="text-sm text-indigo-600 hover:text-indigo-900">
                        Ver detalles →
                    </Link>
                </div>
            </div>

            <!-- Liquidaciones Definitivas -->
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">📋</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">
                                Liquidaciones Definitivas
                            </dt>
                            <dd class="text-lg font-medium text-gray-900">
                                {{ totalLiquidacionesDefinitivas.toLocaleString('es-CO') }}
                            </dd>
                        </dl>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">
                        Total: {{ getMontoFormateado(totalMontoLiquidacionesDefinitivas) }}
                    </div>
                    <Link href="/liquidaciones-definitivas" class="text-sm text-indigo-600 hover:text-indigo-900">
                        Ver detalles →
                    </Link>
                </div>
            </div>

            <!-- Órdenes de Pago -->
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">🏦</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">
                                Órdenes de Pago
                            </dt>
                            <dd class="text-lg font-medium text-gray-900">
                                {{ totalOrdenesPago.toLocaleString('es-CO') }}
                            </dd>
                        </dl>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">
                        Total: {{ getMontoFormateado(totalMontoOrdenesPago) }}
                    </div>
                    <Link href="/ordenes-pago" class="text-sm text-indigo-600 hover:text-indigo-900">
                        Ver detalles →
                    </Link>
                </div>
            </div>

            <!-- Pagos Empleado -->
            <div class="bg-white shadow rounded-lg p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <span class="text-3xl">💳</span>
                    </div>
                    <div class="ml-5 w-0 flex-1">
                        <dl>
                            <dt class="text-sm font-medium text-gray-500 truncate">
                                Pagos Empleado
                            </dt>
                            <dd class="text-lg font-medium text-gray-900">
                                {{ totalPagosEmpleado.toLocaleString('es-CO') }}
                            </dd>
                        </dl>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="text-sm text-gray-500">
                        Total: {{ getMontoFormateado(totalMontoPagosEmpleado) }}
                    </div>
                    <Link href="/pagos-empleado" class="text-sm text-indigo-600 hover:text-indigo-900">
                        Ver detalles →
                    </Link>
                </div>
            </div>
        </div>

        <!-- Seguridad Social -->
        <div class="mt-8">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Seguridad Social</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <!-- Operadores SS -->
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-3xl">🏢</span>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">
                                    Operadores SS
                                </dt>
                                <dd class="text-lg font-medium text-gray-900">
                                    {{ totalOperadoresSS.toLocaleString('es-CO') }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-sm text-gray-500">
                            Activos: {{ operadoresSSActivos.toLocaleString('es-CO') }}
                        </div>
                        <Link href="/operadores-ss" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver detalles →
                        </Link>
                    </div>
                </div>

                <!-- Afiliaciones SS -->
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-3xl">👥</span>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">
                                    Afiliaciones SS
                                </dt>
                                <dd class="text-lg font-medium text-gray-900">
                                    {{ totalAfiliacionesSS.toLocaleString('es-CO') }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-sm text-gray-500">
                            Activas: {{ afiliacionesSSActivas.toLocaleString('es-CO') }}
                        </div>
                        <Link href="/afiliaciones-ss" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver detalles →
                        </Link>
                    </div>
                </div>

                <!-- Liquidaciones SS -->
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-3xl">📊</span>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">
                                    Liquidaciones SS
                                </dt>
                                <dd class="text-lg font-medium text-gray-900">
                                    {{ totalLiquidacionesSS.toLocaleString('es-CO') }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <div class="text-sm text-gray-500">
                            Total: {{ getMontoFormateado(totalMontoLiquidacionesSS) }}
                        </div>
                        <Link href="/liquidaciones-ss" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver detalles →
                        </Link>
                    </div>
                </div>

                <!-- Tipos Deducción -->
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <span class="text-3xl">📝</span>
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 truncate">
                                    Tipos Deducción
                                </dt>
                                <dd class="text-lg font-medium text-gray-900">
                                    {{ totalTiposDeduccion.toLocaleString('es-CO') }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                    <div class="mt-4">
                        <Link href="/tipos-deduccion" class="text-sm text-indigo-600 hover:text-indigo-900">
                            Ver detalles →
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos y Estadísticas Detalladas -->
        <div class="mt-8 grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Estados de Liquidaciones Definitivas -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    Estados de Liquidaciones Definitivas
                </h3>
                <div class="space-y-4">
                    <div v-for="(cantidad, estado) in liquidacionesDefinitivasPorEstado" :key="estado" class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(estado, 'liquidacion')}`">
                                {{ getEstadoLabel(estado) }}
                            </span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div 
                                    :class="`h-2 rounded-full ${getProgresoColor(getPorcentaje(cantidad, totalLiquidacionesDefinitivas))}`"
                                    :style="`width: ${getPorcentaje(cantidad, totalLiquidacionesDefinitivas)}%`"
                                ></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900 w-12 text-right">
                                {{ cantidad }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estados de Pagos Empleado -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    Estados de Pagos Empleado
                </h3>
                <div class="space-y-4">
                    <div v-for="(cantidad, estado) in pagosEmpleadoPorEstado" :key="estado" class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(estado, 'pago')}`">
                                {{ getEstadoLabel(estado) }}
                            </span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div 
                                    :class="`h-2 rounded-full ${getProgresoColor(getPorcentaje(cantidad, totalPagosEmpleado))}`"
                                    :style="`width: ${getPorcentaje(cantidad, totalPagosEmpleado)}%`"
                                ></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900 w-12 text-right">
                                {{ cantidad }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Operadores SS por Tipo -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    Operadores SS por Tipo
                </h3>
                <div class="space-y-4">
                    <div v-for="(cantidad, tipo) in operadoresSSPorTipo" :key="tipo" class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoOperadorColor(tipo)}`">
                                {{ getTipoOperadorLabel(tipo) }}
                            </span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div 
                                    :class="`h-2 rounded-full ${getProgresoColor(getPorcentaje(cantidad, totalOperadoresSS))}`"
                                    :style="`width: ${getPorcentaje(cantidad, totalOperadoresSS)}%`"
                                ></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900 w-12 text-right">
                                {{ cantidad }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Liquidaciones SS por Tipo -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    Liquidaciones SS por Tipo
                </h3>
                <div class="space-y-4">
                    <div v-for="(cantidad, tipo) in liquidacionesSSPorTipo" :key="tipo" class="flex items-center justify-between">
                        <div class="flex items-center">
                            <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoOperadorColor(tipo)}`">
                                {{ getTipoOperadorLabel(tipo) }}
                            </span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                                <div 
                                    :class="`h-2 rounded-full ${getProgresoColor(getPorcentaje(cantidad, totalLiquidacionesSS))}`"
                                    :style="`width: ${getPorcentaje(cantidad, totalLiquidacionesSS)}%`"
                                ></div>
                            </div>
                            <span class="text-sm font-medium text-gray-900 w-12 text-right">
                                {{ cantidad }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actividad Reciente -->
        <div class="mt-8">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Actividad Reciente</h2>
            <div class="bg-white shadow rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actividad
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Tipo
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Acción
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Usuario
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Fecha
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr v-for="actividad in ultimasActividades.slice(0, 10)" :key="actividad.id">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="flex items-center">
                                        <span class="text-xl mr-3">{{ getTipoActividadIcon(actividad.tipo) }}</span>
                                        <div>
                                            <div class="font-medium">{{ actividad.descripcion || 'N/A' }}</div>
                                            <div class="text-gray-500">ID: #{{ actividad.registro_id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ getTipoActividadLabel(actividad.tipo) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span :class="`text-sm font-medium ${getAccionColor(actividad.accion)}`">
                                        {{ getAccionLabel(actividad.accion) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ actividad.usuario?.name || 'Sistema' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div>{{ getFechaCorta(actividad.created_at) }}</div>
                                    <div class="text-gray-500">{{ getDiasDesde(actividad.created_at) }} días</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Acciones Rápidas -->
        <div class="mt-8">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Acciones Rápidas</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <Link href="/deducciones-empleado/create">
                    <PrimaryButton class="w-full">
                        💰 Nueva Deducción
                    </PrimaryButton>
                </Link>
                <Link href="/liquidaciones-definitivas/create">
                    <PrimaryButton class="w-full">
                        📋 Nueva Liquidación Definitiva
                    </PrimaryButton>
                </Link>
                <Link href="/ordenes-pago/create">
                    <PrimaryButton class="w-full">
                        🏦 Nueva Orden de Pago
                    </PrimaryButton>
                </Link>
                <Link href="/pagos-empleado/create">
                    <PrimaryButton class="w-full">
                        💳 Nuevo Pago Empleado
                    </PrimaryButton>
                </Link>
                <Link href="/operadores-ss/create">
                    <SecondaryButton class="w-full">
                        🏢 Nuevo Operador SS
                    </SecondaryButton>
                </Link>
                <Link href="/afiliaciones-ss/create">
                    <SecondaryButton class="w-full">
                        👥 Nueva Afiliación SS
                    </SecondaryButton>
                </Link>
                <Link href="/liquidaciones-ss/create">
                    <SecondaryButton class="w-full">
                        📊 Nueva Liquidación SS
                    </SecondaryButton>
                </Link>
                <Link href="/tipos-deduccion/create">
                    <SecondaryButton class="w-full">
                        📝 Nuevo Tipo Deducción
                    </SecondaryButton>
                </Link>
            </div>
        </div>
    </div>
</template>
