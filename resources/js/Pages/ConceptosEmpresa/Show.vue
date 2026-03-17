<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";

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
        tipo: string;
    };
    empresa: {
        id: number;
        razon_social: string;
        nit: string;
    };
    valor_formateado?: string;
    tipo_calculo?: string;
    nombre_completo?: string;
}

interface Props {
    conceptoEmpresa: ConceptoEmpresa;
    estadisticas: {
        tiene_valor_fijo: boolean;
        tiene_formula: boolean;
        tipo_calculo: string;
        valor_formateado: string;
        concepto_naturaleza: string;
        concepto_tipo: string;
        empresa_activa: boolean;
    };
}

const props = defineProps<Props>();

const toggleEstado = () => {
    if (
        confirm(
            `¿Está seguro de cambiar el estado de la configuración para ${props.conceptoEmpresa.empresa.razon_social}?`,
        )
    ) {
        router.post(
            `/conceptos-empresa/${props.conceptoEmpresa.id}/toggle-status`,
            {},
            {
                onSuccess: () => {
                    router.reload();
                },
            },
        );
    }
};

const eliminarConfiguracion = () => {
    if (
        confirm(
            `¿Está seguro de eliminar la configuración para ${props.conceptoEmpresa.empresa.razon_social}?`,
        )
    ) {
        router.delete(`/conceptos-empresa/${props.conceptoEmpresa.id}`, {
            onSuccess: () => {
                router.visit("/conceptos-empresa");
            },
            onError: (errors) => {
                alert(errors.message || "Error al eliminar la configuración");
            },
        });
    }
};

const getNaturalezaColor = (naturaleza: string) => {
    return naturaleza === "DEVENGADO"
        ? "bg-green-100 text-green-800"
        : "bg-red-100 text-red-800";
};

const getEstadoColor = (activo: boolean) => {
    return activo ? "bg-green-100 text-green-800" : "bg-gray-100 text-gray-800";
};

const getTipoCalculoColor = (tipo: string) => {
    return tipo === "Valor fijo"
        ? "bg-blue-100 text-blue-800"
        : "bg-purple-100 text-purple-800";
};

const formatearMoneda = (valor: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
    }).format(valor);
};

const activeTab = ref("general");

const tabs = [
    { id: "general", name: "Información General", icon: "information-circle" },
    { id: "configuracion", name: "Configuración", icon: "cog" },
    { id: "historial", name: "Historial", icon: "clock" },
];

const calcularValorEjemplo = () => {
    if (props.conceptoEmpresa.valor_fijo) {
        return props.conceptoEmpresa.valor_fijo;
    }

    if (props.conceptoEmpresa.formula) {
        // Ejemplo simple para demostración
        const salarioBase = 1000000;
        try {
            // Reemplazar variables comunes con valores de ejemplo
            let formula = props.conceptoEmpresa.formula;
            formula = formula.replace(/SALARIO_BASE/g, salarioBase.toString());
            formula = formula.replace(/IBC/g, (salarioBase * 0.75).toString());

            // Evaluar la fórmula de forma segura usando Function constructor
            if (/^[0-9+\-*\/().\s]+$/.test(formula)) {
                try {
                    const result = new Function("return " + formula)();
                    return result;
                } catch (e) {
                    return 0;
                }
            }
        } catch (e) {
            return 0;
        }
    }

    return 0;
};

