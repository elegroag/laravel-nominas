<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";

interface Props {
    empresas: any[];
    periodos: any[];
    tipos: any[];
}

const props = defineProps<Props>();

// Formulario
const form = useForm({
    empresa_id: "",
    periodo_id: "",
    tipo: "ORDINARIA",
});

// Validaciones
const errors = computed(() => form.errors);

// Métodos
const submit = () => {
    form.post("/liquidaciones", {
        onSuccess: () => {
            router.visit("/liquidaciones");
        },
    });
};

const cancel = () => {
    router.visit("/liquidaciones");
};

// Computed
const isFormValid = computed(() => {
    return form.empresa_id && form.periodo_id && form.tipo;
});

const getEmpresaName = (empresaId: string) => {
    const empresa = props.empresas.find((e) => e.id === empresaId);
    return empresa ? empresa.razon_social : "";
};

const getPeriodoName = (periodoId: string) => {
    const periodo = props.periodos.find((p) => p.id === periodoId);
    return periodo ? periodo.descripcion : "";
};

const getTipoLabel = (tipo: string) => {
    const tipoInfo = props.tipos.find((t) => t.value === tipo);
    return tipoInfo ? tipoInfo.label : tipo;
};
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/liquidaciones"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Liquidaciones
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Nueva Liquidación
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Crea una nueva liquidación de nómina para una empresa y
                    período específicos
                </p>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Empresa -->
                        <div class="mb-6">
                            <label
                                for="empresa_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Empresa <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="empresa_id"
                                    v-model="form.empresa_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.empresa_id
                                            ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                            : '',
                                    ]"
                                    required
                                >
                                    <option value="">
                                        Seleccione una empresa
                                    </option>
                                    <option
                                        v-for="empresa in empresas"
                                        :key="empresa.id"
                                        :value="empresa.id"
                                    >
                                        {{ empresa.razon_social }}
                                    </option>
                                </select>
                                <p
                                    v-if="errors.empresa_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.empresa_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Período -->
                        <div class="mb-6">
                            <label
                                for="periodo_id"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Período de Nómina
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <select
                                    id="periodo_id"
                                    v-model="form.periodo_id"
                                    :class="[
                                        'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                        errors.periodo_id
                                            ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                            : '',
                                    ]"
                                    required
                                >
                                    <option value="">
                                        Seleccione un período
                                    </option>
                                    <option
                                        v-for="periodo in periodos"
                                        :key="periodo.id"
                                        :value="periodo.id"
                                    >
                                        {{ periodo.descripcion }}
                                        ({{ periodo.fecha_inicio }} -
                                        {{ periodo.fecha_fin }})
                                    </option>
                                </select>
                                <p
                                    v-if="errors.periodo_id"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.periodo_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Tipo de Liquidación -->
                        <div class="mb-6">
                            <label
                                for="tipo"
                                class="block text-sm font-medium text-gray-700"
                            >
                                Tipo de Liquidación
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="mt-1">
                                <div class="space-y-3">
                                    <div
                                        v-for="tipoItem in tipos"
                                        :key="tipoItem.value"
                                        class="flex items-center"
                                    >
                                        <input
                                            :id="`tipo_${tipoItem.value}`"
                                            v-model="form.tipo"
                                            :value="tipoItem.value"
                                            type="radio"
                                            class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-600"
                                        />
                                        <label
                                            :for="`tipo_${tipoItem.value}`"
                                            class="ml-3 block text-sm font-medium text-gray-700"
                                        >
                                            {{ tipoItem.label }}
                                        </label>
                                    </div>
                                </div>
                                <p
                                    v-if="errors.tipo"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ errors.tipo }}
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
                                    <h3
                                        class="text-sm font-medium text-blue-800"
                                    >
                                        Información sobre tipos de liquidación
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul
                                            class="list-disc list-inside space-y-1"
                                        >
                                            <li>
                                                <strong>Ordinaria:</strong>
                                                Liquidación mensual regular de
                                                nómina
                                            </li>
                                            <li>
                                                <strong>Complementaria:</strong>
                                                Liquidación adicional para
                                                conceptos especiales
                                            </li>
                                            <li>
                                                <strong>Retroactiva:</strong>
                                                Liquidación para ajustes
                                                retroactivos
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resumen -->
                <div
                    v-if="form.empresa_id || form.periodo_id || form.tipo"
                    class="bg-white shadow rounded-lg"
                >
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Resumen de la Liquidación
                        </h3>

                        <dl
                            class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2"
                        >
                            <div v-if="form.empresa_id">
                                <dt class="text-sm font-medium text-gray-500">
                                    Empresa
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getEmpresaName(form.empresa_id) }}
                                </dd>
                            </div>

                            <div v-if="form.periodo_id">
                                <dt class="text-sm font-medium text-gray-500">
                                    Período
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getPeriodoName(form.periodo_id) }}
                                </dd>
                            </div>

                            <div v-if="form.tipo" class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Tipo
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ getTipoLabel(form.tipo) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Alerta de Advertencia -->
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <span class="text-yellow-400 text-xl">⚠</span>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-yellow-700">
                                Al crear esta liquidación, se generarán
                                automáticamente las liquidaciones para todos los
                                empleados activos de la empresa en el período
                                seleccionado.
                            </p>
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
                        :class="{
                            'opacity-50 cursor-not-allowed':
                                !isFormValid || form.processing,
                        }"
                    >
                        <span v-if="form.processing">Creando...</span>
                        <span v-else>Crear Liquidación</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
