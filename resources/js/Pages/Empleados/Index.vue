<script setup lang="ts">
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";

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
    tiene_contrato_activo?: boolean;
    tiene_email?: boolean;
    empresa_actual?: {
        id: number;
        razon_social: string;
    };
    cargo_actual?: {
        id: number;
        nombre: string;
    };
    contrato_activo?: {
        id: number;
        empresa: { id: number; razon_social: string };
        cargo: { id: number; nombre: string };
        centro_costo: { id: number; nombre: string };
        tipo_contrato: { id: number; nombre: string };
    };
    banco_principal?: {
        id: number;
        banco_codigo: string;
        tipo_cuenta: string;
        num_cuenta: string;
        nombre_banco: string;
        tipo_cuenta_texto: string;
    };
}

interface Props {
    empleados: {
        data: Empleado[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        meta: {
            current_page: number;
            last_page: number;
            per_page: number;
            total: number;
            from?: number | null;
            to?: number | null;
        };
    };
    filters: {
        search?: string;
        tipo_doc?: string;
        genero?: string;
        empresa_id?: string;
        cargo_id?: string;
        tiene_contrato?: string;
        con_email?: string;
    };
    empresas: Array<{ id: number; razon_social: string }>;
    cargos: Array<{ id: number; nombre: string }>;
}

const props = defineProps<Props>();

const search = ref(props.filters.search || "");
const tipoDoc = ref(props.filters.tipo_doc || "");
const genero = ref(props.filters.genero || "");
const empresaId = ref(props.filters.empresa_id || "");
const cargoId = ref(props.filters.cargo_id || "");
const tieneContrato = ref(props.filters.tiene_contrato || "");
const conEmail = ref(props.filters.con_email || "");

const aplicarFiltros = () => {
    router.get(
        "/empleados",
        {
            search: search.value,
            tipo_doc: tipoDoc.value,
            genero: genero.value,
            empresa_id: empresaId.value,
            cargo_id: cargoId.value,
            tiene_contrato: tieneContrato.value,
            con_email: conEmail.value,
        },
        { preserveState: true },
    );
};

const limpiarFiltros = () => {
    search.value = "";
    tipoDoc.value = "";
    genero.value = "";
    empresaId.value = "";
    cargoId.value = "";
    tieneContrato.value = "";
    conEmail.value = "";
    aplicarFiltros();
};

const toggleEstado = (empleado: Empleado) => {
    if (
        confirm(
            `¿Está seguro de cambiar el estado del empleado ${empleado.nombre_completo}?`,
        )
    ) {
        router.post(
            `/empleados/${empleado.id}/toggle-estado`,
            {},
            {
                onSuccess: () => {
                    router.reload();
                },
            },
        );
    }
};

const eliminarEmpleado = (empleado: Empleado) => {
    if (
        confirm(
            `¿Está seguro de eliminar al empleado ${empleado.nombre_completo}?`,
        )
    ) {
        router.delete(`/empleados/${empleado.id}`, {
            onSuccess: () => {
                router.reload();
            },
        });
    }
};

const getEstadoColor = (tieneContratoActivo: boolean) => {
    return tieneContratoActivo
        ? "bg-green-100 text-green-800"
        : "bg-gray-100 text-gray-800";
};

const getEstadoIcon = (tieneContratoActivo: boolean) => {
    return tieneContratoActivo ? "briefcase" : "user";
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

const formatearDocumento = (tipoDoc: string, numDoc: string) => {
    return `${tipoDoc} ${numDoc}`;
};

const getIconPath = (
    iconName: "user" | "briefcase" | "question-mark-circle",
) => {
    const icons = {
        user: "M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z",
        briefcase:
            "M21 13.255A13.18 13.18 0 0112 21c-4.47 0-8.268-2.943-9.543-7a13.18 13.18 0 019.543-7A13.18 13.18 0 0121 13.255z",
        "question-mark-circle":
            "M8.228 9c.549-1.335 1.874-2.25 3.272-2.25 1.926 0 3.5 1.574 3.5 3.5 0 1.393-.811 2.595-1.988 3.158l-1.772.842c-.418.199-.774.414-1.047.637-.273.223-.418.414-.418.583v.19h-3v-.19c0-.811.369-1.543 1.107-2.206.738-.663 1.647-1.207 2.727-1.632.549-.199.964-.414-1.246.637.282-.223.423-.414.423-.583 0-.549-.451-1-1-1s-1 .451-1 1H7c0-1.657 1.343-3 3-3s3 1.343 3 3c0 .811-.369 1.543-1.107 2.206-.738.663-1.647-1.207 2.727-1.632-.549.199-.964.414-1.246.637-.282.223.423-.414.423-.583v.19h-3v-.19c0-.811.369-1.543 1.107-2.206.738-.663 1.647-1.207 2.727-1.632z",
    };
    return icons[iconName] || icons["question-mark-circle"];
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
                            Empleados
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Gestión de empleados y su información personal
                        </p>
                    </div>
                    <Link
                        href="/empleados/create"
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
                        Nuevo Empleado
                    </Link>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white shadow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4"
                >
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Buscar</label
                        >
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Nombre, documento, email..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @keyup.enter="aplicarFiltros"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Tipo Documento</label
                        >
                        <select
                            v-model="tipoDoc"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option value="CC">Cédula</option>
                            <option value="CE">Cédula Extranjería</option>
                            <option value="TI">Tarjeta Identidad</option>
                            <option value="PP">Pasaporte</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Género</label
                        >
                        <select
                            v-model="genero"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option value="M">Masculino</option>
                            <option value="F">Femenino</option>
                            <option value="N">No Binario</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Empresa</label
                        >
                        <select
                            v-model="empresaId"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todas</option>
                            <option
                                v-for="empresa in props.empresas"
                                :key="empresa.id"
                                :value="empresa.id"
                            >
                                {{ empresa.razon_social }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Cargo</label
                        >
                        <select
                            v-model="cargoId"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option
                                v-for="cargo in props.cargos"
                                :key="cargo.id"
                                :value="cargo.id"
                            >
                                {{ cargo.nombre }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Contrato</label
                        >
                        <select
                            v-model="tieneContrato"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option value="con">Con contrato activo</option>
                            <option value="sin">Sin contrato activo</option>
                        </select>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Email</label
                        >
                        <select
                            v-model="conEmail"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            @change="aplicarFiltros"
                        >
                            <option value="">Todos</option>
                            <option value="si">Con email</option>
                            <option value="no">Sin email</option>
                        </select>
                    </div>

                    <div class="flex items-end space-x-2">
                        <button
                            @click="aplicarFiltros"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700"
                        >
                            Filtrar
                        </button>
                        <button
                            @click="limpiarFiltros"
                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400"
                        >
                            Limpiar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Results -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="bg-white shadow rounded-lg">
                <div class="overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Empleado
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Documento
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Contacto
                                </th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider"
                                >
                                    Empleo Actual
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
                                v-for="empleado in props.empleados.data"
                                :key="empleado.id"
                                class="hover:bg-gray-50"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <div
                                                class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center"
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
                                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                                    ></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="ml-4">
                                            <div
                                                class="text-sm font-medium text-gray-900"
                                            >
                                                {{ empleado.nombre_completo }}
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                {{
                                                    empleado.edad
                                                        ? `${empleado.edad} años`
                                                        : ""
                                                }}
                                                <span
                                                    v-if="
                                                        empleado.edad &&
                                                        empleado.genero
                                                    "
                                                >
                                                    •
                                                </span>
                                                <span v-if="empleado.genero">{{
                                                    empleado.genero_texto
                                                }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        {{
                                            formatearDocumento(
                                                empleado.tipo_doc,
                                                empleado.num_doc,
                                            )
                                        }}
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <div
                                            v-if="empleado.email"
                                            class="flex items-center"
                                        >
                                            <svg
                                                class="w-4 h-4 mr-1 text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                ></path>
                                            </svg>
                                            {{ empleado.email }}
                                        </div>
                                        <div
                                            v-if="empleado.telefono"
                                            class="flex items-center mt-1"
                                        >
                                            <svg
                                                class="w-4 h-4 mr-1 text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                                ></path>
                                            </svg>
                                            {{ empleado.telefono }}
                                        </div>
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div
                                        v-if="empleado.empresa_actual"
                                        class="text-sm text-gray-900"
                                    >
                                        <div class="font-medium">
                                            {{
                                                empleado.empresa_actual
                                                    .razon_social
                                            }}
                                        </div>
                                        <div class="text-gray-500">
                                            {{ empleado.cargo_actual?.nombre }}
                                        </div>
                                    </div>
                                    <div v-else class="text-sm text-gray-500">
                                        Sin empleo actual
                                    </div>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            getEstadoColor(
                                                empleado.tiene_contrato_activo ||
                                                    false,
                                            ),
                                        ]"
                                    >
                                        <svg
                                            class="w-4 h-4 mr-1"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                :d="
                                                    getIconPath(
                                                        getEstadoIcon(
                                                            empleado.tiene_contrato_activo ||
                                                                false,
                                                        ),
                                                    )
                                                "
                                            ></path>
                                        </svg>
                                        {{
                                            empleado.tiene_contrato_activo
                                                ? "Activo"
                                                : "Inactivo"
                                        }}
                                    </span>
                                </td>

                                <td
                                    class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"
                                >
                                    <div
                                        class="flex items-center justify-end space-x-2"
                                    >
                                        <Link
                                            :href="`/empleados/${empleado.id}`"
                                            class="text-blue-600 hover:text-blue-900"
                                        >
                                            <svg
                                                class="w-5 h-5"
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
                                            :href="`/empleados/${empleado.id}/edit`"
                                            class="text-indigo-600 hover:text-indigo-900"
                                        >
                                            <svg
                                                class="w-5 h-5"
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
                                            @click="eliminarEmpleado(empleado)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            <svg
                                                class="w-5 h-5"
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
                <div
                    class="bg-white px-4 py-3 flex items-center justify-between border-t border-gray-200 sm:px-6"
                >
                    <div class="flex-1 flex justify-between sm:hidden">
                        <Link
                            :href="props.empleados.links[0]?.url || '#'"
                            class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                        >
                            Previous
                        </Link>
                        <Link
                            :href="
                                props.empleados.links[
                                    props.empleados.links.length - 1
                                ]?.url || '#'
                            "
                            class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                        >
                            Next
                        </Link>
                    </div>
                    <div
                        class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between"
                    >
                        <div>
                            <p class="text-sm text-gray-700">
                                Mostrando
                                <span class="font-medium">{{
                                    props.empleados.meta?.from || 0
                                }}</span>
                                a
                                <span class="font-medium">{{
                                    props.empleados.meta?.to || 0
                                }}</span>
                                de
                                <span class="font-medium">{{
                                    props.empleados.meta?.total || 0
                                }}</span>
                                resultados
                            </p>
                        </div>
                        <div>
                            <nav
                                class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px"
                            >
                                <Link
                                    v-for="(link, index) in props.empleados
                                        .links"
                                    :key="index"
                                    :href="link.url || '#'"
                                    :class="[
                                        'relative inline-flex items-center px-4 py-2 border text-sm font-medium',
                                        link.active
                                            ? 'z-10 bg-blue-50 border-blue-500 text-blue-600'
                                            : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50',
                                    ]"
                                    v-html="link.label"
                                />
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