const valorEjemplo = computed(() => calcularValorEjemplo());
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-6">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">
                            Detalle de Configuración
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Información completa de la configuración por empresa
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <Link
                            href="/conceptos-empresa"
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
                        <Link
                            :href="`/conceptos-empresa/${conceptoEmpresa.id}/edit`"
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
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
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                ></path>
                            </svg>
                            Editar
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <!-- Config Info Card -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-4 py-5 sm:p-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <div class="flex-shrink-0">
                                <div
                                    class="h-12 w-12 bg-blue-100 rounded-full flex items-center justify-center"
                                >
                                    <svg
                                        class="h-6 w-6 text-blue-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-900">
                                    {{ conceptoEmpresa.nombre_completo }}
                                </h2>
                                <p class="text-sm text-gray-500">
                                    {{ conceptoEmpresa.empresa.razon_social }} -
                                    {{ conceptoEmpresa.concepto.nombre }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span
                                :class="
                                    getTipoCalculoColor(
                                        estadisticas.tipo_calculo,
                                    )
                                "
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                            >
                                {{ estadisticas.tipo_calculo }}
                            </span>
                            <span
                                :class="getEstadoColor(conceptoEmpresa.activo)"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                            >
                                {{
                                    conceptoEmpresa.activo
                                        ? "Activo"
                                        : "Inactivo"
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white shadow rounded-lg">
                <div class="border-b border-gray-200">
                    <nav class="flex -mb-px">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            @click="activeTab = tab.id"
                            :class="[
                                activeTab === tab.id
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                                'group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm',
                            ]"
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
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            {{ tab.name }}
                        </button>
                    </nav>
                </div>

                <div class="p-6">
                    <!-- General Tab -->
                    <div v-if="activeTab === 'general'" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-4">
                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Información del Concepto
                                    </h3>
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Código:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    conceptoEmpresa.concepto
                                                        .codigo
                                                }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Nombre:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    conceptoEmpresa.concepto
                                                        .nombre
                                                }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Naturaleza:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        getNaturalezaColor(
                                                            conceptoEmpresa
                                                                .concepto
                                                                .naturaleza,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                >
                                                    {{
                                                        conceptoEmpresa.concepto
                                                            .naturaleza_texto
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Tipo:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    conceptoEmpresa.concepto
                                                        .tipo
                                                }}
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Información de la Empresa
                                    </h3>
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Razón Social:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    conceptoEmpresa.empresa
                                                        .razon_social
                                                }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                NIT:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    conceptoEmpresa.empresa.nit
                                                }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Estado:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        estadisticas.empresa_activa
                                                            ? 'text-green-600'
                                                            : 'text-gray-400'
                                                    "
                                                    class="text-sm font-medium"
                                                >
                                                    {{
                                                        estadisticas.empresa_activa
                                                            ? "Activa"
                                                            : "Inactiva"
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Configuración
                                    </h3>
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Tipo de Cálculo:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        getTipoCalculoColor(
                                                            estadisticas.tipo_calculo,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                >
                                                    {{
                                                        estadisticas.tipo_calculo
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Valor:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{
                                                    estadisticas.valor_formateado
                                                }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Estado Configuración:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        getEstadoColor(
                                                            conceptoEmpresa.activo,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                >
                                                    {{
                                                        conceptoEmpresa.activo
                                                            ? "Activa"
                                                            : "Inactiva"
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                    </dl>
                                </div>

                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Acciones
                                    </h3>
                                    <div class="mt-2 space-y-2">
                                        <button
                                            @click="toggleEstado"
                                            class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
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
                                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                                ></path>
                                            </svg>
                                            {{
                                                conceptoEmpresa.activo
                                                    ? "Desactivar"
                                                    : "Activar"
                                            }}
                                        </button>
                                        <button
                                            @click="eliminarConfiguracion"
                                            class="inline-flex items-center px-3 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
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
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                ></path>
                                            </svg>
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Configuracion Tab -->
                    <div v-if="activeTab === 'configuracion'" class="space-y-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            Detalles de Configuración
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4
                                    class="text-sm font-medium text-gray-900 mb-3"
                                >
                                    Información del Concepto
                                </h4>
                                <div class="space-y-2 text-sm">
                                    <div>
                                        <span class="font-medium">Código:</span>
                                        {{ conceptoEmpresa.concepto.codigo }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Nombre:</span>
                                        {{ conceptoEmpresa.concepto.nombre }}
                                    </div>
                                    <div>
                                        <span class="font-medium"
                                            >Naturaleza:</span
                                        >
                                        <span
                                            :class="
                                                getNaturalezaColor(
                                                    conceptoEmpresa.concepto
                                                        .naturaleza,
                                                )
                                            "
                                            class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{
                                                conceptoEmpresa.concepto
                                                    .naturaleza_texto
                                            }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="font-medium">Tipo:</span>
                                        {{ conceptoEmpresa.concepto.tipo }}
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50 rounded-lg p-4">
                                <h4
                                    class="text-sm font-medium text-gray-900 mb-3"
                                >
                                    Información de la Empresa
                                </h4>
                                <div class="space-y-2 text-sm">
                                    <div>
                                        <span class="font-medium"
                                            >Razón Social:</span
                                        >
                                        {{
                                            conceptoEmpresa.empresa.razon_social
                                        }}
                                    </div>
                                    <div>
                                        <span class="font-medium">NIT:</span>
                                        {{ conceptoEmpresa.empresa.nit }}
                                    </div>
                                    <div>
                                        <span class="font-medium">Estado:</span>
                                        <span
                                            :class="
                                                estadisticas.empresa_activa
                                                    ? 'text-green-600'
                                                    : 'text-gray-400'
                                            "
                                            class="ml-2 font-medium"
                                        >
                                            {{
                                                estadisticas.empresa_activa
                                                    ? "Activa"
                                                    : "Inactiva"
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            class="bg-white border border-gray-200 rounded-lg p-4"
                        >
                            <h4 class="text-sm font-medium text-gray-900 mb-3">
                                Configuración de Cálculo
                            </h4>
                            <div class="space-y-4">
                                <div
                                    class="grid grid-cols-1 md:grid-cols-2 gap-4"
                                >
                                    <div>
                                        <span
                                            class="text-sm font-medium text-gray-700"
                                            >Tipo de Cálculo:</span
                                        >
                                        <div class="mt-1">
                                            <span
                                                :class="
                                                    getTipoCalculoColor(
                                                        estadisticas.tipo_calculo,
                                                    )
                                                "
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            >
                                                {{ estadisticas.tipo_calculo }}
                                            </span>
                                        </div>
                                    </div>
                                    <div>
                                        <span
                                            class="text-sm font-medium text-gray-700"
                                            >Estado:</span
                                        >
                                        <div class="mt-1">
                                            <span
                                                :class="
                                                    getEstadoColor(
                                                        conceptoEmpresa.activo,
                                                    )
                                                "
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            >
                                                {{
                                                    conceptoEmpresa.activo
                                                        ? "Activa"
                                                        : "Inactiva"
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="conceptoEmpresa.valor_fijo">
                                    <span
                                        class="text-sm font-medium text-gray-700"
                                        >Valor Fijo:</span
                                    >
                                    <div
                                        class="mt-1 p-3 bg-blue-50 border border-blue-200 rounded-md"
                                    >
                                        <div
                                            class="text-2xl font-bold text-blue-900"
                                        >
                                            {{ estadisticas.valor_formateado }}
                                        </div>
                                    </div>
                                </div>

                                <div v-if="conceptoEmpresa.formula">
                                    <span
                                        class="text-sm font-medium text-gray-700"
                                        >Fórmula:</span
                                    >
                                    <div
                                        class="mt-1 p-3 bg-purple-50 border border-purple-200 rounded-md"
                                    >
                                        <code
                                            class="text-sm font-mono text-purple-900"
                                            >{{ conceptoEmpresa.formula }}</code
                                        >
                                    </div>
                                </div>

                                <div
                                    class="bg-yellow-50 border border-yellow-200 rounded-md p-4"
                                >
                                    <h5
                                        class="text-sm font-medium text-yellow-900 mb-2"
                                    >
                                        Ejemplo de Cálculo
                                    </h5>
                                    <div class="text-sm text-yellow-800">
                                        <p>
                                            Basado en un salario base de
                                            $1,000,000:
                                        </p>
                                        <div
                                            class="mt-2 text-xl font-bold text-yellow-900"
                                        >
                                            {{ formatearMoneda(valorEjemplo) }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Historial Tab -->
                    <div v-if="activeTab === 'historial'" class="space-y-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            Historial de Cambios
                        </h3>

                        <div class="text-center py-8">
                            <svg
                                class="mx-auto h-12 w-12 text-gray-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                Sin historial disponible
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                El historial de cambios estará disponible
                                próximamente.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
