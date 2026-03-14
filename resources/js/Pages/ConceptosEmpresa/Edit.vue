<script setup lang="ts">
import { ref, computed, watch } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";

interface Concepto {
    id: number;
    codigo: string;
    nombre: string;
    naturaleza: string;
    naturaleza_texto?: string;
}

interface Empresa {
    id: number;
    razon_social: string;
    nit: string;
}

interface ConceptoEmpresa {
    id: number;
    concepto_id: number;
    empresa_id: number;
    formula?: string;
    valor_fijo?: number;
    activo: boolean;
    concepto: {
        id: number;
        codigo: string;
        nombre: string;
        naturaleza: string;
        naturaleza_texto?: string;
    };
    empresa: {
        id: number;
        razon_social: string;
        nit: string;
    };
}

interface Props {
    conceptoEmpresa: ConceptoEmpresa;
    conceptos: Concepto[];
    empresas: Empresa[];
}

const props = defineProps<Props>();

const form = useForm({
    concepto_id: props.conceptoEmpresa.concepto_id,
    empresa_id: props.conceptoEmpresa.empresa_id,
    formula: props.conceptoEmpresa.formula || "",
    valor_fijo: props.conceptoEmpresa.valor_fijo
        ? props.conceptoEmpresa.valor_fijo.toString()
        : "",
    activo: props.conceptoEmpresa.activo,
});

const submit = () => {
    form.put(`/conceptos-empresa/${props.conceptoEmpresa.id}`, {
        onSuccess: () => {
            router.visit(`/conceptos-empresa/${props.conceptoEmpresa.id}`);
        },
        onError: (errors) => {
            console.error("Errores de validación:", errors);
        },
    });
};

const cancelar = () => {
    if (form.isDirty) {
        if (
            confirm(
                "¿Está seguro de salir? Los cambios no guardados se perderán.",
            )
        ) {
            router.visit(`/conceptos-empresa/${props.conceptoEmpresa.id}`);
        }
    } else {
        router.visit(`/conceptos-empresa/${props.conceptoEmpresa.id}`);
    }
};

const validarValorFijo = () => {
    // Limpiar y formatear valor fijo
    form.valor_fijo = form.valor_fijo.replace(/[^0-9.,]/g, "");
};

const validarFormula = () => {
    if (!form.formula) return;

    // Validación básica de fórmula
    const formula = form.formula;
    const variables = formula.match(/\b[a-zA-Z_][a-zA-Z0-9_]*\b/g) || [];

    // Verificar paréntesis balanceados
    const abiertos = (formula.match(/\(/g) || []).length;
    const cerrados = (formula.match(/\)/g) || []).length;

    if (abiertos !== cerrados) {
        alert("Error: Paréntesis no balanceados en la fórmula");
        return;
    }

    // Verificar caracteres permitidos
    if (!/^[0-9+\-*\/().\s_a-zA-Z]+$/.test(formula)) {
        alert("Error: La fórmula contiene caracteres no permitidos");
        return;
    }

    alert("Fórmula válida sintácticamente");
};

const tieneFormula = computed(() => form.formula.trim() !== "");
const tieneValorFijo = computed(() => form.valor_fijo.trim() !== "");

const getConceptoSeleccionado = computed(() => {
    return props.conceptos.find(
        (c) => c.id === parseInt(form.concepto_id.toString()),
    );
});

const getEmpresaSeleccionada = computed(() => {
    return props.empresas.find(
        (e) => e.id === parseInt(form.empresa_id.toString()),
    );
});

const getPreviewData = computed(() => {
    const concepto = getConceptoSeleccionado.value;
    const empresa = getEmpresaSeleccionada.value;

    return {
        concepto: concepto
            ? `${concepto.codigo} - ${concepto.nombre}`
            : "Sin concepto",
        empresa: empresa ? empresa.razon_social : "Sin empresa",
        naturaleza: concepto ? concepto.naturaleza_texto : "Sin naturaleza",
        tipo_calculo: tieneValorFijo.value
            ? "Valor Fijo"
            : tieneFormula.value
              ? "Fórmula"
              : "Sin configuración",
        valor: tieneValorFijo.value
            ? parseFloat(form.valor_fijo) || 0
            : tieneFormula.value
              ? form.formula
              : 0,
        valor_formateado: tieneValorFijo.value
            ? new Intl.NumberFormat("es-CO", {
                  style: "currency",
                  currency: "COP",
              }).format(parseFloat(form.valor_fijo) || 0)
            : tieneFormula.value
              ? form.formula
              : "Sin valor",
        activo: form.activo,
    };
});

// Detectar cambios
const cambios = ref({
    concepto_id: false,
    empresa_id: false,
    formula: false,
    valor_fijo: false,
    activo: false,
});

