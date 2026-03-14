<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    liquidacion: any
}

const props = defineProps<Props>()

// Estado
const showCalculoModal = ref(false)
const resultadoCalculo = ref<any>(null)

// Formulario
const form = useForm({
    causa_retiro: props.liquidacion.causa_retiro,
    fecha_retiro: props.liquidacion.fecha_retiro,
    total_cesantias: props.liquidacion.total_cesantias,
    total_intereses: props.liquidacion.total_intereses,
    total_prima: props.liquidacion.total_prima,
    total_vacaciones: props.liquidacion.total_vacaciones,
    total_indemnizacion: props.liquidacion.total_indemnizacion,
    estado: props.liquidacion.estado,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const calcularLiquidacion = () => {
    if (!form.fecha_retiro || !form.causa_retiro) {
        alert('Por favor complete la causa de retiro y fecha antes de calcular')
        return
    }

    router.post('/liquidaciones-definitivas/api/calcular', {
        contrato_id: props.liquidacion.contrato_id,
        fecha_retiro: form.fecha_retiro,
        causa_retiro: form.causa_retiro,
    }, {
        onSuccess: (response: any) => {
            resultadoCalculo.value = response.props.data
            // Actualizar formulario con los resultados
            form.total_cesantias = resultadoCalculo.value.total_cesantias
            form.total_intereses = resultadoCalculo.value.total_intereses
            form.total_prima = resultadoCalculo.value.total_prima
            form.total_vacaciones = resultadoCalculo.value.total_vacaciones
            form.total_indemnizacion = resultadoCalculo.value.total_indemnizacion
            showCalculoModal.value = true
        },
        onError: () => {
            alert('Error al calcular la liquidación')
        }
    })
}

const submit = () => {
    form.put(`/liquidaciones-definitivas/${props.liquidacion.id}`, {
        onSuccess: () => {
            router.visit(`/liquidaciones-definitivas/${props.liquidacion.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/liquidaciones-definitivas/${props.liquidacion.id}`)
}

const getCausaRetiroLabel = (causa: string) => {
    const causas: { [key: string]: string } = {
        'VOLUNTARIO': 'Voluntario',
        'DESPIDO_SIN_JUSTA_CAUSA': 'Despido sin justa causa',
        'DESPIDO_CON_JUSTA_CAUSA': 'Despido con justa causa',
        'TERMINACION_UNILATERAL': 'Terminación unilateral',
        'TERMINACION_MUTUO_ACUERDO': 'Terminación mutuo acuerdo',
        'JUBILACION': 'Jubilación',
        'MUERTE': 'Muerte',
        'INCAPACIDAD_PERMANENTE': 'Incapacidad permanente',
    }
    return causas[causa] || causa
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
        'CALCULADA': 'text-blue-600 bg-blue-50',
        'APROBADA': 'text-yellow-600 bg-yellow-50',
        'PAGADA': 'text-green-600 bg-green-50',
    }
    return colores[estado] || 'text-gray-600 bg-gray-50'
}

// Computed
const isFormValid = computed(() => {
    return form.causa_retiro && form.fecha_retiro
})

const totalNeto = computed(() => {
    return form.total_cesantias + 
           form.total_intereses + 
           form.total_prima + 
           form.total_vacaciones + 
           (form.total_indemnizacion || 0)
})

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}

const getEmpleadoInfo = (liquidacion: any) => {
    return `${liquidacion.contrato?.empleado?.primer_nombre || ''} ${liquidacion.contrato?.empleado?.primer_apellido || ''} (${liquidacion.contrato?.empleado?.num_doc || ''})`
}

const getEmpresaInfo = (liquidacion: any) => {
    return liquidacion.contrato?.empresa?.razon_social || 'N/A'
}

const estaPaga = computed(() => {
    return props.liquidacion.estado === 'PAGADA'
})

const puedeEditarValores = computed(() => {
    return props.liquidacion.estado !== 'PAGADA'
})

const diasTrabajados = computed(() => {
    if (!props.liquidacion.contrato?.fecha_ingreso || !form.fecha_retiro) {
        return 0
    }
    const inicio = new Date(props.liquidacion.contrato.fecha_ingreso)
    const fin = new Date(form.fecha_retiro)
    return Math.floor((fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24))
})

const aniosTrabajados = computed(() => {
    return Math.floor(diasTrabajados.value / 365.25)
})

const porcentajesConceptos = computed(() => {
    const total = totalNeto.value
    if (total === 0) return {}
    
    return {
        cesantias: Math.round((form.total_cesantias / total) * 100),
        intereses: Math.round((form.total_intereses / total) * 100),
        prima: Math.round((form.total_prima / total) * 100),
        vacaciones: Math.round((form.total_vacaciones / total) * 100),
        indemnizacion: Math.round(((form.total_indemnizacion || 0) / total) * 100),
    }
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/liquidaciones-definitivas/${liquidacion.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Liquidación Definitiva
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información de la liquidación
                </p>
            </div>
        </div>

        <!-- Advertencia si está pagada -->
        <div v-if="estaPaga" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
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
                            Esta liquidación está marcada como pagada. Algunos cambios pueden no tener efecto práctico.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información del Contrato (Solo lectura) -->
        <div class="mt-6 p-4 bg-blue-50 rounded-md">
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
                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(liquidacion) }}</li>
                            <li><strong>Empresa:</strong> {{ getEmpresaInfo(liquidacion) }}</li>
                            <li><strong>Contrato:</strong> #{{ liquidacion.contrato_id }}</li>
                            <li><strong>Cargo:</strong> {{ liquidacion.contrato?.cargo?.nombre || 'No asignado' }}</li>
                            <li><strong>Salario Base:</strong> {{ formatCurrency(liquidacion.contrato?.salario_base || 0) }}</li>
                            <li><strong>Fecha Ingreso:</strong> {{ liquidacion.contrato?.fecha_ingreso ? new Date(liquidacion.contrato.fecha_ingreso).toLocaleDateString('es-CO') : 'N/A' }}</li>
                            <li><strong>Tiempo trabajado:</strong> {{ aniosTrabajados }} años ({{ diasTrabajados }} días)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Causa de Retiro -->
                        <div class="mb-6">
                            <label
                                for="causa_retiro"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Causa de Retiro <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="causa_retiro"
                                    v-model="form.causa_retiro"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.causa_retiro ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                >
                                    <option value="">Seleccione una causa</option>
                                    <option value="VOLUNTARIO">Voluntario</option>
                                    <option value="DESPIDO_SIN_JUSTA_CAUSA">Despido sin justa causa</option>
                                    <option value="DESPIDO_CON_JUSTA_CAUSA">Despido con justa causa</option>
                                    <option value="TERMINACION_UNILATERAL">Terminación unilateral</option>
                                    <option value="TERMINACION_MUTUO_ACUERDO">Terminación mutuo acuerdo</option>
                                    <option value="JUBILACION">Jubilación</option>
                                    <option value="MUERTE">Muerte</option>
                                    <option value="INCAPACIDAD_PERMANENTE">Incapacidad permanente</option>
                                </select>
                                <p
                                    v-if="errors.causa_retiro"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.causa_retiro }}
                                </p>
                            </div>
                        </div>

                        <!-- Fecha de Retiro -->
                        <div class="mb-6">
                            <label
                                for="fecha_retiro"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Fecha de Retiro <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="fecha_retiro"
                                    v-model="form.fecha_retiro"
                                    type="date"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.fecha_retiro ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                />
                                <p
                                    v-if="errors.fecha_retiro"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.fecha_retiro }}
                                </p>
                            </div>
                        </div>

                        <!-- Estado -->
                        <div class="mb-6">
                            <label
                                for="estado"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Estado <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="estado"
                                    v-model="form.estado"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.estado ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                >
                                    <option value="CALCULADA">Calculada</option>
                                    <option value="APROBADA">Aprobada</option>
                                    <option value="PAGADA">Pagada</option>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">
                                    Solo cambie el estado si está seguro de la acción
                                </p>
                                <p
                                    v-if="errors.estado"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.estado }}
                                </p>
                            </div>
                        </div>

                        <!-- Botón de Cálculo -->
                        <div class="mb-6">
                            <PrimaryButton
                                type="button"
                                @click="calcularLiquidacion"
                                :disabled="!isFormValid"
                                :class="{ 'opacity-50 cursor-not-allowed': !isFormValid }"
                            >
                                🧮 Recalcular Prestaciones
                            </PrimaryButton>
                            <p class="mt-2 text-sm text-gray-500">
                                Recalcule automáticamente las prestaciones con los nuevos datos
                            </p>
                        </div>

                        <!-- Valores Calculados -->
                        <div class="space-y-4">
                            <h3 class="text-lg font-medium text-gray-900">Detalles de la Liquidación</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Cesantías -->
                                <div>
                                    <label
                                        for="total_cesantias"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Cesantías
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="total_cesantias"
                                            v-model.number="form.total_cesantias"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="!puedeEditarValores"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_cesantias ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                                !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                            ]"
                                        />
                                        <p v-if="!puedeEditarValores" class="mt-1 text-xs text-gray-500">
                                            No se puede editar en estado PAGADA
                                        </p>
                                        <p
                                            v-if="errors.total_cesantias"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_cesantias }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Intereses de Cesantías -->
                                <div>
                                    <label
                                        for="total_intereses"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Intereses de Cesantías
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="total_intereses"
                                            v-model.number="form.total_intereses"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="!puedeEditarValores"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_intereses ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                                !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                            ]"
                                        />
                                        <p
                                            v-if="errors.total_intereses"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_intereses }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Prima de Servicios -->
                                <div>
                                    <label
                                        for="total_prima"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Prima de Servicios
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="total_prima"
                                            v-model.number="form.total_prima"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="!puedeEditarValores"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_prima ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                                !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                            ]"
                                        />
                                        <p
                                            v-if="errors.total_prima"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_prima }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Vacaciones -->
                                <div>
                                    <label
                                        for="total_vacaciones"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Vacaciones
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="total_vacaciones"
                                            v-model.number="form.total_vacaciones"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="!puedeEditarValores"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_vacaciones ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                                !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                            ]"
                                        />
                                        <p
                                            v-if="errors.total_vacaciones"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_vacaciones }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Indemnización -->
                                <div>
                                    <label
                                        for="total_indemnizacion"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Indemnización
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="total_indemnizacion"
                                            v-model.number="form.total_indemnizacion"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            :disabled="!puedeEditarValores"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.total_indemnizacion ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                                !puedeEditarValores ? 'bg-gray-100 cursor-not-allowed' : '',
                                            ]"
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Aplica según causa de retiro (opcional)
                                        </p>
                                        <p
                                            v-if="errors.total_indemnizacion"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.total_indemnizacion }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Total Neto -->
                            <div class="mt-6 p-4 bg-gray-50 rounded-md">
                                <div class="flex justify-between items-center">
                                    <span class="text-lg font-medium text-gray-900">Total Neto a Pagar:</span>
                                    <span class="text-2xl font-bold text-green-600">
                                        {{ formatCurrency(totalNeto) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Comparación con valores originales -->
                        <div class="mt-6 p-4 bg-yellow-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-yellow-400 text-xl">⚠</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">
                                        Comparación con Valores Originales
                                    </h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Cesantías:</strong> {{ formatCurrency(liquidacion.total_cesantias) }} → {{ formatCurrency(form.total_cesantias) }}</li>
                                            <li><strong>Intereses:</strong> {{ formatCurrency(liquidacion.total_intereses) }} → {{ formatCurrency(form.total_intereses) }}</li>
                                            <li><strong>Prima:</strong> {{ formatCurrency(liquidacion.total_prima) }} → {{ formatCurrency(form.total_prima) }}</li>
                                            <li><strong>Vacaciones:</strong> {{ formatCurrency(liquidacion.total_vacaciones) }} → {{ formatCurrency(form.total_vacaciones) }}</li>
                                            <li><strong>Indemnización:</strong> {{ formatCurrency(liquidacion.total_indemnizacion || 0) }} → {{ formatCurrency(form.total_indemnizacion || 0) }}</li>
                                            <li><strong>Total Neto:</strong> {{ formatCurrency(liquidacion.total_neto) }} → {{ formatCurrency(totalNeto) }}</li>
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
                        <span v-else>Actualizar Liquidación</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>

        <!-- Modal de Resultados del Cálculo -->
        <div v-if="showCalculoModal && resultadoCalculo" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
            <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                <div class="mt-3">
                    <h3 class="text-lg font-medium text-gray-900">Resultado del Recálculo</h3>
                    <div class="mt-4 space-y-3">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Días trabajados:</span>
                            <span class="text-sm font-medium">{{ resultadoCalculo.dias_trabajados }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Cesantías:</span>
                            <span class="text-sm font-medium">{{ formatCurrency(resultadoCalculo.total_cesantias) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Intereses:</span>
                            <span class="text-sm font-medium">{{ formatCurrency(resultadoCalculo.total_intereses) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Prima:</span>
                            <span class="text-sm font-medium">{{ formatCurrency(resultadoCalculo.total_prima) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Vacaciones:</span>
                            <span class="text-sm font-medium">{{ formatCurrency(resultadoCalculo.total_vacaciones) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-600">Indemnización:</span>
                            <span class="text-sm font-medium">{{ formatCurrency(resultadoCalculo.total_indemnizacion) }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t">
                            <span class="text-sm font-medium text-gray-900">Total Neto:</span>
                            <span class="text-sm font-bold text-green-600">{{ formatCurrency(resultadoCalculo.total_neto) }}</span>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end">
                        <PrimaryButton @click="showCalculoModal = false">
                            Aceptar
                        </PrimaryButton>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
