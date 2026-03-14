<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    liquidacion: any
    afiliacionesSS: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    afiliacion_ss_id: props.liquidacion.afiliacion_ss_id,
    fecha_inicio: props.liquidacion.fecha_inicio,
    fecha_fin: props.liquidacion.fecha_fin,
    salario_base: props.liquidacion.salario_base,
    dias_trabajados: props.liquidacion.dias_trabajados,
    total_empleado: props.liquidacion.total_empleado,
    total_empleador: props.liquidacion.total_empleador,
    total_aportes: props.liquidacion.total_aportes,
    estado: props.liquidacion.estado,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.put(`/liquidaciones-ss/${props.liquidacion.id}`, {
        onSuccess: () => {
            router.visit(`/liquidaciones-ss/${props.liquidacion.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/liquidaciones-ss/${props.liquidacion.id}`)
}

const calcularLiquidacion = () => {
    if (!form.afiliacion_ss_id || !form.fecha_inicio || !form.fecha_fin) return

    const afiliacion = props.afiliacionesSS.find(a => a.id === parseInt(form.afiliacion_ss_id))
    if (!afiliacion) return

    // Calcular días trabajados
    const inicio = new Date(form.fecha_inicio)
    const fin = new Date(form.fecha_fin)
    const diasTrabajados = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24)) + 1
    
    // Obtener salario base del contrato
    const salarioBase = afiliacion.contrato?.salario_base || 0
    
    // Calcular aportes según tipo de operador
    let totalEmpleado = 0
    let totalEmpleador = 0
    
    const tipoOperador = afiliacion.operador_ss?.tipo
    
    if (tipoOperador === 'PENSION') {
        // Pension: 4% empleado, 12% empleador (16% total)
        totalEmpleado = salarioBase * 0.04
        totalEmpleador = salarioBase * 0.12
    } else if (tipoOperador === 'SALUD') {
        // Salud: 4% empleado, 8.5% empleador (12.5% total)
        totalEmpleado = salarioBase * 0.04
        totalEmpleador = salarioBase * 0.085
    } else if (tipoOperador === 'ARL') {
        // ARL: Variable según riesgo (promedio 0.5% empleador)
        totalEmpleado = 0
        totalEmpleador = salarioBase * 0.005
    } else if (tipoOperador === 'CAJA_COMPENSACION') {
        // Caja de Compensación: 4% empleador
        totalEmpleado = 0
        totalEmpleador = salarioBase * 0.04
    }
    
    // Ajustar por días trabajados (proporcional al mes)
    const diasMes = 30
    const factorProporcional = diasTrabajados / diasMes
    
    totalEmpleado *= factorProporcional
    totalEmpleador *= factorProporcional
    
    // Actualizar formulario
    form.dias_trabajados = diasTrabajados
    form.salario_base = salarioBase
    form.total_empleado = Math.round(totalEmpleado)
    form.total_empleador = Math.round(totalEmpleador)
    form.total_aportes = Math.round(totalEmpleado + totalEmpleador)
}

const getMinDate = () => {
    // Permitir fechas hasta 6 meses atrás
    const minDate = new Date()
    minDate.setMonth(minDate.getMonth() - 6)
    return minDate.toISOString().split('T')[0]
}

const getMaxDate = () => {
    // Permitir hasta el mes actual
    const maxDate = new Date()
    return maxDate.toISOString().split('T')[0]
}

// Computed
const isFormValid = computed(() => {
    return form.afiliacion_ss_id && form.fecha_inicio && form.fecha_fin && form.salario_base > 0
})

const selectedAfiliacion = computed(() => {
    return props.afiliacionesSS.find(a => a.id === parseInt(form.afiliacion_ss_id))
})

const getEmpleadoInfo = (afiliacion: any) => {
    return afiliacion ? `${afiliacion.contrato?.empleado?.primer_nombre || ''} ${afiliacion.contrato?.empleado?.primer_apellido || ''} (${afiliacion.contrato?.empleado?.num_doc || ''})` : ''
}

const getOperadorInfo = (afiliacion: any) => {
    return afiliacion ? `${afiliacion.operador_ss?.nombre || 'N/A'} (${afiliacion.operador_ss?.tipo || 'N/A'})` : ''
}

