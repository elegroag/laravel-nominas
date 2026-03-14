<script setup lang="ts">
import { ref, computed, watch } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";

interface Empleado {
    id: number;
    primer_nombre: string;
    segundo_nombre?: string;
    primer_apellido: string;
    segundo_apellido?: string;
    nombre_completo: string;
    num_doc: string;
}

interface Props {
    empleados: Empleado[];
    bancosDisponibles: Record<string, string>;
}

const props = defineProps<Props>();

const form = useForm({
    empleado_id: "",
    banco_codigo: "",
    tipo_cuenta: "AHORROS",
    num_cuenta: "",
    principal: false,
});

const submit = () => {
    form.post("/bancos-empleado", {
        onSuccess: () => {
            router.visit("/bancos-empleado");
        },
        onError: (errors) => {
            console.error("Errores de validación:", errors);
        },
    });
};

const cancelar = () => {
    router.visit("/bancos-empleado");
};

const haCambiado = () => {
    return form.isDirty;
};

const validarNumeroCuenta = () => {
    // Eliminar caracteres no numéricos excepto espacios y guiones
    form.num_cuenta = form.num_cuenta.replace(/[^0-9\s-]/g, "").toUpperCase();
};

const empleadoSeleccionado = computed(() => {
    return props.empleados.find((e) => e.id === parseInt(form.empleado_id));
});

const bancoSeleccionado = computed(() => {
    return props.bancosDisponibles[form.banco_codigo] || "Banco desconocido";
});

const getDescripcionAutomatica = () => {
    if (empleadoSeleccionado.value && form.banco_codigo) {
        return `Cuenta ${form.tipo_cuenta} de ${empleadoSeleccionado.value.nombre_completo} en ${bancoSeleccionado.value}`;
    }
    return "";
};

const getTipoCuentaColor = (tipo: string) => {
    return tipo === "AHORROS"
        ? "bg-green-100 text-green-800"
        : "bg-blue-100 text-blue-800";
};

const getIconPath = (iconName: string) => {
    const icons: Record<string, string> = {
        "credit-card":
            "M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z",
        bank: "M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4",
        user: "M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z",
        star: "M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z",
    };
    return icons[iconName] || icons["credit-card"];
};

// Watch para mostrar advertencia de cambios
const showWarning = ref(false);