watch(
    () => form.concepto_id,
    (newValue: string | number) => {
        cambios.value.concepto_id =
            newValue.toString() !==
            props.conceptoEmpresa.concepto_id.toString();
    },
);

watch(
    () => form.empresa_id,
    (newValue: string | number) => {
        cambios.value.empresa_id =
            newValue.toString() !== props.conceptoEmpresa.empresa_id.toString();
    },
);

watch(
    () => form.formula,
    (newValue: string) => {
        cambios.value.formula =
            newValue !== (props.conceptoEmpresa.formula || "");
    },
);

watch(
    () => form.valor_fijo,
    (newValue: string) => {
        cambios.value.valor_fijo =
            newValue !== (props.conceptoEmpresa.valor_fijo?.toString() || "");
    },
);

watch(
    () => form.activo,
    (newValue: boolean) => {
        cambios.value.activo = newValue !== props.conceptoEmpresa.activo;
    },
);

// Validación de exclusividad mutua
watch(
    () => form.valor_fijo,
    (newValue: string | number) => {
        if (newValue.toString().trim()) {
            form.formula = "";
        }
    },
);

watch(
    () => form.formula,
    (newValue: string) => {
        if (newValue.trim()) {
            form.valor_fijo = "";
        }
    },
);

const hayCambios = computed(() => {
    return Object.values(cambios.value).some((cambio) => cambio);
});

const getNaturalezaColor = (naturaleza: string) => {
    return naturaleza === "DEVENGADO"
        ? "bg-green-100 text-green-800"
        : "bg-red-100 text-red-800";
};

