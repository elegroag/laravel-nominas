<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    tiposDeduccion: any
    contratos: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    contrato_id: '',
    tipo_deduccion_id: '',
    valor_cuota: '',
    num_cuotas: null,
    cuotas_pagadas: 0,
    fecha_inicio: '',
    fecha_fin: '',
    activa: true,
    descripcion: '',
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.post('/deducciones-empleado', {
        onSuccess: () => {
            router.visit('/deducciones-empleado')
        }
    })
}

const cancel = () => {
    router.visit('/deducciones-empleado')
}

const getEmpleadoInfo = (contrato: any) => {
    return `${contrato.empleado?.primer_nombre || ''} ${contrato.empleado?.primer_apellido || ''} (${contrato.empleado?.num_doc || ''})`
}

const getTipoInfo = (tipo: any) => {
    return `${tipo.nombre} (${tipo.codigo})`
}

// Computed
const isFormValid = computed(() => {
    return form.contrato_id && form.tipo_deduccion_id && form.valor_cuota && form.fecha_inicio
})

const tieneCuotasFijas = computed(() => {
    return form.num_cuotas && form.num_cuotas > 0
})

const selectedContrato = computed(() => {
    return props.contratos.find(c => c.id === form.contrato_id)
})

const selectedTipo = computed(() => {
    return props.tiposDeduccion.find(t => t.id === form.tipo_deduccion_id)
})

const maxCuotasPagadas = computed(() => {
    return tieneCuotasFijas.value ? form.num_cuotas : null
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/deducciones-empleado"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Deducciones de Empleado
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Nueva Deducción de Empleado
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Crea una nueva deducción para un empleado específico
                </p>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Contrato -->
                        <div class="mb-6">
                            <label
                                for="contrato_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Contrato <span class="text-red-500">*</span>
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
                                >
                                    <option value="">Seleccione un contrato</option>
                                    <option v-for="contrato in contratos" :key="contrato.id" :value="contrato.id">
                                        {{ getEmpleadoInfo(contrato) }}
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

                        <!-- Tipo de Deducción -->
                        <div class="mb-6">
                            <label
                                for="tipo_deduccion_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Tipo de Deducción <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="tipo_deduccion_id"
                                    v-model="form.tipo_deduccion_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.tipo_deduccion_id ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    required
                                >
                                    <option value="">Seleccione un tipo de deducción</option>
                                    <option v-for="tipo in tiposDeduccion" :key="tipo.id" :value="tipo.id">
                                        {{ getTipoInfo(tipo) }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.tipo_deduccion_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.tipo_deduccion_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Valor Cuota -->
                        <div class="mb-6">
                            <label
                                for="valor_cuota"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Valor de Cuota <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="valor_cuota"
                                    v-model.number="form.valor_cuota"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.valor_cuota ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: 150000"
                                    required
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Valor mensual de la deducción
                                </p>
                                <p
                                    v-if="errors.valor_cuota"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.valor_cuota }}
                                </p>
                            </div>
                        </div>

                        <!-- Número de Cuotas -->
                        <div class="mb-6">
                            <label
                                for="num_cuotas"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Número de Cuotas
                            </label>
                            <div class="mt-1">
                                <input
                                    id="num_cuotas"
                                    v-model.number="form.num_cuotas"
                                    type="number"
                                    min="1"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.num_cuotas ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: 12"
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Deje en blanco para deducciones indefinidas (ej: libranzas permanentes)
                                </p>
                                <p
                                    v-if="errors.num_cuotas"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.num_cuotas }}
                                </p>
                            </div>
                        </div>

                        <!-- Cuotas Pagadas -->
                        <div class="mb-6">
                            <label
                                for="cuotas_pagadas"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Cuotas Pagadas
                            </label>
                            <div class="mt-1">
                                <input
                                    id="cuotas_pagadas"
                                    v-model.number="form.cuotas_pagadas"
                                    type="number"
                                    min="0"
                                    :max="maxCuotasPagadas"
                                    :disabled="!tieneCuotasFijas"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.cuotas_pagadas ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        !tieneCuotasFijas ? 'bg-gray-100 cursor-not-allowed' : '',
                                    ]"
                                    placeholder="Ej: 0"
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Número de cuotas que ya han sido pagadas
                                </p>
                                <p
                                    v-if="errors.cuotas_pagadas"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.cuotas_pagadas }}
                                </p>
                            </div>
                        </div>

                        <!-- Fechas -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                            <!-- Fecha Inicio -->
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
                                        :class="[
                                            'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                            errors.fecha_inicio ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        ]"
                                        required
                                    />
                                    <p
                                        v-if="errors.fecha_inicio"
                                        class="mt-2 text-sm text-red-600"
                                    >
                                        {{ errors.fecha_inicio }}
                                    </p>
                                </div>
                            </div>

                            <!-- Fecha Fin -->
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
                                        :class="[
                                            'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                            errors.fecha_fin ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                        ]"
                                    />
                                    <p class="mt-2 text-sm text-gray-500">
                                        Opcional. Deje en blanco para deducciones indefinidas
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

                        <!-- Estado -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Estado
                            </label>
                            <div class="flex items-center">
                                <input
                                    id="activa"
                                    v-model="form.activa"
                                    type="checkbox"
                                    class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <label
                                    for="activa"
                                    class="ml-3 block text-sm font-medium text-gray-700"
                                >
                                    Deducción activa
                                </label>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                Las deducciones activas se aplican automáticamente en las liquidaciones
                            </p>
                        </div>

                        <!-- Descripción -->
                        <div class="mb-6">
                            <label
                                for="descripcion"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Descripción
                            </label>
                            <div class="mt-1">
                                <textarea
                                    id="descripcion"
                                    v-model="form.descripcion"
                                    rows="3"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.descripcion ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Descripción opcional de la deducción..."
                                ></textarea>
                                <p
                                    v-if="errors.descripcion"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.descripcion }}
                                </p>
                            </div>
                        </div>

                        <!-- Resumen -->
                        <div v-if="selectedContrato && selectedTipo" class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Resumen de la Deducción
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Empleado:</strong> {{ getEmpleadoInfo(selectedContrato) }}</li>
                                            <li><strong>Tipo:</strong> {{ getTipoInfo(selectedTipo) }}</li>
                                            <li><strong>Valor mensual:</strong> ${{ Number(form.valor_cuota || 0).toLocaleString('es-CO') }}</li>
                                            <li><strong>Cuotas:</strong> {{ form.num_cuotas ? `${form.cuotas_pagadas}/${form.num_cuotas}` : 'Indefinidas' }}</li>
                                            <li><strong>Período:</strong> {{ new Date(form.fecha_inicio).toLocaleDateString('es-CO') }} 
                                                {{ form.fecha_fin ? ` al ${new Date(form.fecha_fin).toLocaleDateString('es-CO')}` : 'indefinido' }}</li>
                                            <li><strong>Estado:</strong> {{ form.activa ? 'Activa' : 'Inactiva' }}</li>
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
                        <span v-if="form.processing">Creando...</span>
                        <span v-else>Crear Deducción</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