watch(
    form,
    () => {
        showWarning.value = haCambiado();
    },
    { deep: true },
);
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <div class="bg-white shadow-sm border-b">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center py-6">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">
                            Nueva Cuenta Bancaria
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Registre una nueva cuenta bancaria para un empleado
                        </p>
                    </div>
                    <Link
                        href="/bancos-empleado"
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

        <!-- Main Content -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Información de la Cuenta -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            Información de la Cuenta
                        </h3>
                    </div>
                    <div class="p-6">
                        <div
                            class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"
                        >
                            <!-- Empleado -->
                            <div>
                                <label
                                    for="empleado_id"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Empleado <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="empleado_id"
                                    v-model="form.empleado_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                >
                                    <option value="">Seleccione...</option>
                                    <option
                                        v-for="empleado in props.empleados"
                                        :key="empleado.id"
                                        :value="empleado.id"
                                    >
                                        {{ empleado.nombre_completo }} ({{
                                            empleado.num_doc
                                        }})
                                    </option>
                                </select>
                            </div>

                            <!-- Banco -->
                            <div>
                                <label
                                    for="banco_codigo"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Banco <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="banco_codigo"
                                    v-model="form.banco_codigo"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                >
                                    <option value="">Seleccione...</option>
                                    <option
                                        v-for="(
                                            nombre, codigo
                                        ) in props.bancosDisponibles"
                                        :key="codigo"
                                        :value="codigo"
                                    >
                                        {{ nombre }}
                                    </option>
                                </select>
                            </div>

                            <!-- Tipo de Cuenta -->
                            <div>
                                <label
                                    for="tipo_cuenta"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Tipo de Cuenta
                                    <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="tipo_cuenta"
                                    v-model="form.tipo_cuenta"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                >
                                    <option value="AHORROS">Ahorros</option>
                                    <option value="CORRIENTE">Corriente</option>
                                </select>
                            </div>

                            <!-- Número de Cuenta -->
                            <div>
                                <label
                                    for="num_cuenta"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Número de Cuenta
                                    <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="num_cuenta"
                                    v-model="form.num_cuenta"
                                    type="text"
                                    placeholder="Ej: 12345678901234567890"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    @blur="validarNumeroCuenta"
                                    required
                                />
                                <p class="mt-1 text-sm text-gray-500">
                                    Solo números, espacios y guiones permitidos
                                </p>
                            </div>

                            <!-- Cuenta Principal -->
                            <div class="flex items-center">
                                <input
                                    id="principal"
                                    v-model="form.principal"
                                    type="checkbox"
                                    class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                />
                                <label
                                    for="principal"
                                    class="ml-2 block text-sm text-gray-700"
                                >
                                    Marcar como cuenta principal
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vista Previa -->
                <div
                    v-if="
                        empleadoSeleccionado &&
                        form.banco_codigo &&
                        form.num_cuenta
                    "
                    class="bg-white shadow rounded-lg"
                >
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            Vista Previa
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h4
                                    class="text-sm font-medium text-gray-500 mb-2"
                                >
                                    Información del Empleado
                                </h4>
                                <div class="space-y-2">
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium"
                                            >Empleado:</span
                                        >
                                        {{
                                            empleadoSeleccionado.nombre_completo
                                        }}
                                    </div>
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium"
                                            >Documento:</span
                                        >
                                        {{ empleadoSeleccionado.num_doc }}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <h4
                                    class="text-sm font-medium text-gray-500 mb-2"
                                >
                                    Información de la Cuenta
                                </h4>
                                <div class="space-y-2">
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium">Banco:</span>
                                        {{ bancoSeleccionado }}
                                    </div>
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium"
                                            >Tipo Cuenta:</span
                                        >
                                        <span
                                            :class="
                                                getTipoCuentaColor(
                                                    form.tipo_cuenta,
                                                )
                                            "
                                        >
                                            {{
                                                form.tipo_cuenta === "AHORROS"
                                                    ? "Ahorros"
                                                    : "Corriente"
                                            }}
                                        </span>
                                    </div>
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium">Número:</span>
                                        {{ form.num_cuenta }}
                                    </div>
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium"
                                            >Principal:</span
                                        >
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                                            :class="
                                                form.principal
                                                    ? 'bg-yellow-100 text-yellow-800'
                                                    : 'bg-gray-100 text-gray-800'
                                            "
                                        >
                                            {{ form.principal ? "Sí" : "No" }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 p-3 bg-blue-50 rounded-md">
                            <div class="text-sm text-blue-800">
                                <span class="font-medium">Descripción:</span>
                                {{ getDescripcionAutomatica() }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información Adicional -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">
                            Información Adicional
                        </h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="bg-yellow-50 rounded-lg p-4">
                                <h4
                                    class="text-sm font-medium text-yellow-900 mb-2"
                                >
                                    Cuentas Principales
                                </h4>
                                <div class="text-sm text-yellow-800">
                                    <p class="mb-2">
                                        Una cuenta principal es la cuenta
                                        bancaria principal que se usará para:
                                    </p>
                                    <ul class="list-disc list-inside space-y-1">
                                        <li>Pagos de nómina por defecto</li>
                                        <li>Transferencias automáticas</li>
                                        <li>Débitos automáticos</li>
                                        <li>Referencias de pago</li>
                                    </ul>
                                    <p class="mt-2 text-xs text-yellow-700">
                                        Cada empleado solo puede tener una
                                        cuenta principal. Si marca esta opción
                                        como "Sí", se desmarcará automáticamente
                                        cualquier otra cuenta principal del
                                        mismo empleado.
                                    </p>
                                </div>
                            </div>

                            <div class="bg-blue-50 rounded-lg p-4">
                                <h4
                                    class="text-sm font-medium text-blue-900 mb-2"
                                >
                                    Tipos de Cuenta
                                </h4>
                                <div class="text-sm text-blue-800">
                                    <div class="mb-3">
                                        <span class="font-medium"
                                            >Cuenta de Ahorros:</span
                                        >
                                        <p class="text-xs mt-1">
                                            Cuenta diseñada para guardar dinero
                                            con intereses. Generalmente tiene
                                            límites de transacciones mensuales.
                                        </p>
                                    </div>
                                    <div>
                                        <span class="font-medium"
                                            >Cuenta Corriente:</span
                                        >
                                        <p class="text-xs mt-1">
                                            Cuenta para transacciones diarias
                                            con cheques y tarjetas de débito.
                                            Ideal para pagos de nómina
                                            frecuentes.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Advertencia de Cambios -->
                <div
                    v-if="showWarning"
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
                            <h3 class="text-sm font-medium text-yellow-800">
                                Cambios sin guardar
                            </h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                Ha realizado cambios en los datos de la cuenta
                                bancaria. Asegúrese de guardar los cambios antes
                                de salir.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones -->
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
                        :disabled="form.processing || !haCambiado()"
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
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
                                d="M8 7H5a2 2 0 00-2 2v11a2 2 0 002 2h14a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                            ></path>
                        </svg>
                        {{ form.processing ? "Guardando..." : "Crear Cuenta" }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
