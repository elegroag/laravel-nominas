<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    tipoDeduccion: any
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    codigo: props.tipoDeduccion.codigo,
    nombre: props.tipoDeduccion.nombre,
    es_ley: props.tipoDeduccion.es_ley,
    tope_pct: props.tipoDeduccion.tope_pct,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.put(`/tipos-deduccion/${props.tipoDeduccion.id}`, {
        onSuccess: () => {
            router.visit(`/tipos-deduccion/${props.tipoDeduccion.id}`)
        }
    })
}

const cancel = () => {
    router.visit(`/tipos-deduccion/${props.tipoDeduccion.id}`)
}

// Computed
const isFormValid = computed(() => {
    return form.codigo && form.nombre
})

const getEstadoLabel = (esLey: boolean) => {
    return esLey ? 'Ley' : 'Voluntaria'
}

const getEstadoColor = (esLey: boolean) => {
    return esLey ? 'text-green-600 bg-green-50' : 'text-blue-600 bg-blue-50'
}

const hasDeduccionesActivas = computed(() => {
    return props.tipoDeduccion.deducciones_empleado?.some(d => d.activa) || false
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/tipos-deduccion/${tipoDeduccion.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Tipo de Deducción
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información del tipo de deducción
                </p>
            </div>
        </div>

        <!-- Advertencia si tiene deducciones activas -->
        <div v-if="hasDeduccionesActivas" class="mt-6 bg-yellow-50 border-l-4 border-yellow-400 p-4">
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
                            Este tipo de deducción tiene {{ tipoDeduccion.deducciones_empleado?.filter(d => d.activa).length }} deducciones activas asociadas. 
                            Algunos cambios pueden afectar las deducciones existentes.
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
                        <!-- Código -->
                        <div class="mb-6">
                            <label
                                for="codigo"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Código <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="codigo"
                                    v-model="form.codigo"
                                    type="text"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.codigo ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: PRESTAMO"
                                    required
                                />
                                <p
                                    v-if="errors.codigo"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.codigo }}
                                </p>
                            </div>
                        </div>

                        <!-- Nombre -->
                        <div class="mb-6">
                            <label
                                for="nombre"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Nombre <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <input
                                    id="nombre"
                                    v-model="form.nombre"
                                    type="text"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.nombre ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: Préstamo de nómina"
                                    required
                                />
                                <p
                                    v-if="errors.nombre"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.nombre }}
                                </p>
                            </div>
                        </div>

                        <!-- Tipo -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Tipo <span class="text-red-500">*</span>
                            </label>
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <input
                                        id="es_ley_true"
                                        v-model="form.es_ley"
                                        :value="true"
                                        type="radio"
                                        class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600"
                                    />
                                    <label
                                        for="es_ley_true"
                                        class="ml-3 block text-sm font-medium text-gray-700"
                                    >
                                        Ley (Obligatorio por normativa)
                                    </label>
                                </div>
                                <div class="flex items-center">
                                    <input
                                        id="es_ley_false"
                                        v-model="form.es_ley"
                                        :value="false"
                                        type="radio"
                                        class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600"
                                    />
                                    <label
                                        for="es_ley_false"
                                        class="ml-3 block text-sm font-medium text-gray-700"
                                    >
                                        Voluntario (Opcional para empleado)
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Tope Porcentual -->
                        <div class="mb-6">
                            <label
                                for="tope_pct"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Tope Porcentual (%)
                            </label>
                            <div class="mt-1">
                                <input
                                    id="tope_pct"
                                    v-model.number="form.tope_pct"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.tope_pct ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                    ]"
                                    placeholder="Ej: 30.00"
                                />
                                <p class="mt-2 text-sm text-gray-500">
                                    Porcentaje máximo permitido para esta deducción (opcional)
                                </p>
                                <p
                                    v-if="errors.tope_pct"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.tope_pct }}
                                </p>
                            </div>
                        </div>

                        <!-- Información Actual -->
                        <div class="mt-6 p-4 bg-gray-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-gray-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-gray-800">
                                        Información Actual
                                    </h3>
                                    <div class="mt-2 text-sm text-gray-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Código actual:</strong> {{ tipoDeduccion.codigo }}</li>
                                            <li><strong>Nombre actual:</strong> {{ tipoDeduccion.nombre }}</li>
                                            <li><strong>Tipo actual:</strong> {{ getEstadoLabel(tipoDeduccion.es_ley) }}</li>
                                            <li><strong>Tope actual:</strong> {{ tipoDeduccion.tope_pct ? tipoDeduccion.tope_pct + '%' : 'Sin límite' }}</li>
                                            <li><strong>Deducciones asociadas:</strong> {{ tipoDeduccion.deducciones_empleado?.length || 0 }}</li>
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
                                        Consideraciones al modificar
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Código:</strong> Cambiar el código puede afectar referencias existentes</li>
                                            <li><strong>Tipo:</strong> Cambiar de Ley a Voluntario (o viceversa) puede requerir revisión manual</li>
                                            <li><strong>Tope:</strong> Reducir el tope puede afectar deducciones existentes que lo excedan</li>
                                            <li><strong>Nombre:</strong> Es seguro cambiar el nombre, solo afecta la visualización</li>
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
                        <span v-else>Actualizar Tipo de Deducción</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
