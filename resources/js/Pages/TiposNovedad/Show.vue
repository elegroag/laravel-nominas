<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";

interface TipoNovedad {
    id: number;
    codigo: string;
    nombre: string;
    categoria: string;
    concepto_id?: number;
    requiere_soporte: boolean;
    descuenta_dias: boolean;
    categoria_texto?: string;
    nombre_con_codigo?: string;
    concepto?: {
        id: number;
        codigo: string;
        nombre: string;
        naturaleza: string;
        naturaleza_texto?: string;
        tipo: string;
    };
    novedades?: Array<{
        id: number;
        estado: string;
        contrato?: {
            empleado?: {
                nombre_completo: string;
            };
        };
        created_at: string;
    }>;
}

interface Props {
    tipoNovedad: TipoNovedad;
    estadisticas: {
        novedades_registradas: number;
        novedades_pendientes: number;
        novedades_aprobadas: number;
        novedades_rechazadas: number;
        tiene_concepto_asociado: boolean;
        es_calculable: boolean;
        categoria_texto: string;
        requiere_soporte: boolean;
        descuenta_dias: boolean;
    };
}

const props = defineProps<Props>();

const eliminarTipoNovedad = () => {
    if (
        confirm(
            `¿Está seguro de eliminar el tipo de novedad ${props.tipoNovedad.nombre}?`,
        )
    ) {
        router.delete(`/tipos-novedad/${props.tipoNovedad.id}`, {
            onSuccess: () => {
                router.visit("/tipos-novedad");
            },
            onError: (errors) => {
                alert(errors.message || "Error al eliminar el tipo de novedad");
            },
        });
    }
};

const getCategoriaColor = (categoria: string) => {
    switch (categoria) {
        case "HE":
            return "bg-blue-100 text-blue-800";
        case "AUSENTISMO":
            return "bg-red-100 text-red-800";
        case "VACACIONES":
            return "bg-green-100 text-green-800";
        case "BONIFICACION":
            return "bg-yellow-100 text-yellow-800";
        case "DESCUENTO":
            return "bg-orange-100 text-orange-800";
        default:
            return "bg-gray-100 text-gray-800";
    }
};

const getEstadoColor = (estado: string) => {
    switch (estado) {
        case "PENDIENTE":
            return "bg-yellow-100 text-yellow-800";
        case "APROBADO":
            return "bg-green-100 text-green-800";
        case "RECHAZADO":
            return "bg-red-100 text-red-800";
        default:
            return "bg-gray-100 text-gray-800";
    }
};

const getNaturalezaColor = (naturaleza: string) => {
    return naturaleza === "DEVENGADO"
        ? "bg-green-100 text-green-800"
        : "bg-red-100 text-red-800";
};

const getCategoriaIcon = (categoria: string) => {
    switch (categoria) {
        case "HE":
            return "clock";
        case "AUSENTISMO":
            return "user-x";
        case "VACACIONES":
            return "calendar-days";
        case "BONIFICACION":
            return "star";
        case "DESCUENTO":
            return "minus-circle";
        default:
            return "question-mark-circle";
    }
};

const formatearFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString("es-CO", {
        year: "numeric",
        month: "long",
        day: "numeric",
    });
};

const activeTab = ref("general");

const tabs = [
    { id: "general", name: "Información General", icon: "information-circle" },
    { id: "novedades", name: "Novedades Registradas", icon: "document-text" },
    { id: "estadisticas", name: "Estadísticas", icon: "chart-bar" },
];

const novedadesRecientes = computed(() => {
    return props.tipoNovedad.novedades?.slice(0, 5) || [];
});

