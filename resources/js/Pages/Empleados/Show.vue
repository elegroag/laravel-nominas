<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";

interface Contrato {
    id: number;
    empresa: { id: number; razon_social: string };
    cargo: { id: number; nombre: string };
    centro_costo: { id: number; nombre: string };
    tipo_contrato: { id: number; nombre: string };
    fecha_ingreso: string;
    fecha_fin?: string;
    salario_base: number;
    tipo_salario: string;
    estado: string;
}

interface Banco {
    id: number;
    banco_codigo: string;
    tipo_cuenta: string;
    num_cuenta: string;
    principal: boolean;
    nombre_banco: string;
    tipo_cuenta_texto: string;
}

interface Usuario {
    id: number;
    email: string;
}

interface Empleado {
    id: number;
    tipo_doc: string;
    num_doc: string;
    primer_nombre: string;
    segundo_nombre?: string;
    primer_apellido: string;
    segundo_apellido?: string;
    fecha_nacimiento?: string;
    genero?: string;
    email?: string;
    telefono?: string;
    nombre_completo?: string;
    nombre_con_documento?: string;
    genero_texto?: string;
    edad?: number;
    contratos?: Contrato[];
    bancos?: Banco[];
    usuario?: Usuario;
}

interface Props {
    empleado: Empleado;
    estadisticas: {
        total_contratos: number;
        contrato_activo: Contrato | null;
        total_cuentas_bancarias: number;
        cuenta_principal: Banco | null;
        tiene_usuario: boolean;
        edad: number | null;
    };
}

const props = defineProps<Props>();

const tabActiva = ref("informacion");

const cambiarTab = (tab: string) => {
    tabActiva.value = tab;
};

const toggleEstado = () => {
    if (
        confirm(
            `¿Está seguro de cambiar el estado del empleado ${props.empleado.nombre_completo}?`,
        )
    ) {
        router.post(
            `/empleados/${props.empleado.id}/toggle-estado`,
            {},
            {
                onSuccess: () => {
                    router.reload();
                },
            },
        );
    }
};

const eliminarEmpleado = () => {
    if (
        confirm(
            `¿Está seguro de eliminar al empleado ${props.empleado.nombre_completo}? Esta acción no se puede deshacer.`,
        )
    ) {
        router.delete(`/empleados/${props.empleado.id}`, {
            onSuccess: () => {
                router.visit("/empleados");
            },
        });
    }
};

const formatearFecha = (fecha: string) => {
    return new Date(fecha).toLocaleDateString("es-CO", {
        year: "numeric",
        month: "long",
        day: "numeric",
    });
};

const formatearSalario = (salario: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(salario);
};

const calcularAntiguedad = (fechaIngreso: string) => {
    const inicio = new Date(fechaIngreso);
    const hoy = new Date();
    const diff = hoy.getTime() - inicio.getTime();
    const dias = Math.floor(diff / (1000 * 60 * 60 * 24));
    const años = Math.floor(dias / 365);
    const meses = Math.floor((dias % 365) / 30);
    return `${años} años, ${meses} meses`;
};

const getEstadoColor = (estado: string) => {
    switch (estado) {
        case "ACTIVO":
            return "bg-green-100 text-green-800";
        case "SUSPENDIDO":
            return "bg-yellow-100 text-yellow-800";
        case "RETIRADO":
            return "bg-red-100 text-red-800";
        default:
            return "bg-gray-100 text-gray-800";
    }
};

const getGeneroIcon = (genero?: string) => {
    switch (genero) {
        case "M":
            return "user";
        case "F":
            return "user";
        case "N":
            return "users";
        default:
            return "question-mark-circle";
    }
};

const getTipoSalarioColor = (tipo: string) => {
    return tipo === "INTEGRAL"
        ? "bg-purple-100 text-purple-800"
        : "bg-blue-100 text-blue-800";
};

const getIconPath = (iconName: string) => {
    const icons: Record<string, string> = {
        user: "M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z",
        users: "M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z",
        briefcase:
            "M21 13.255A13.18 13.18 0 0112 21c-4.47 0-8.268-2.943-9.543-7a13.18 13.18 0 019.543-7A13.18 13.18 0 0121 13.255z",
        "credit-card":
            "M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z",
        bank: "M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4",
        "question-mark-circle":
            "M8.228 9c.549-1.335 1.874-2.25 3.272-2.25 1.926 0 3.5 1.574 3.5 3.5 0 1.393-.811 2.595-1.988 3.158l-1.772.842c-.418.199-.774.414-1.047.637-.273.223-.418.414-.418.583v.19h-3v-.19c0-.811.369-1.543 1.107-2.206.738-.663 1.647-1.207 2.727-1.632.549-.199.964-.414-1.246.637-.282.223-.423.414-.423.583 0-.549-.451-1-1-1s-1 .451-1 1H7c0-1.657 1.343-3 3-3s3 1.343 3 3c0 .811-.369 1.543-1.107 2.206-.738.663-1.647-1.207 2.727-1.632-.549.199-.964.414-1.246.637-.282.223-.423.414-.423.583v.19h-3v-.19c0-.811.369-1.543 1.107-2.206.738-.663-1.647 1.207 2.727-1.632z",
    };
    return icons[iconName] || icons["question-mark-circle"];
};

