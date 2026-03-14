<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

// Formulario
const form = useForm({
    codigo: '',
    nombre: '',
    es_ley: false,
    tope_pct: null,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.post('/tipos-deduccion', {
        onSuccess: () => {
            router.visit('/tipos-deduccion')
        }
    })
}

const cancel = () => {
    router.visit('/tipos-deduccion')
}

// Computed
const isFormValid = computed(() => {
    return form.codigo && form.nombre
})
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/tipos-deduccion"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Tipos de Deducción
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Nuevo Tipo de Deducción
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Crea un nuevo tipo de deducción para el sistema
                </p>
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

                        <!-- Información de Ayuda -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información sobre tipos de deducción
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Ley:</strong> Deducciones obligatorias por normativa (salud, pensión, etc.)</li>
                                            <li><strong>Voluntario:</strong> Deducciones opcionales (préstamos, libranzas, etc.)</li>
                                            <li><strong>Tope:</strong> Límite porcentual máximo permitido para la deducción</li>
                                            <li><strong>Código:</strong> Identificador único para el tipo de deducción</li>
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
                        <span v-else>Crear Tipo de Deducción</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