const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getTipoColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

const getDuracion = computed(() => {
    if (!form.fecha_inicio || !form.fecha_fin) return null
    
    const inicio = new Date(form.fecha_inicio)
    const fin = new Date(form.fecha_fin)
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24)) + 1
    
    if (dias < 30) return `${dias} días`
    if (dias < 365) return `${Math.floor(dias / 30)} meses`
    return `${Math.floor(dias / 365)} años`
})

const getPorcentajeEmpleado = computed(() => {
    if (!selectedAfiliacion.value) return 0
    
    const tipo = selectedAfiliacion.value.operador_ss?.tipo
    switch (tipo) {
        case 'PENSION': return 4
        case 'SALUD': return 4
        case 'ARL': return 0
        case 'CAJA_COMPENSACION': return 0
        default: return 0
    }
})

const getPorcentajeEmpleador = computed(() => {
    if (!selectedAfiliacion.value) return 0
    
    const tipo = selectedAfiliacion.value.operador_ss?.tipo
    switch (tipo) {
        case 'PENSION': return 12
        case 'SALUD': return 8.5
        case 'ARL': return 0.5
        case 'CAJA_COMPENSACION': return 4
        default: return 0
    }
})

const getPorcentajeTotal = computed(() => {
    return getPorcentajeEmpleado.value + getPorcentajeEmpleador.value
})

const getDescripcionTipo = (tipo: string) => {
    const descripciones: { [key: string]: string } = {
        'PENSION': 'Fondo de pensiones para jubilación y pensiones',
        'SALUD': 'Entidad de salud y medicina prepagada',
        'ARL': 'Administradora de riesgos laborales',
        'CAJA_COMPENSACION': 'Caja de compensación familiar',
    }
    return descripciones[tipo] || ''
}

const getEstadoLabel = (estado: string) => {
    const estados: { [key: string]: string } = {
        'CALCULADA': 'Calculada',
        'APROBADA': 'Aprobada',
        'PAGADA': 'Pagada',
    }
    return estados[estado] || estado
}