const marcarComoPrincipal = (banco: any) => {
    router.post(
        `/bancos-empleado/${banco.id}/marcar-como-principal`,
        {},
        {
            onSuccess: () => {
                router.reload();
            },
        },
    );
};

const eliminarCuentaBancaria = (banco: any) => {
    if (confirm("¿Está seguro de eliminar esta cuenta bancaria?")) {
        router.delete(`/bancos-empleado/${banco.id}`, {
            onSuccess: () => {
                router.reload();
            },
        });
    }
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
                            Empleado
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Información detallada del empleado
                        </p>
                    </div>
                    <div class="flex space-x-3">
                        <Link
                            href="/empleados"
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
                            :href="`/empleados/${empleado.id}/edit`"
                            class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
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

        <!-- Main Content -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <!-- Employee Info Card -->
            <div class="bg-white shadow rounded-lg mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 h-12 w-12">
                                <div
                                    class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center"
                                >
                                    <svg
                                        class="h-8 w-8 text-blue-600"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    ></svg>
                                </div>
                            </div>
                            <div class="ml-4">
                                <h2 class="text-xl font-semibold text-gray-900">
                                    {{ empleado.nombre_completo }}
                                </h2>
                                <p class="text-sm text-gray-600">
                                    {{ empleado.nombre_con_documento }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"
                            >
                            </span>
                            <span
                                v-if="empleado.edad"
                                class="text-sm text-gray-600"
                            >
                                {{ empleado.edad }} años
                            </span>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <div
                        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6"
                    >
                        <div>
                            <h3 class="text-sm font-medium text-gray-500 mb-2">
                                Información Personal
                            </h3>
                            <div class="space-y-2">
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Documento:</span>
                                    {{ empleado.tipo_doc }}
                                    {{ empleado.num_doc }}
                                </div>
                                <div
                                    v-if="empleado.email"
                                    class="text-sm text-gray-900"
                                >
                                    <span class="font-medium">Email:</span>
                                    {{ empleado.email }}
                                </div>
                                <div
                                    v-if="empleado.telefono"
                                    class="text-sm text-gray-900"
                                >
                                    <span class="font-medium">Teléfono:</span>
                                    {{ empleado.telefono }}
                                </div>
                                <div
                                    v-if="empleado.fecha_nacimiento"
                                    class="text-sm text-gray-900"
                                >
                                    <span class="font-medium">Nacimiento:</span>
                                    {{
                                        formatearFecha(
                                            empleado.fecha_nacimiento,
                                        )
                                    }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500 mb-2">
                                Estado Laboral
                            </h3>
                            <div class="space-y-2">
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Contratos:</span>
                                    {{ estadisticas.total_contratos }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium"
                                        >Cuentas Bancarias:</span
                                    >
                                    {{ estadisticas.total_cuentas_bancarias }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Usuario:</span>
                                    {{
                                        estadisticas.tiene_usuario ? "Sí" : "No"
                                    }}
                                </div>
                                <div
                                    v-if="estadisticas.contrato_activo"
                                    class="text-sm text-gray-900"
                                >
                                    <span class="font-medium">Estado:</span>
                                    <span
                                        :class="
                                            getEstadoColor(
                                                estadisticas.contrato_activo
                                                    .estado,
                                            )
                                        "
                                    >
                                        {{
                                            estadisticas.contrato_activo.estado
                                        }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div v-if="estadisticas.contrato_activo">
                            <h3 class="text-sm font-medium text-gray-500 mb-2">
                                Empleo Actual
                            </h3>
                            <div class="space-y-2">
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Empresa:</span>
                                    {{
                                        estadisticas.contrato_activo.empresa
                                            .razon_social
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Cargo:</span>
                                    {{
                                        estadisticas.contrato_activo.cargo
                                            .nombre
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Salario:</span>
                                    {{
                                        formatearSalario(
                                            estadisticas.contrato_activo
                                                .salario_base,
                                        )
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Antigüedad:</span>
                                    {{
                                        calcularAntiguedad(
                                            estadisticas.contrato_activo
                                                .fecha_ingreso,
                                        )
                                    }}
                                </div>
                            </div>
                        </div>

                        <div v-if="estadisticas.cuenta_principal">
                            <h3 class="text-sm font-medium text-gray-500 mb-2">
                                Cuenta Principal
                            </h3>
                            <div class="space-y-2">
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Banco:</span>
                                    {{
                                        estadisticas.cuenta_principal
                                            .nombre_banco
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Tipo:</span>
                                    {{
                                        estadisticas.cuenta_principal
                                            .tipo_cuenta_texto
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Cuenta:</span>
                                    ****{{
                                        estadisticas.cuenta_principal.num_cuenta.slice(
                                            -4,
                                        )
                                    }}
                                </div>
                                <div class="text-sm text-gray-900">
                                    <span class="font-medium">Principal:</span>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800"
                                    >
                                        Sí
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white shadow rounded-lg">
                <div class="border-b border-gray-200">
                    <nav class="flex -mb-px">
                        <button
                            @click="cambiarTab('informacion')"
                            :class="[
                                'py-4 px-6 border-b-2 font-medium text-sm',
                                tabActiva === 'informacion'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                            ]"
                        >
                            Información General
                        </button>
                        <button
                            @click="cambiarTab('contratos')"
                            :class="[
                                'py-4 px-6 border-b-2 font-medium text-sm',
                                tabActiva === 'contratos'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                            ]"
                        >
                            Contratos
                        </button>
                        <button
                            @click="cambiarTab('cuentas')"
                            :class="[
                                'py-4 px-6 border-b-2 font-medium text-sm',
                                tabActiva === 'cuentas'
                                    ? 'border-blue-500 text-blue-600'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                            ]"
                        >
                            Cuentas Bancarias
                        </button>
                    </nav>
                </div>

                <!-- Tab Content -->
                <div class="p-6">
                    <!-- Información General Tab -->
                    <div v-if="tabActiva === 'informacion'" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-gray-50 rounded-lg p-4">
                                <h3
                                    class="text-lg font-medium text-gray-900 mb-4"
                                >
                                    Información Personal
                                </h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500"
                                            >Nombre Completo:</span
                                        >
                                        <span
                                            class="text-sm text-gray-900 font-medium"
                                            >{{
                                                empleado.nombre_completo
                                            }}</span
                                        >
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500"
                                            >Tipo Documento:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            empleado.tipo_doc
                                        }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500"
                                            >Número Documento:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            empleado.num_doc
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="empleado.fecha_nacimiento"
                                        class="flex justify-between"
                                    >
                                        <span class="text-sm text-gray-500"
                                            >Fecha Nacimiento:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            formatearFecha(
                                                empleado.fecha_nacimiento,
                                            )
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="empleado.edad"
                                        class="flex justify-between"
                                    >
                                        <span class="text-sm text-gray-500"
                                            >Edad:</span
                                        >
                                        <span class="text-sm text-gray-900"
                                            >{{ empleado.edad }} años</span
                                        >
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500"
                                            >Género:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            empleado.genero_texto
                                        }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50 rounded-lg p-4">
                                <h3
                                    class="text-lg font-medium text-gray-900 mb-4"
                                >
                                    Contacto
                                </h3>
                                <div class="space-y-3">
                                    <div
                                        v-if="empleado.email"
                                        class="flex justify-between"
                                    >
                                        <span class="text-sm text-gray-500"
                                            >Email:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            empleado.email
                                        }}</span>
                                    </div>
                                    <div
                                        v-if="empleado.telefono"
                                        class="flex justify-between"
                                    >
                                        <span class="text-sm text-gray-500"
                                            >Teléfono:</span
                                        >
                                        <span class="text-sm text-gray-900">{{
                                            empleado.telefono
                                        }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-sm text-gray-500"
                                            >Usuario Sistema:</span
                                        >
                                        <span class="text-sm text-gray-900">
                                            <span
                                                v-if="
                                                    estadisticas.tiene_usuario
                                                "
                                                class="text-green-600"
                                                >Activo</span
                                            >
                                            <span v-else class="text-gray-400"
                                                >No tiene</span
                                            >
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="estadisticas.contrato_activo"
                            class="bg-blue-50 rounded-lg p-4"
                        >
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Contrato Actual
                            </h3>
                            <div
                                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
                            >
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Empresa:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            estadisticas.contrato_activo.empresa
                                                .razon_social
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Cargo:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            estadisticas.contrato_activo.cargo
                                                .nombre
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Centro Costo:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            estadisticas.contrato_activo
                                                .centro_costo.nombre
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Tipo Contrato:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            estadisticas.contrato_activo
                                                .tipo_contrato.nombre
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Fecha Ingreso:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            formatearFecha(
                                                estadisticas.contrato_activo
                                                    .fecha_ingreso,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div
                                    v-if="
                                        estadisticas.contrato_activo.fecha_fin
                                    "
                                >
                                    <span class="text-sm text-gray-500"
                                        >Fecha Fin:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            formatearFecha(
                                                estadisticas.contrato_activo
                                                    .fecha_fin,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Salario:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        {{
                                            formatearSalario(
                                                estadisticas.contrato_activo
                                                    .salario_base,
                                            )
                                        }}
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Tipo Salario:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        <span
                                            :class="
                                                getTipoSalarioColor(
                                                    estadisticas.contrato_activo
                                                        .tipo_salario,
                                                )
                                            "
                                        >
                                            {{
                                                estadisticas.contrato_activo
                                                    .tipo_salario
                                            }}
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <span class="text-sm text-gray-500"
                                        >Estado:</span
                                    >
                                    <div
                                        class="text-sm text-gray-900 font-medium"
                                    >
                                        <span
                                            :class="
                                                getEstadoColor(
                                                    estadisticas.contrato_activo
                                                        .estado,
                                                )
                                            "
                                        >
                                            {{
                                                estadisticas.contrato_activo
                                                    .estado
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contratos Tab -->
                    <div v-if="tabActiva === 'contratos'" class="space-y-4">
                        <div
                            v-if="
                                empleado.contratos &&
                                empleado.contratos.length > 0
                            "
                        >
                            <div
                                class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg"
                            >
                                <table
                                    class="min-w-full divide-y divide-gray-300"
                                >
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Empresa
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Cargo
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Período
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Salario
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
                                    <tbody
                                        class="bg-white divide-y divide-gray-200"
                                    >
                                        <tr
                                            v-for="contrato in empleado.contratos"
                                            :key="contrato.id"
                                        >
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{
                                                    contrato.empresa
                                                        .razon_social
                                                }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{ contrato.cargo.nombre }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{
                                                    formatearFecha(
                                                        contrato.fecha_ingreso,
                                                    )
                                                }}
                                                <span v-if="contrato.fecha_fin">
                                                    -
                                                    {{
                                                        formatearFecha(
                                                            contrato.fecha_fin,
                                                        )
                                                    }}</span
                                                >
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{
                                                    formatearSalario(
                                                        contrato.salario_base,
                                                    )
                                                }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <span
                                                    :class="
                                                        getEstadoColor(
                                                            contrato.estado,
                                                        )
                                                    "
                                                >
                                                    {{ contrato.estado }}
                                                </span>
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"
                                            >
                                                <Link
                                                    :href="`/contratos/${contrato.id}`"
                                                    class="text-blue-600 hover:text-blue-900"
                                                >
                                                    Ver
                                                </Link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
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
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                ></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                Sin contratos
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Este empleado no tiene contratos registrados.
                            </p>
                        </div>
                    </div>

                    <!-- Cuentas Bancarias Tab -->
                    <div v-if="tabActiva === 'cuentas'" class="space-y-4">
                        <div
                            v-if="empleado.bancos && empleado.bancos.length > 0"
                        >
                            <div
                                class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg"
                            >
                                <table
                                    class="min-w-full divide-y divide-gray-300"
                                >
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Banco
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Tipo Cuenta
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Número Cuenta
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Principal
                                            </th>
                                            <th
                                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider"
                                            >
                                                Acciones
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody
                                        class="bg-white divide-y divide-gray-200"
                                    >
                                        <tr
                                            v-for="banco in empleado.bancos"
                                            :key="banco.id"
                                        >
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{ banco.nombre_banco }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                {{ banco.tipo_cuenta_texto }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"
                                            >
                                                ****{{
                                                    banco.num_cuenta.slice(-4)
                                                }}
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <span
                                                    v-if="banco.principal"
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"
                                                >
                                                    Principal
                                                </span>
                                                <span
                                                    v-else
                                                    class="text-gray-400"
                                                    >No</span
                                                >
                                            </td>
                                            <td
                                                class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"
                                            >
                                                <button
                                                    v-if="!banco.principal"
                                                    @click="
                                                        marcarComoPrincipal(
                                                            banco,
                                                        )
                                                    "
                                                    class="text-blue-600 hover:text-blue-900 mr-3"
                                                >
                                                    Marcar Principal
                                                </button>
                                                <button
                                                    @click="
                                                        eliminarCuentaBancaria(
                                                            banco,
                                                        )
                                                    "
                                                    class="text-red-600 hover:text-red-900"
                                                >
                                                    Eliminar
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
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
                                    d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                ></path>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">
                                Sin cuentas bancarias
                            </h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Este empleado no tiene cuentas bancarias
                                registradas.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="mt-6 flex justify-end space-x-3">
                <button
                    @click="eliminarEmpleado"
                    class="inline-flex items-center px-4 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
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
                    Eliminar Empleado
                </button>
            </div>
        </div>
    </div>
</template>
