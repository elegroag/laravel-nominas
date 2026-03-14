<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    afiliacion: any
    operadoresSS: any
    contratos: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    contrato_id: props.afiliacion.contrato_id,
    operador_ss_id: props.afiliacion.operador_ss_id,
    fecha_inicio: props.afiliacion.fecha_inicio,
    fecha_fin: props.afiliacion.fecha_fin || '',
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.put(`/afiliaciones-ss/${props.afiliacion.id}`, {
        onSuccess: () => {
            router.visit(`/afiliaciones-ss/${props.afiliacion.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/afiliaciones-ss/${props.afiliacion.id}`)
}

const getMinDate = () => {
    const today = new Date()
    return today.toISOString().split('T')[0]
}

const getMaxDate = () => {
    // Permitir hasta 1 año en el futuro
    const maxDate = new Date()
    maxDate.setFullYear(maxDate.getFullYear() + 1)
    return maxDate.toISOString().split('T')[0]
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

// Computed
const isFormValid = computed(() => {
    return form.contrato_id && form.operador_ss_id && form.fecha_inicio
})

const selectedContrato = computed(() => {
    return props.contratos.find(c => c.id === parseInt(form.contrato_id))
})

const selectedOperador = computed(() => {
    return props.operadoresSS.find(o => o.id === parseInt(form.operador_ss_id))
})

const getEmpleadoInfo = (contrato: any) => {
    return contrato ? `${contrato.empleado?.primer_nombre || ''} ${contrato.empleado?.primer_apellido || ''} (${contrato.empleado?.num_doc || ''})` : ''
}

const getContratoInfo = (contrato: any) => {
    return contrato ? `#${contrato.id} - ${contrato.cargo?.nombre || 'No asignado'}` : ''
}

const getOperadorInfo = (operador: any) => {
    return operador ? `${operador.nombre} (${getTipoLabel(operador.tipo)})` : ''
}

const filteredOperadores = computed(() => {
    if (!selectedContrato.value) return props.operadoresSS
    
    // Filtrar operadores que sean compatibles con el contrato
    return props.operadoresSS.filter(operador => {
        // Aquí podrías agregar lógica para filtrar por tipo de operador según el contrato
        // Por ahora, mostramos todos los operadores activos
        return operador.activo
    })
})

const getDuracion = computed(() => {
    if (!form.fecha_inicio) return null
    
    const inicio = new Date(form.fecha_inicio)
    const fin = form.fecha_fin ? new Date(form.fecha_fin) : new Date()
    
    const dias = Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
    
    if (dias < 30) return `${dias} días`
    if (dias < 365) return `${Math.floor(dias / 30)} meses`
    return `${Math.floor(dias / 365)} años`
})

const getEstadoLabel = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'Inactiva' : 'Activa'
}

const getEstadoColor = (afiliacion: any) => {
    return afiliacion.fecha_fin ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'
}

const estaActiva = computed(() => {
    return !props.afiliacion.fecha_fin
})

const getLiquidacionesCount = computed(() => {
    return props.afiliacion.liquidaciones_ss_count || 0
})

const getFechaCreacion = computed(() => {
    return new Date(props.afiliacion.created_at).toLocaleString('es-CO')
})

const getDiasDesdeCreacion = computed(() => {
    const creacion = new Date(props.afiliacion.created_at)
    const hoy = new Date()
    return Math.floor((hoy.getTime() - creacion.getTime()) / (1000 * 60 * 60 * 24))
})

const getPeriodoOriginal = computed(() => {
    const inicio = new Date(props.afiliacion.fecha_inicio).toLocaleDateString('es-CO')
    const fin = props.afiliacion.fecha_fin ? new Date(props.afiliacion.fecha_fin).toLocaleDateString('es-CO') : 'Indefinida'
    return `${inicio} al ${fin}`
})

const getPeriodoNuevo = computed(() => {
    const inicio = form.fecha_inicio ? new Date(form.fecha_inicio).toLocaleDateString('es-CO') : 'No seleccionada'
    const fin = form.fecha_fin ? new Date(form.fecha_fin).toLocaleDateString('es-CO') : 'Indefinida'
    return `${inicio} al ${fin}`
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/afiliaciones-ss/${afiliacion.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Afiliación a Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información de la afiliación
                </p>
            </div>
        </div>

        <!-- Advertencia si tiene liquidaciones -->
        <div v-if="getLiquidacionesCount > 0" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-yellow-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">
                        Advertencia
                    </h3>
                    <div class="mt-2 text-sm text-yellow-700">
                        <p>
                            Esta afiliación tiene {{ getLiquidacionesCount }} liquidaciones registradas. 
                            Algunos cambios pueden afectar las liquidaciones existentes.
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
                        <!-- Información de la Afiliación (Solo lectura) -->
                        <div class="mb-6 p-4 bg-blue-50 rounded-md">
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
                                            <li><strong>ID:</strong> #{{ afiliacion.id }}</li>
                                            <li><strong>Estado Actual:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(afiliacion)}`">
                                                    {{ getEstadoLabel(afiliacion) }}
                                                </span>
                                            </li>
                                            <li><strong>Liquidaciones:</strong> {{ getLiquidacionesCount }}</li>
                                            <li><strong>Fecha de Creación:</strong> {{ getFechaCreacion }}</li>
                                            <li><strong>Antigüedad:</strong> {{ getDiasDesdeCreacion }} días</li>
                                            <li><strong>Período Original:</strong> {{ getPeriodoOriginal }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Contrato del Empleado -->
                        <div class="mb-6">
                            <label
                                for="contrato_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Contrato del Empleado <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="contrato_id"
                                    v-model="form.contrato_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.contrato_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                    @change="form.operador_ss_id = ''"
                                >
                                    <option value="">Seleccione un contrato</option>
                                    <option v-for="contrato in contratos" :key="contrato.id" :value="contrato.id">
                                        {{ getEmpleadoInfo(contrato) }} - {{ getContratoInfo(contrato) }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.contrato_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.contrato_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Información del Contrato Seleccionado -->
                        <div v-if="selectedContrato" class="mb-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información del Contrato
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(selectedContrato) }}</li>
                                            <li><strong>Contrato:</strong> {{ getContratoInfo(selectedContrato) }}</li>
                                            <li><strong>Salario Base:</strong> ${{ selectedContrato.salario_base?.toLocaleString('es-CO') || 'N/A' }}</li>
                                            <li><strong>Fecha Ingreso:</strong> {{ selectedContrato.fecha_ingreso ? new Date(selectedContrato.fecha_ingreso).toLocaleDateString('es-CO') : 'N/A' }}</li>
                                            <li><strong>Estado:</strong> {{ selectedContrato.estado }}</li>
                                            <li><strong>Empresa:</strong> {{ selectedContrato.empresa?.razon_social || 'N/A' }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Operador de Seguridad Social -->
                        <div class="mb-6">
                            <label
                                for="operador_ss_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Operador de Seguridad Social <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="operador_ss_id"
                                    v-model="form.operador_ss_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.operador_ss_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                    :disabled="!form.contrato_id"
                                >
                                    <option value="">Seleccione un operador</option>
                                    <option v-for="operador in filteredOperadores" :key="operador.id" :value="operador.id">
                                        {{ getOperadorInfo(operador) }}
                                    </option>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">
                                    Seleccione el operador al que está afiliado el empleado
                                </p>
                                <p
                                    v-if="errors.operador_ss_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.operador_ss_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Información del Operador Seleccionado -->
                        <div v-if="selectedOperador" class="mb-6 p-4 bg-green-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-green-400 text-xl">🏢</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-green-800">
                                        Información del Operador
                                    </h3>
                                    <div class="mt-2 text-sm text-green-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Nombre:</strong> {{ selectedOperador.nombre }}</li>
                                            <li><strong>NIT:</strong> {{ selectedOperador.nit }}</li>
                                            <li><strong>Código:</strong> {{ selectedOperador.codigo }}</li>
                                            <li><strong>Tipo:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(selectedOperador.tipo)}`">
                                                    {{ getTipoLabel(selectedOperador.tipo) }}
                                                </span>
                                            </li>
                                            <li><strong>Contacto:</strong> {{ selectedOperador.telefono || 'No especificado' }} / {{ selectedOperador.email || 'No especificado' }}</li>
                                            <li><strong>Estado:</strong> {{ selectedOperador.activo ? 'Activo' : 'Inactivo' }}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Fechas de la Afiliación -->
                        <div class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Período de la Afiliación</h3>
                            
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
                                            required
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Fecha en que inicia la afiliación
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
                                        Fecha de Fin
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
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Opcional. Deje en blanco para afiliación indefinida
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
                                                {{ getEmpleadoInfo(selectedContrato) }} (si cambia)</li>
                                            <li><strong>Operador:</strong> 
                                                {{ getOperadorInfo(selectedOperador) }} (si cambia)</li>
                                            <li><strong>Período:</strong> 
                                                {{ getPeriodoOriginal }} → {{ getPeriodoNuevo }}</li>
                                            <li><strong>Duración:</strong> 
                                                {{ getDuracion || 'N/A' }}</li>
                                            <li><strong>Estado:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(afiliacion)}`">
                                                    {{ getEstadoLabel(afiliacion) }}
                                                </span>
                                                → 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                                    form.fecha_fin ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'
                                                }`">
                                                    {{ form.fecha_fin ? 'Inactiva' : 'Activa' }}
                                                </span>
                                            </li>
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
                                            <li><strong>Contrato:</strong> Cambiar el contrato afecta la relación con el empleado</li>
                                            <li><strong>Operador:</strong> Cambiar el operador puede afectar las liquidaciones existentes</li>
                                            <li><strong>Fechas:</strong> Modificar las fechas puede afectar cálculos de aportes</li>
                                            <li><strong>Estado:</strong> Agregar fecha fin inactiva la afiliación</li>
                                            <li><strong>Liquidaciones:</strong> Los cambios pueden afectar {{ getLiquidacionesCount }} liquidaciones existentes</li>
                                            <li><strong>Consistencia:</strong> Mantenga la consistencia con los períodos de liquidación</li>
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
                        :disabled="!isFormValid || form.processing"
                        :class="{ 'opacity-50 cursor-not-allowed': !isFormValid || form.processing }"
                    >
                        <span v-if="form.processing">Actualizando...</span>
                        <span v-else>Actualizar Afiliación</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