const getEstadoColor = (estado: string) => {
    const colores: { [key: string]: string } = {
        'CALCULADA': 'text-gray-600 bg-gray-50',
        'APROBADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

const estaCalculada = computed(() => {
    return props.liquidacion.estado === 'CALCULADA'
})

const estaAprobada = computed(() => {
    return props.liquidacion.estado === 'APROBADA'
})

const estaPagada = computed(() => {
    return props.liquidacion.estado === 'PAGADA'
})

const puedeEditar = computed(() => {
    return estaCalculada.value
})

const getPeriodoOriginal = computed(() => {
    const inicio = new Date(props.liquidacion.fecha_inicio).toLocaleDateString('es-CO')
    const fin = new Date(props.liquidacion.fecha_fin).toLocaleDateString('es-CO')
    return `${inicio} al ${fin}`
})

const getPeriodoNuevo = computed(() => {
    const inicio = form.fecha_inicio ? new Date(form.fecha_inicio).toLocaleDateString('es-CO') : 'No seleccionada'
    const fin = form.fecha_fin ? new Date(form.fecha_fin).toLocaleDateString('es-CO') : 'No seleccionada'
    return `${inicio} al ${fin}`
})

const getFechaCreacion = computed(() => {
    return new Date(props.liquidacion.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.liquidacion.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

// Watch para recalcular cuando cambian los datos
watch([() => form.afiliacion_ss_id, () => form.fecha_inicio, () => form.fecha_fin], () => {
    if (form.afiliacion_ss_id && form.fecha_inicio && form.fecha_fin) {
        calcularLiquidacion()
    }
}, { immediate: false })
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/liquidaciones-ss/${liquidacion.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Liquidación de Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información de la liquidación
                </p>
            </div>
        </div>

        <!-- Advertencia según estado -->
        <div v-if="!puedeEditar" class="mt-6 bg-red-50 border-l-4 border-red-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">🔒</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Liquidación No Editable
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Esta liquidación está en estado "{{ getEstadoLabel(liquidacion.estado) }}" y no puede ser modificada.
                            Solo las liquidaciones en estado "Calculada" pueden ser editadas.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Información de la Liquidación (Solo lectura) -->
                        <div class="mb-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información de la Liquidación
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>ID:</strong> #{{ liquidacion.id }}</li>
                                            <li><strong>Estado Actual:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(liquidacion.estado)}`">
                                                    {{ getEstadoLabel(liquidacion.estado) }}
                                                </span>
                                            </li>
                                            <li><strong>Fecha de Creación:</strong> {{ getFechaCreacion }}</li>
                                            <li><strong>Antigüedad:</strong> {{ getDiasDesdeCreacion }} días</li>
                                            <li><strong>Período Original:</strong> {{ getPeriodoOriginal }}</li>
                                            <li><strong>Total Original:</strong> ${{ liquidacion.total_aportes?.toLocaleString('es-CO') || '0' }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Afiliación -->
                        <div class="mb-6">
                            <label
                                for="afiliacion_ss_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Afiliación <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="afiliacion_ss_id"
                                    v-model="form.afiliacion_ss_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.afiliacion_ss_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    :disabled="!puedeEditar"
                                    required
                                >
                                    <option value="">Seleccione una afiliación</option>
                                    <option v-for="afiliacion in afiliacionesSS" :key="afiliacion.id" :value="afiliacion.id">
                                        {{ getEmpleadoInfo(afiliacion) }} - {{ getOperadorInfo(afiliacion) }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.afiliacion_ss_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.afiliacion_ss_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Información de la Afiliación Seleccionada -->
                        <div v-if="selectedAfiliacion" class="mb-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información de la Afiliación
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(selectedAfiliacion) }}</li>
                                            <li><strong>Operador:</strong> {{ getOperadorInfo(selectedAfiliacion) }}</li>
                                            <li><strong>Tipo:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(selectedAfiliacion.operador_ss?.tipo)}`">
                                                    {{ getTipoLabel(selectedAfiliacion.operador_ss?.tipo) }}
                                                </span>
                                            </li>
                                            <li><strong>Salario Base:</strong> ${{ selectedAfiliacion.contrato?.salario_base?.toLocaleString('es-CO') || 'N/A' }}</li>
                                            <li><strong>Empresa:</strong> {{ selectedAfiliacion.contrato?.empresa?.razon_social || 'N/A' }}</li>
                                            <li><strong>Descripción:</strong> {{ getDescripcionTipo(selectedAfiliacion.operador_ss?.tipo) }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Período de Liquidación -->
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Período de Liquidación</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Fecha de Inicio -->
                                <div>
                                    <label
                                        for="fecha_inicio"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Fecha de Inicio <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="fecha_inicio"
                                            v-model="form.fecha_inicio"
                                            type="date"
                                            :min="getMinDate()"
                                            :max="getMaxDate()"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.fecha_inicio ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            :disabled="!puedeEditar"
                                            required
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Fecha de inicio del período a liquidar
                                        </p>
                                        <p
                                            v-if="errors.fecha_inicio"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.fecha_inicio }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Fecha de Fin -->
                                <div>
                                    <label
                                        for="fecha_fin"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Fecha de Fin <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="fecha_fin"
                                            v-model="form.fecha_fin"
                                            type="date"
                                            :min="form.fecha_inicio || getMinDate()"
                                            :max="getMaxDate()"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.fecha_fin ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            :disabled="!puedeEditar"
                                            required
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Fecha de fin del período a liquidar
                                        </p>
                                        <p
                                            v-if="errors.fecha_fin"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.fecha_fin }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Duración -->
                            <div v-if="getDuracion" class="mt-4 p-3 bg-gray-50 rounded-md">
                                <div class="text-sm text-gray-700">
                                    <strong>Duración del período:</strong> {{ getDuracion }}
                                    <span v-if="form.dias_trabajados"> ({{ form.dias_trabajados }} días)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Cálculo de Aportes -->
                        <div v-if="selectedAfiliacion" class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Cálculo de Aportes</h3>
                            
                            <!-- Porcentajes según tipo -->
                            <div class="mb-6 p-4 bg-green-50 rounded-md">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <span class="text-green-400 text-xl">📊</span>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-green-800">
                                            Porcentajes de Aportes - {{ getTipoLabel(selectedAfiliacion.operador_ss?.tipo) }}
                                        </h3>
                                        <div class="mt-2 text-sm text-green-700">
                                            <ul class="list-disc list-inside space-y-1">
                                                <li><strong>Empleado:</strong> {{ getPorcentajeEmpleado }}%</li>
                                                <li><strong>Empleador:</strong> {{ getPorcentajeEmpleador }}%</li>
                                                <li><strong>Total:</strong> {{ getPorcentajeTotal }}%</li>
                                                <li><strong>Base:</strong> ${{ form.salario_base.toLocaleString('es-CO') }}</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Resultados del cálculo -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Total Empleado
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            v-model="form.total_empleado"
                                            type="number"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_empleado ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            :disabled="!puedeEditar"
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Calculado automáticamente
                                        </p>
                                        <p
                                            v-if="errors.total_empleado"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_empleado }}
                                        </p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Total Empleador
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            v-model="form.total_empleador"
                                            type="number"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_empleador ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            :disabled="!puedeEditar"
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Calculado automáticamente
                                        </p>
                                        <p
                                            v-if="errors.total_empleador"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_empleador }}
                                        </p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        Total Aportes
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            v-model="form.total_aportes"
                                            type="number"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_aportes ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            :disabled="!puedeEditar"
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Suma de aportes
                                        </p>
                                        <p
                                            v-if="errors.total_aportes"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_aportes }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Comparación de Cambios -->
                        <div class="mt-6 p-4 bg-yellow-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-yellow-400 text-xl">⚠</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">
                                        Cambios Propuestos
                                    </h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> 
                                                {{ getEmpleadoInfo(selectedAfiliacion) }} (si cambia)</li>
                                            <li><strong>Operador:</strong> 
                                                {{ getOperadorInfo(selectedAfiliacion) }} (si cambia)</li>
                                            <li><strong>Período:</strong> 
                                                {{ getPeriodoOriginal }} → {{ getPeriodoNuevo }}</li>
                                            <li><strong>Duración:</strong> 
                                                {{ getDuracion || 'N/A' }}</li>
                                            <li><strong>Salario Base:</strong> 
                                                ${{ liquidacion.salario_base?.toLocaleString('es-CO') || '0' }} → ${{ form.salario_base.toLocaleString('es-CO') }}</li>
                                            <li><strong>Total Empleado:</strong> 
                                                ${{ liquidacion.total_empleado?.toLocaleString('es-CO') || '0' }} → ${{ form.total_empleado.toLocaleString('es-CO') }}</li>
                                            <li><strong>Total Empleador:</strong> 
                                                ${{ liquidacion.total_empleador?.toLocaleString('es-CO') || '0' }} → ${{ form.total_empleador.toLocaleString('es-CO') }}</li>
                                            <li><strong>Total Aportes:</strong> 
                                                ${{ liquidacion.total_aportes?.toLocaleString('es-CO') || '0' }} → ${{ form.total_aportes.toLocaleString('es-CO') }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Consideraciones -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Consideraciones al Modificar
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Estado:</strong> Solo las liquidaciones calculadas pueden ser modificadas</li>
                                            <li><strong>Afiliación:</strong> Cambiar la afiliación afecta el tipo de operador y porcentajes</li>
                                            <li><strong>Período:</strong> Modificar las fechas cambia el cálculo proporcional</li>
                                            <li><strong>Cálculo:</strong> Los aportes se recalculan automáticamente</li>
                                            <li><strong>Consistencia:</strong> Mantenga la consistencia con períodos de pago</li>
                                            <li><strong>Aprobación:</strong> Después de modificar, la liquidación debe ser aprobada nuevamente</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones -->
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="cancel">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton
                        type="submit"
                        :disabled="!isFormValid || form.processing || !puedeEditar"
                        :class="{ 'opacity-50 cursor-not-allowed': !isFormValid || form.processing || !puedeEditar }"
                    >
                        <span v-if="form.processing">Actualizando...</span>
                        <span v-else>Actualizar Liquidación</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