const esHorasExtra = computed(() => props.tipoNovedad.categoria === "HE");
const esAusentismo = computed(
    () => props.tipoNovedad.categoria === "AUSENTISMO",
);
const esVacacion = computed(() => props.tipoNovedad.categoria === "VACACIONES");
const esBonificacion = computed(
    () => props.tipoNovedad.categoria === "BONIFICACION",
);
const esDescuento = computed(() => props.tipoNovedad.categoria === "DESCUENTO");
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-6">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">
                            Detalle del Tipo de Novedad
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Información completa del tipo de novedad
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <Link
                            href="/tipos-novedad"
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
                            :href="`/tipos-novedad/${tipoNovedad.id}/edit`"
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
            <!-- Tipo Info Card -->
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
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                        ></path>
                                    </svg>
                                </div>
                            </div>
                            <div>
                                <h2 class="text-xl font-semibold text-gray-900">
                                    {{ tipoNovedad.nombre_con_codigo }}
                                </h2>
                                <p class="text-sm text-gray-500">
                                    {{ estadisticas.categoria_texto }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span
                                :class="
                                    getCategoriaColor(tipoNovedad.categoria)
                                "
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                            >
                                {{ estadisticas.categoria_texto }}
                            </span>
                            <span
                                v-if="estadisticas.requiere_soporte"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"
                            >
                                <svg
                                    class="w-3 h-3 mr-1"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                    ></path>
                                </svg>
                                Requiere soporte
                            </span>
                            <span
                                v-if="estadisticas.descuenta_dias"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800"
                            >
                                <svg
                                    class="w-3 h-3 mr-1"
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
                                Descuenta días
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
                                        Información Básica
                                    </h3>
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Código:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{ tipoNovedad.codigo }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Nombre:
                                            </dt>
                                            <dd
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{ tipoNovedad.nombre }}
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Categoría:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        getCategoriaColor(
                                                            tipoNovedad.categoria,
                                                        )
                                                    "
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                >
                                                    {{
                                                        estadisticas.categoria_texto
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
                                        Características
                                    </h3>
                                    <dl class="mt-2 space-y-2">
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Requiere Soporte:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        estadisticas.requiere_soporte
                                                            ? 'text-green-600'
                                                            : 'text-gray-400'
                                                    "
                                                    class="text-sm font-medium"
                                                >
                                                    {{
                                                        estadisticas.requiere_soporte
                                                            ? "Sí"
                                                            : "No"
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Descuenta Días:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        estadisticas.descuenta_dias
                                                            ? 'text-orange-600'
                                                            : 'text-gray-400'
                                                    "
                                                    class="text-sm font-medium"
                                                >
                                                    {{
                                                        estadisticas.descuenta_dias
                                                            ? "Sí"
                                                            : "No"
                                                    }}
                                                </span>
                                            </dd>
                                        </div>
                                        <div class="flex justify-between">
                                            <dt class="text-sm text-gray-500">
                                                Calculable:
                                            </dt>
                                            <dd>
                                                <span
                                                    :class="
                                                        estadisticas.es_calculable
                                                            ? 'text-blue-600'
                                                            : 'text-gray-400'
                                                    "
                                                    class="text-sm font-medium"
                                                >
                                                    {{
                                                        estadisticas.es_calculable
                                                            ? "Sí"
                                                            : "No"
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
                                        Concepto Asociado
                                    </h3>
                                    <div
                                        v-if="tipoNovedad.concepto"
                                        class="mt-2"
                                    >
                                        <div class="bg-gray-50 rounded-lg p-4">
                                            <div
                                                class="flex items-center justify-between"
                                            >
                                                <div>
                                                    <div
                                                        class="text-sm font-medium text-gray-900"
                                                    >
                                                        {{
                                                            tipoNovedad.concepto
                                                                .nombre
                                                        }}
                                                    </div>
                                                    <div
                                                        class="text-xs text-gray-500"
                                                    >
                                                        {{
                                                            tipoNovedad.concepto
                                                                .codigo
                                                        }}
                                                    </div>
                                                </div>
                                                <div class="text-right">
                                                    <div
                                                        :class="
                                                            getNaturalezaColor(
                                                                tipoNovedad
                                                                    .concepto
                                                                    .naturaleza,
                                                            )
                                                        "
                                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                                    >
                                                        {{
                                                            tipoNovedad.concepto
                                                                .naturaleza_texto
                                                        }}
                                                    </div>
                                                    <div
                                                        class="text-xs text-gray-500 mt-1"
                                                    >
                                                        {{
                                                            tipoNovedad.concepto
                                                                .tipo
                                                        }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        v-else
                                        class="mt-2 text-sm text-gray-500 italic"
                                    >
                                        Sin concepto asociado
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Comportamiento por Categoría
                                    </h3>
                                    <div
                                        class="mt-2 bg-blue-50 border border-blue-200 rounded-md p-4"
                                    >
                                        <div class="text-sm text-blue-800">
                                            <div v-if="esHorasExtra">
                                                <p class="font-medium">
                                                    Horas Extra:
                                                </p>
                                                <ul
                                                    class="mt-1 list-disc list-inside text-xs"
                                                >
                                                    <li>
                                                        Se calcula
                                                        automáticamente según
                                                        cantidad y factor
                                                    </li>
                                                    <li>
                                                        No requiere concepto
                                                        obligatorio
                                                    </li>
                                                    <li>
                                                        No descuenta días
                                                        trabajados
                                                    </li>
                                                </ul>
                                            </div>
                                            <div v-else-if="esAusentismo">
                                                <p class="font-medium">
                                                    Ausentismo:
                                                </p>
                                                <ul
                                                    class="mt-1 list-disc list-inside text-xs"
                                                >
                                                    <li>
                                                        Requiere concepto de
                                                        deducción
                                                    </li>
                                                    <li>
                                                        Generalmente descuenta
                                                        días
                                                    </li>
                                                    <li>
                                                        Siempre requiere soporte
                                                        documental
                                                    </li>
                                                </ul>
                                            </div>
                                            <div v-else-if="esVacacion">
                                                <p class="font-medium">
                                                    Vacaciones:
                                                </p>
                                                <ul
                                                    class="mt-1 list-disc list-inside text-xs"
                                                >
                                                    <li>
                                                        Requiere concepto de
                                                        prestación
                                                    </li>
                                                    <li>
                                                        No descuenta días
                                                        trabajados
                                                    </li>
                                                    <li>
                                                        Requiere solicitud de
                                                        vacaciones
                                                    </li>
                                                </ul>
                                            </div>
                                            <div v-else-if="esBonificacion">
                                                <p class="font-medium">
                                                    Bonificación:
                                                </p>
                                                <ul
                                                    class="mt-1 list-disc list-inside text-xs"
                                                >
                                                    <li>
                                                        Requiere concepto de
                                                        devengado
                                                    </li>
                                                    <li>
                                                        No descuenta días
                                                        trabajados
                                                    </li>
                                                    <li>
                                                        Puede requerir soporte
                                                        según tipo
                                                    </li>
                                                </ul>
                                            </div>
                                            <div v-else-if="esDescuento">
                                                <p class="font-medium">
                                                    Descuento:
                                                </p>
                                                <ul
                                                    class="mt-1 list-disc list-inside text-xs"
                                                >
                                                    <li>
                                                        Requiere concepto de
                                                        deducción
                                                    </li>
                                                    <li>
                                                        Generalmente no
                                                        descuenta días
                                                    </li>
                                                    <li>
                                                        Puede requerir soporte
                                                        según descuento
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        Acciones
                                    </h3>
                                    <div class="mt-2 space-y-2">
                                        <button
                                            @click="eliminarTipoNovedad"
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
                                            Eliminar Tipo de Novedad
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Novedades Tab -->
                    <div v-if="activeTab === 'novedades'" class="space-y-6">
                        <div class="flex justify-between items-center">
                            <h3 class="text-lg font-medium text-gray-900">
                                Novedades Registradas
                            </h3>
                            <Link
                                href="/novedades/create"
                                class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700"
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
                                        d="M12 4v16m8-8H4"
                                    ></path>
                                </svg>
                                Nueva Novedad
                            </Link>
                        </div>

                        <div v-if="novedadesRecientes.length" class="space-y-4">
                            <div
                                v-for="novedad in novedadesRecientes"
                                :key="novedad.id"
                                class="bg-white border border-gray-200 rounded-lg p-4"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="flex-shrink-0">
                                            <div
                                                class="h-8 w-8 bg-gray-100 rounded-full flex items-center justify-center"
                                            >
                                                <svg
                                                    class="h-4 w-4 text-gray-600"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                                    ></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div>
                                            <div
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                Novedad #{{ novedad.id }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{
                                                    novedad.contrato?.empleado
                                                        ?.nombre_completo ||
                                                    "Empleado desconocido"
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span
                                            :class="
                                                getEstadoColor(novedad.estado)
                                            "
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{ novedad.estado }}
                                        </span>
                                        <div class="text-xs text-gray-500">
                                            {{
                                                formatearFecha(
                                                    novedad.created_at,
                                                )
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="text-center">
                                <Link
                                    href="/novedades?tipo_novedad_id={{ tipoNovedad.id }}"
                                    class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Ver todas las novedades
                                    <svg
                                        class="w-4 h-4 ml-2"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5l7 7-7 7"
                                        ></path>
                                    </svg>
                                </Link>
                            </div>
                        </div>

                        <div v-else class="text-center py-8">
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
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                ></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                Sin novedades registradas
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Este tipo de novedad no tiene registros aún.
                            </p>
                        </div>
                    </div>

                    <!-- Estadísticas Tab -->
                    <div v-if="activeTab === 'estadisticas'" class="space-y-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            Estadísticas del Tipo de Novedad
                        </h3>

                        <div
                            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"
                        >
                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <svg
                                                class="h-6 w-6 text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                                ></path>
                                            </svg>
                                        </div>
                                        <div class="ml-5 w-0 flex-1">
                                            <dl>
                                                <dt
                                                    class="text-sm font-medium text-gray-500 truncate"
                                                >
                                                    Total Novedades
                                                </dt>
                                                <dd
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{
                                                        estadisticas.novedades_registradas
                                                    }}
                                                </dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <svg
                                                class="h-6 w-6 text-yellow-400"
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
                                        </div>
                                        <div class="ml-5 w-0 flex-1">
                                            <dl>
                                                <dt
                                                    class="text-sm font-medium text-gray-500 truncate"
                                                >
                                                    Pendientes
                                                </dt>
                                                <dd
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{
                                                        estadisticas.novedades_pendientes
                                                    }}
                                                </dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <svg
                                                class="h-6 w-6 text-green-400"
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
                                        </div>
                                        <div class="ml-5 w-0 flex-1">
                                            <dl>
                                                <dt
                                                    class="text-sm font-medium text-gray-500 truncate"
                                                >
                                                    Aprobadas
                                                </dt>
                                                <dd
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{
                                                        estadisticas.novedades_aprobadas
                                                    }}
                                                </dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0">
                                            <svg
                                                class="h-6 w-6 text-red-400"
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
                                        </div>
                                        <div class="ml-5 w-0 flex-1">
                                            <dl>
                                                <dt
                                                    class="text-sm font-medium text-gray-500 truncate"
                                                >
                                                    Rechazadas
                                                </dt>
                                                <dd
                                                    class="text-lg font-medium text-gray-900"
                                                >
                                                    {{
                                                        estadisticas.novedades_rechazadas
                                                    }}
                                                </dd>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <h4
                                        class="text-sm font-medium text-gray-900 mb-2"
                                    >
                                        Propiedades
                                    </h4>
                                    <div class="space-y-2">
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500"
                                                >Tiene Concepto:</span
                                            >
                                            <span
                                                :class="
                                                    estadisticas.tiene_concepto_asociado
                                                        ? 'text-green-600'
                                                        : 'text-gray-400'
                                                "
                                                class="text-sm font-medium"
                                            >
                                                {{
                                                    estadisticas.tiene_concepto_asociado
                                                        ? "Sí"
                                                        : "No"
                                                }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500"
                                                >Calculable:</span
                                            >
                                            <span
                                                :class="
                                                    estadisticas.es_calculable
                                                        ? 'text-blue-600'
                                                        : 'text-gray-400'
                                                "
                                                class="text-sm font-medium"
                                            >
                                                {{
                                                    estadisticas.es_calculable
                                                        ? "Sí"
                                                        : "No"
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div
                                class="bg-white overflow-hidden shadow rounded-lg border border-gray-200"
                            >
                                <div class="p-5">
                                    <h4
                                        class="text-sm font-medium text-gray-900 mb-2"
                                    >
                                        Características
                                    </h4>
                                    <div class="space-y-2">
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500"
                                                >Requiere Soporte:</span
                                            >
                                            <span
                                                :class="
                                                    estadisticas.requiere_soporte
                                                        ? 'text-blue-600'
                                                        : 'text-gray-400'
                                                "
                                                class="text-sm font-medium"
                                            >
                                                {{
                                                    estadisticas.requiere_soporte
                                                        ? "Sí"
                                                        : "No"
                                                }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-sm text-gray-500"
                                                >Descuenta Días:</span
                                            >
                                            <span
                                                :class="
                                                    estadisticas.descuenta_dias
                                                        ? 'text-orange-600'
                                                        : 'text-gray-400'
                                                "
                                                class="text-sm font-medium"
                                            >
                                                {{
                                                    estadisticas.descuenta_dias
                                                        ? "Sí"
                                                        : "No"
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