const getTipoCalculoColor = (tipo: string) => {
    return tipo === "Valor Fijo"
        ? "bg-blue-100 text-blue-800"
        : "bg-purple-100 text-purple-800";
};
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-6">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">
                            Editar Configuración
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Modificar la configuración para
                            {{ conceptoEmpresa.empresa.razon_social }}
                        </p>
                    </div>
                    <Link
                        :href="`/conceptos-empresa/${conceptoEmpresa.id}`"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                    >
                        <svg
                            class="w-4 h-4 mr-2"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M10 19l-7-7m0 0l7-7m-7 7h18"
                            ></path>
                        </svg>
                        Volver
                    </Link>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Form -->
                <div class="lg:col-span-2">
                    <form @submit.prevent="submit" class="space-y-6">
                        <!-- Selección Básica -->
                        <div
                            class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Selección de Concepto y Empresa
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label
                                        for="concepto_id"
                                        class="block text-sm font-medium text-gray-700"
                                        >Concepto *</label
                                    >
                                    <div class="mt-1 relative">
                                        <select
                                            id="concepto_id"
                                            v-model="form.concepto_id"
                                            required
                                            :class="[
                                                'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                                                cambios.concepto_id
                                                    ? 'border-yellow-300 bg-yellow-50'
                                                    : 'border-gray-300',
                                            ]"
                                        >
                                            <option value="">
                                                Seleccione un concepto...
                                            </option>
                                            <option
                                                v-for="concepto in conceptos"
                                                :key="concepto.id"
                                                :value="concepto.id"
                                            >
                                                {{ concepto.codigo }} -
                                                {{ concepto.nombre }}
                                            </option>
                                        </select>
                                        <div
                                            v-if="cambios.concepto_id"
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                        >
                                            <svg
                                                class="h-4 w-4 text-yellow-500"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div
                                        v-if="form.errors.concepto_id"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.concepto_id }}
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="empresa_id"
                                        class="block text-sm font-medium text-gray-700"
                                        >Empresa *</label
                                    >
                                    <div class="mt-1 relative">
                                        <select
                                            id="empresa_id"
                                            v-model="form.empresa_id"
                                            required
                                            :class="[
                                                'block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500',
                                                cambios.empresa_id
                                                    ? 'border-yellow-300 bg-yellow-50'
                                                    : 'border-gray-300',
                                            ]"
                                        >
                                            <option value="">
                                                Seleccione una empresa...
                                            </option>
                                            <option
                                                v-for="empresa in empresas"
                                                :key="empresa.id"
                                                :value="empresa.id"
                                            >
                                                {{ empresa.razon_social }}
                                            </option>
                                        </select>
                                        <div
                                            v-if="cambios.empresa_id"
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center"
                                        >
                                            <svg
                                                class="h-4 w-4 text-yellow-500"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div
                                        v-if="form.errors.empresa_id"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.empresa_id }}
                                    </div>
                                </div>
                            </div>

                            <!-- Información del Concepto Seleccionado -->
                            <div
                                v-if="getConceptoSeleccionado"
                                class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-md"
                            >
                                <h4
                                    class="text-sm font-medium text-blue-900 mb-2"
                                >
                                    Información del Concepto
                                </h4>
                                <div
                                    class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm"
                                >
                                    <div>
                                        <span class="font-medium text-blue-700"
                                            >Código:</span
                                        >
                                        <span class="text-blue-900 ml-1">{{
                                            getConceptoSeleccionado.codigo
                                        }}</span>
                                    </div>
                                    <div>
                                        <span class="font-medium text-blue-700"
                                            >Naturaleza:</span
                                        >
                                        <span
                                            :class="
                                                getNaturalezaColor(
                                                    getConceptoSeleccionado.naturaleza,
                                                )
                                            "
                                            class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{
                                                getConceptoSeleccionado.naturaleza_texto
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Información de la Empresa Seleccionada -->
                            <div
                                v-if="getEmpresaSeleccionada"
                                class="mt-4 p-4 bg-green-50 border border-green-200 rounded-md"
                            >
                                <h4
                                    class="text-sm font-medium text-green-900 mb-2"
                                >
                                    Información de la Empresa
                                </h4>
                                <div class="text-sm">
                                    <div class="font-medium text-green-700">
                                        NIT:
                                    </div>
                                    <div class="text-green-900">
                                        {{ getEmpresaSeleccionada.nit }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Configuración de Cálculo -->
                        <div
                            class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Configuración de Cálculo
                            </h3>

                            <div class="space-y-6">
                                <div
                                    class="bg-yellow-50 border border-yellow-200 rounded-md p-4"
                                >
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <svg
                                                class="h-5 w-5 text-yellow-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"
                                                ></path>
                                            </svg>
                                        </div>
                                        <div class="ml-3">
                                            <h3
                                                class="text-sm font-medium text-yellow-800"
                                            >
                                                Importante
                                            </h3>
                                            <div
                                                class="mt-2 text-sm text-yellow-700"
                                            >
                                                <p>
                                                    Debe especificar un
                                                    <strong>valor fijo</strong>
                                                    o una
                                                    <strong>fórmula</strong>,
                                                    pero no ambos. Los campos
                                                    son mutuamente excluyentes.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="valor_fijo"
                                        class="block text-sm font-medium text-gray-700"
                                        >Valor Fijo</label
                                    >
                                    <div class="mt-1 relative">
                                        <div
                                            class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none"
                                        >
                                            <svg
                                                class="h-5 w-5 text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                ></path>
                                            </svg>
                                        </div>
                                        <input
                                            id="valor_fijo"
                                            v-model="form.valor_fijo"
                                            type="text"
                                            placeholder="0.00"
                                            :disabled="tieneFormula"
                                            :class="[
                                                'mt-1 block w-full pl-10 pr-12 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed',
                                                cambios.valor_fijo
                                                    ? 'border-yellow-300 bg-yellow-50'
                                                    : 'border-gray-300',
                                            ]"
                                            @input="validarValorFijo"
                                        />
                                        <div
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none"
                                        >
                                            <span class="text-gray-500 text-sm"
                                                >COP</span
                                            >
                                        </div>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Ej: 850000.00 (no se puede especificar
                                        si hay fórmula)
                                    </p>
                                    <div
                                        v-if="form.errors.valor_fijo"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.valor_fijo }}
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="formula"
                                        class="block text-sm font-medium text-gray-700"
                                        >Fórmula</label
                                    >
                                    <div class="mt-1 relative">
                                        <textarea
                                            id="formula"
                                            v-model="form.formula"
                                            rows="4"
                                            maxlength="1000"
                                            placeholder="Ej: SALARIO_BASE * 0.04"
                                            :disabled="tieneValorFijo"
                                            :class="[
                                                'mt-1 block w-full rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed',
                                                cambios.formula
                                                    ? 'border-yellow-300 bg-yellow-50'
                                                    : 'border-gray-300',
                                            ]"
                                        ></textarea>
                                        <div
                                            v-if="cambios.formula"
                                            class="absolute top-2 right-2"
                                        >
                                            <svg
                                                class="h-4 w-4 text-yellow-500"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                ></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="mt-2 flex justify-between">
                                        <p class="text-xs text-gray-500">
                                            Operaciones permitidas: +, -, *, /,
                                            () y variables
                                        </p>
                                        <button
                                            type="button"
                                            @click="validarFormula"
                                            :disabled="!form.formula"
                                            class="text-xs text-blue-600 hover:text-blue-800 disabled:text-gray-400 disabled:cursor-not-allowed"
                                        >
                                            Validar Fórmula
                                        </button>
                                    </div>
                                    <div
                                        v-if="form.errors.formula"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.formula }}
                                    </div>
                                </div>

                                <div class="flex items-center">
                                    <input
                                        id="activo"
                                        v-model="form.activo"
                                        type="checkbox"
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                    />
                                    <label
                                        for="activo"
                                        class="ml-2 block text-sm text-gray-900"
                                        >Activo</label
                                    >
                                    <div v-if="cambios.activo" class="ml-2">
                                        <svg
                                            class="h-4 w-4 text-yellow-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                            ></path>
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="flex justify-end space-x-3">
                            <button
                                type="button"
                                @click="cancelar"
                                class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="
                                    form.processing ||
                                    (!tieneValorFijo && !tieneFormula)
                                "
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50"
                            >
                                <svg
                                    v-if="form.processing"
                                    class="animate-spin -ml-1 mr-2 h-4 w-4 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        class="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        stroke-width="4"
                                    ></circle>
                                    <path
                                        class="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                    ></path>
                                </svg>
                                {{
                                    form.processing
                                        ? "Guardando..."
                                        : "Guardar Cambios"
                                }}
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Preview -->
                <div class="lg:col-span-1">
                    <div
                        class="bg-white shadow px-4 py-5 sm:rounded-lg sm:p-6 sticky top-6"
                    >
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Vista Previa
                        </h3>

                        <div class="space-y-4">
                            <div class="border-l-4 border-blue-500 pl-4">
                                <div class="text-sm font-medium text-gray-900">
                                    Configuración
                                </div>
                                <div
                                    class="text-lg font-semibold text-gray-900"
                                >
                                    {{ getPreviewData.concepto }}
                                </div>
                                <div class="text-sm text-gray-500">
                                    {{
                                        getPreviewData.empresa || "Sin empresa"
                                    }}
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 text-sm">
                                <div>
                                    <span class="font-medium text-gray-700"
                                        >Naturaleza:</span
                                    >
                                    <div class="mt-1">
                                        <span
                                            :class="
                                                getNaturalezaColor(
                                                    getPreviewData.naturaleza ||
                                                        'DEVENGADO',
                                                )
                                            "
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{ getPreviewData.naturaleza }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-700"
                                        >Tipo de Cálculo:</span
                                    >
                                    <div class="mt-1">
                                        <span
                                            :class="
                                                getTipoCalculoColor(
                                                    getPreviewData.tipo_calculo,
                                                )
                                            "
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{ getPreviewData.tipo_calculo }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-700"
                                        >Valor:</span
                                    >
                                    <div class="mt-1">
                                        <div
                                            v-if="tieneValorFijo"
                                            class="font-mono text-gray-900"
                                        >
                                            {{
                                                getPreviewData.valor_formateado
                                            }}
                                        </div>
                                        <div
                                            v-else-if="tieneFormula"
                                            class="p-2 bg-gray-50 rounded text-xs font-mono text-gray-900"
                                        >
                                            {{
                                                getPreviewData.valor_formateado
                                            }}
                                        </div>
                                        <div
                                            v-else
                                            class="text-gray-400 italic"
                                        >
                                            Sin configuración
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <span class="font-medium text-gray-700"
                                        >Estado:</span
                                    >
                                    <div class="mt-1">
                                        <span
                                            :class="
                                                getPreviewData.activo
                                                    ? 'bg-green-100 text-green-800'
                                                    : 'bg-gray-100 text-gray-800'
                                            "
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{
                                                getPreviewData.activo
                                                    ? "Activo"
                                                    : "Inactivo"
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Validaciones -->
                            <div
                                v-if="!tieneValorFijo && !tieneFormula"
                                class="mt-4 p-3 bg-red-50 border border-red-200 rounded-md"
                            >
                                <div class="flex items-center">
                                    <svg
                                        class="h-4 w-4 text-red-500 mr-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                    <span
                                        class="text-sm font-medium text-red-800"
                                        >Configuración incompleta</span
                                    >
                                </div>
                                <p class="mt-1 text-xs text-red-700">
                                    Debe especificar un valor fijo o una fórmula
                                </p>
                            </div>

                            <div
                                v-else
                                class="mt-4 p-3 bg-green-50 border border-green-200 rounded-md"
                            >
                                <div class="flex items-center">
                                    <svg
                                        class="h-4 w-4 text-green-500 mr-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                    <span
                                        class="text-sm font-medium text-green-800"
                                        >Configuración válida</span
                                    >
                                </div>
                                <p class="mt-1 text-xs text-green-700">
                                    La configuración está lista para guardar
                                </p>
                            </div>

                            <!-- Cambios detectados -->
                            <div
                                v-if="hayCambios"
                                class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-md"
                            >
                                <div class="flex items-center">
                                    <svg
                                        class="h-4 w-4 text-yellow-500 mr-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"
                                        ></path>
                                    </svg>
                                    <span
                                        class="text-sm font-medium text-yellow-800"
                                        >Cambios detectados</span
                                    >
                                </div>
                                <p class="mt-1 text-xs text-yellow-700">
                                    Hay cambios sin guardar en el formulario
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
