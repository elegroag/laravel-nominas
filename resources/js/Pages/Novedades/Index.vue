<script setup lang="ts">
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";

interface Novedad {
    id: number;
    contrato_id: number;
    tipo_novedad_id: number;
    periodo_nomina_id: number;
    fecha_inicio: string;
    fecha_fin?: string;
    cantidad?: number;
    valor?: number;
    observaciones?: string;
    estado: string;
    motivo_rechazo?: string;
    usuario_aprobacion_id?: number;
    fecha_aprobacion?: string;
    created_at: string;
    contrato?: {
        id: number;
        empleado?: {
            id: number;
            nombre_completo: string;
            documento: string;
        };
    };
    tipo_novedad?: {
        id: number;
        codigo: string;
        nombre: string;
        categoria: string;
        categoria_texto?: string;
    };
    periodo_nomina?: {
        id: number;
        nombre: string;
        fecha_inicio: string;
        fecha_fin: string;
    };
    usuario_aprobacion?: {
        id: number;
        nombre: string;
    };
}

interface Props {
    novedades: {
        data: Novedad[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from?: number;
            to?: number;
        };
    };
    filters: {
        search?: string;
        empleado_id?: string;
        tipo_novedad_id?: string;
        estado?: string;
        periodo_nomina_id?: string;
        fecha_inicio?: string;
        fecha_fin?: string;
    };
    empleados: Array<{
        id: number;
        nombre_completo: string;
        documento: string;
    }>;
    tiposNovedad: Array<{
        id: number;
        codigo: string;
        nombre: string;
        categoria: string;
        categoria_texto?: string;
    }>;
    periodosNomina: Array<{
        id: number;
        nombre: string;
        fecha_inicio: string;
        fecha_fin: string;
    }>;
    estadisticas: {
        total_novedades: number;
        pendientes: number;
        aprobadas: number;
        rechazadas: number;
        horas_extras: number;
        ausentismos: number;
        vacaciones: number;
        bonificaciones: number;
        descuentos: number;
        valor_total_pendientes: number;
        valor_total_aprobadas: number;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const empleadoId = ref(props.filters.empleado_id || "");
const tipoNovedadId = ref(props.filters.tipo_novedad_id || "");
const estado = ref(props.filters.estado || "");
const periodoNominaId = ref(props.filters.periodo_nomina_id || "");
const fechaInicio = ref(props.filters.fecha_inicio || "");
const fechaFin = ref(props.filters.fecha_fin || "");

const aplicarFiltros = () => {
    router.get(
        "/novedades",
        {
            search: search.value,
            empleado_id: empleadoId.value,
            tipo_novedad_id: tipoNovedadId.value,
            estado: estado.value,
            periodo_nomina_id: periodoNominaId.value,
            fecha_inicio: fechaInicio.value,
            fecha_fin: fechaFin.value,
        },
        { preserveState: true },
    );
};

const limpiarFiltros = () => {
    search.value = "";
    empleadoId.value = "";
    tipoNovedadId.value = "";
    estado.value = "";
    periodoNominaId.value = "";
    fechaInicio.value = "";
    fechaFin.value = "";
    aplicarFiltros();
};

const aprobarNovedad = (novedad: Novedad) => {
    if (confirm(`¿Está seguro de aprobar la novedad #${novedad.id}?`)) {
        router.post(
            `/novedades/${novedad.id}/aprobar`,
            {},
            {
                onSuccess: () => {
                    router.reload();
                },
            },
        );
    }
};

const rechazarNovedad = (novedad: Novedad) => {
    const motivo = prompt("Motivo del rechazo:");
    if (motivo) {
        router.post(
            `/novedades/${novedad.id}/rechazar`,
            { motivo },
            {
                onSuccess: () => {
                    router.reload();
                },
            },
        );
    }
};

const eliminarNovedad = (novedad: Novedad) => {
    if (confirm(`¿Está seguro de eliminar la novedad #${novedad.id}?`)) {
        router.delete(`/novedades/${novedad.id}`, {
            onSuccess: () => {
                router.reload();
            },
            onError: (errors) => {
                alert(errors.message || "Error al eliminar la novedad");
            },
        });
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

const formatearFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString("es-CO", {
        year: "numeric",
        month: "short",
        day: "numeric",
    });
};

const formatearMoneda = (valor: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
    }).format(valor);
};

const formatearDuracion = (novedad: Novedad) => {
    if (novedad.tipo_novedad?.categoria === "HE") {
        return `${novedad.cantidad} horas`;
    }

    if (novedad.fecha_inicio && novedad.fecha_fin) {
        const inicio = new Date(novedad.fecha_inicio);
        const fin = new Date(novedad.fecha_fin);
        const dias =
            Math.ceil(
                (fin.getTime() - inicio.getTime()) / (1000 * 60 * 60 * 24),
            ) + 1;
        return `${dias} días`;
    }

    return "1 día";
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
                            Novedades
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Gestión de novedades de empleados
                        </p>
                    </div>
                    <Link
                        href="/novedades/create"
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
                                d="M12 4v16m8-8H4"
                            ></path>
                        </svg>
                        Nueva Novedad
                    </Link>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white overflow-hidden shadow rounded-lg">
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
                                        {{ estadisticas.total_novedades }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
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
                                        {{ estadisticas.pendientes }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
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
                                        {{ estadisticas.aprobadas }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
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
                                        {{ estadisticas.rechazadas }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Statistics -->
            <div
                class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4 mt-6"
            >
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg
                                    class="h-5 w-5 text-blue-400"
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
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Horas Extra
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ estadisticas.horas_extras }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg
                                    class="h-5 w-5 text-red-400"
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
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Ausentismos
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ estadisticas.ausentismos }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg
                                    class="h-5 w-5 text-green-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                    ></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Vacaciones
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ estadisticas.vacaciones }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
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
                                        d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"
                                    ></path>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Bonificaciones
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ estadisticas.bonificaciones }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg
                                    class="h-5 w-5 text-orange-400"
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
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Descuentos
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{ estadisticas.descuentos }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg
                                    class="h-5 w-5 text-purple-400"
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
                            <div class="ml-3">
                                <dt
                                    class="text-xs font-medium text-gray-500 truncate"
                                >
                                    Valor Total
                                </dt>
                                <dd class="text-sm font-medium text-gray-900">
                                    {{
                                        formatearMoneda(
                                            estadisticas.valor_total_aprobadas,
                                        )
                                    }}
                                </dd>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white shadow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-4"
                >
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Buscar</label
                        >
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Empleado, observación..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @keyup.enter="aplicarFiltros"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Empleado</label
                        >
                        <select
                            v-model="empleadoId"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option
                                v-for="empleado in empleados"
                                :key="empleado.id"
                                :value="empleado.id"
                            >
                                {{ empleado.nombre_completo }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Tipo Novedad</label
                        >
                        <select
                            v-model="tipoNovedadId"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option
                                v-for="tipo in tiposNovedad"
                                :key="tipo.id"
                                :value="tipo.id"
                            >
                                {{ tipo.codigo }} - {{ tipo.nombre }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Estado</label
                        >
                        <select
                            v-model="estado"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option value="PENDIENTE">Pendiente</option>
                            <option value="APROBADO">Aprobado</option>
                            <option value="RECHAZADO">Rechazado</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Período</label
                        >
                        <select
                            v-model="periodoNominaId"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option
                                v-for="periodo in periodosNomina"
                                :key="periodo.id"
                                :value="periodo.id"
                            >
                                {{ periodo.nombre }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Fecha Inicio</label
                        >
                        <input
                            v-model="fechaInicio"
                            type="date"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Fecha Fin</label
                        >
                        <input
                            v-model="fechaFin"
                            type="date"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        />
                    </div>
                </div>

                <div class="mt-4 flex justify-between">
                    <button
                        @click="aplicarFiltros"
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
                                d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"
                            ></path>
                        </svg>
                        Aplicar Filtros
                    </button>

                    <button
                        @click="limpiarFiltros"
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
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            ></path>
                        </svg>
                        Limpiar Filtros
                    </button>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white shadow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    ID
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Empleado
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Tipo
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Período
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Duración
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Valor
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Estado
                                </th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr
                                v-for="novedad in novedades.data"
                                :key="novedad.id"
                                class="hover:bg-gray-50"
                            >
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"
                                >
                                    #{{ novedad.id }}
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                >
                                    <div class="font-medium">
                                        {{
                                            novedad.contrato?.empleado
                                                ?.nombre_completo ||
                                            "Empleado desconocido"
                                        }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{
                                            novedad.contrato?.empleado
                                                ?.documento
                                        }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div
                                        class="text-sm font-medium text-gray-900"
                                    >
                                        {{ novedad.tipo_novedad?.nombre }}
                                    </div>
                                    <div class="flex items-center mt-1">
                                        <span
                                            :class="
                                                getCategoriaColor(
                                                    novedad.tipo_novedad
                                                        ?.categoria || '',
                                                )
                                            "
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium"
                                        >
                                            {{
                                                novedad.tipo_novedad
                                                    ?.categoria_texto
                                            }}
                                        </span>
                                        <span
                                            class="ml-2 text-xs text-gray-500"
                                            >{{
                                                novedad.tipo_novedad?.codigo
                                            }}</span
                                        >
                                    </div>
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                >
                                    <div class="font-medium">
                                        {{ novedad.periodo_nomina?.nombre }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{
                                            formatearFecha(
                                                novedad.periodo_nomina
                                                    ?.fecha_inicio || "",
                                            )
                                        }}
                                    </div>
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                >
                                    <div class="font-medium">
                                        {{ formatearDuracion(novedad) }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{
                                            formatearFecha(novedad.fecha_inicio)
                                        }}
                                    </div>
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                >
                                    <div
                                        v-if="novedad.valor"
                                        class="font-medium"
                                    >
                                        {{ formatearMoneda(novedad.valor) }}
                                    </div>
                                    <div v-else class="text-gray-400 italic">
                                        Por calcular
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="getEstadoColor(novedad.estado)"
                                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                    >
                                        {{ novedad.estado }}
                                    </span>
                                    <div
                                        v-if="novedad.motivo_rechazo"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ novedad.motivo_rechazo }}
                                    </div>
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"
                                >
                                    <div class="flex justify-end space-x-2">
                                        <Link
                                            :href="`/novedades/${novedad.id}`"
                                            class="text-blue-600 hover:text-blue-900"
                                        >
                                            <svg
                                                class="w-4 h-4"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                ></path>
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                ></path>
                                            </svg>
                                        </Link>
                                        <Link
                                            :href="`/novedades/${novedad.id}/edit`"
                                            class="text-indigo-600 hover:text-indigo-900"
                                        >
                                            <svg
                                                class="w-4 h-4"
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
                                        </Link>
                                        <button
                                            v-if="
                                                novedad.estado === 'PENDIENTE'
                                            "
                                            @click="aprobarNovedad(novedad)"
                                            class="text-green-600 hover:text-green-900"
                                        >
                                            <svg
                                                class="w-4 h-4"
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
                                        </button>
                                        <button
                                            v-if="
                                                novedad.estado === 'PENDIENTE'
                                            "
                                            @click="rechazarNovedad(novedad)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            <svg
                                                class="w-4 h-4"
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
                                        </button>
                                        <button
                                            v-if="
                                                novedad.estado === 'PENDIENTE'
                                            "
                                            @click="eliminarNovedad(novedad)"
                                            class="text-gray-600 hover:text-gray-900"
                                        >
                                            <svg
                                                class="w-4 h-4"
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
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="mt-4">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Mostrando
                            <span class="font-medium">{{
                                novedades.meta.from || 0
                            }}</span>
                            a
                            <span class="font-medium">{{
                                novedades.meta.to || 0
                            }}</span>
                            de
                            <span class="font-medium">{{
                                novedades.meta.total
                            }}</span>
                            resultados
                        </div>
                        <div class="flex items-center space-x-2">
                            <Link
                                v-for="link in novedades.links"
                                :key="link.label"
                                :href="link.url || '#'"
                                :class="[
                                    'px-3 py-1 text-sm rounded-md',
                                    link.active
                                        ? 'bg-blue-600 text-white'
                                        : link.url
                                          ? 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50'
                                          : 'bg-gray-100 text-gray-400 cursor-not-allowed',
                                ]"
                                v-html="link.label"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
