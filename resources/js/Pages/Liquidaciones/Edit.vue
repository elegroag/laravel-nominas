<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";

interface Props {
    liquidacion: any;
    empresas: any[];
    periodos: any[];
    tipos: any[];
}

const props = defineProps<Props>();

// Formulario
const form = useForm({
    tipo: props.liquidacion.tipo,
});

// Validaciones
const errors = computed(() => form.errors);

// Métodos
const submit = () => {
    form.put(`/liquidaciones/${props.liquidacion.id}`, {
        onSuccess: () => {
            router.visit(`/liquidaciones/${props.liquidacion.id}`);
        },
    });
};

const cancel = () => {
    router.visit(`/liquidaciones/${props.liquidacion.id}`);
};

// Computed
const isFormValid = computed(() => {
    return form.tipo;
});

const getTipoLabel = (tipo: string) => {
    const tipoInfo = props.tipos.find((t) => t.value === tipo);
    return tipoInfo ? tipoInfo.label : tipo;
};

const getEstadoColor = (estado: string) => {
    const estados = {
        PRE: "yellow",
        REVISION: "blue",
        APROBADO: "green",
        CERRADO: "gray",
    };
    return estados[estado] || "gray";
};

const getEstadoLabel = (estado: string) => {
    const estados = {
        PRE: "Pre-liquidación",
        REVISION: "En revisión",
        APROBADO: "Aprobado",
        CERRADO: "Cerrado",
    };
    return estados[estado] || estado;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
    }).format(amount);
};
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    :href="`/liquidaciones/${liquidacion.id}`"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Detalles
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Editar Liquidación
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Modifica la información de la liquidación de nómina
                </p>
            </div>
        </div>

        <!-- Advertencia de Estado -->
        <div
            v-if="liquidacion.estado !== 'PRE'"
            class="mt-6 bg-red-50 border-l-4 border-red-400 p-4"
        >
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-red-400 text-xl">⚠</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Liquidación no editable
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Esta liquidación se encuentra en estado
                            <strong>{{
                                getEstadoLabel(liquidacion.estado)
                            }}</strong>
                            y no puede ser modificada. Solo las liquidaciones en
                            estado
                            <strong>Pre-liquidación</strong>
                            pueden ser editadas.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulario -->
        <div v-if="liquidacion.estado === 'PRE'" class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Información Actual -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Información Actual
                        </h3>

                        <dl
                            class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2"
                        >
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empresa
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ liquidacion.empresa?.razon_social }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Período
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ liquidacion.periodo?.descripcion }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Estado
                                </dt>
                                <dd class="mt-1">
                                    <span
                                        class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-gray-50 text-gray-700 ring-gray-600/20"
                                    >
                                        {{ getEstadoLabel(liquidacion.estado) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Total Neto
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ formatCurrency(liquidacion.total_neto) }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Fecha Creación
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{
                                        new Date(
                                            liquidacion.created_at,
                                        ).toLocaleDateString("es-CO")
                                    }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Empleados
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ liquidacion.total_empleados || 0 }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Formulario de Edición -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Modificar Información
                        </h3>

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
                                        Consideraciones al modificar
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul
                                            class="list-disc list-inside space-y-1"
                                        >
                                            <li>
                                                Al cambiar el tipo de
                                                liquidación, deberás recalcular
                                                los valores
                                            </li>
                                            <li>
                                                Los conceptos aplicados varían
                                                según el tipo de liquidación
                                            </li>
                                            <li>
                                                Esta operación solo se puede
                                                realizar en estado PRE
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Resumen de Cambios -->
                <div
                    v-if="form.tipo !== liquidacion.tipo"
                    class="bg-white shadow rounded-lg"
                >
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Resumen de Cambios
                        </h3>

                        <div class="space-y-4">
                            <div
                                class="flex items-center justify-between py-2 border-b border-gray-200"
                            >
                                <span class="text-sm font-medium text-gray-500"
                                    >Tipo de Liquidación</span
                                >
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-sm text-gray-900 line-through"
                                        >{{
                                            getTipoLabel(liquidacion.tipo)
                                        }}</span
                                    >
                                    <span class="text-gray-400">→</span>
                                    <span
                                        class="text-sm font-medium text-indigo-600"
                                        >{{ getTipoLabel(form.tipo) }}</span
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 p-3 bg-yellow-50 rounded-md">
                            <p class="text-sm text-yellow-800">
                                <strong>Importante:</strong> Después de guardar
                                los cambios, deberás recalcular la liquidación
                                para aplicar los nuevos conceptos.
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
                        <span v-if="form.processing">Guardando...</span>
                        <span v-else>Guardar Cambios</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>

        <!-- Botón de retorno cuando no es editable -->
        <div v-else class="mt-6 flex justify-end">
            <Link
                :href="`/liquidaciones/${liquidacion.id}`"
                class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
            >
                Volver a Detalles
            </Link>
        </div>
    </div>
</template>
