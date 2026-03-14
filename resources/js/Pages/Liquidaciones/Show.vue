<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import ConfirmationModal from "@/Components/ConfirmationModal.vue";

interface Props {
    liquidacion: any;
    estadisticas: any;
}

const props = defineProps<Props>();

// Estado
const showDeleteModal = ref(false);
const showCalculateModal = ref(false);
const showApproveModal = ref(false);
const showCloseModal = ref(false);

// Estados de liquidación
const estados = [
    { value: "PRE", label: "Pre-liquidación", color: "yellow" },
    { value: "REVISION", label: "En revisión", color: "blue" },
    { value: "APROBADO", label: "Aprobado", color: "green" },
    { value: "CERRADO", label: "Cerrado", color: "gray" },
];

// Computed
const getEstadoColor = (estado: string) => {
    const estadoInfo = estados.find((e) => e.value === estado);
    return estadoInfo ? estadoInfo.color : "gray";
};

const getEstadoLabel = (estado: string) => {
    const estadoInfo = estados.find((e) => e.value === estado);
    return estadoInfo ? estadoInfo.label : estado;
};

const getTipoLabel = (tipo: string) => {
    const tipos = {
        ORDINARIA: "Ordinaria",
        COMPLEMENTARIA: "Complementaria",
        RETROACTIVA: "Retroactiva",
    };
    return tipos[tipo] || tipo;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
    }).format(amount);
};

const formatDate = (date: string) => {
    return new Date(date).toLocaleDateString("es-CO", {
        year: "numeric",
        month: "long",
        day: "numeric",
    });
};

// Permisos
const canEdit = computed(() => props.liquidacion.estado === "PRE");
const canDelete = computed(() => props.liquidacion.estado === "PRE");
const canCalculate = computed(() => props.liquidacion.estado === "PRE");
const canPassToRevision = computed(() => props.liquidacion.estado === "PRE");
const canApprove = computed(() => props.liquidacion.estado === "REVISION");
const canClose = computed(() => props.liquidacion.estado === "APROBADO");

// Métodos
const calcularLiquidacion = () => {
    router.post(
        `/liquidaciones/${props.liquidacion.id}/calcular`,
        {},
        {
            onSuccess: () => {
                showCalculateModal.value = false;
                router.reload();
            },
        },
    );
};

const pasarARevision = () => {
    router.post(
        `/liquidaciones/${props.liquidacion.id}/pasar-a-revision`,
        {},
        {
            onSuccess: () => {
                router.reload();
            },
        },
    );
};

const aprobarLiquidacion = () => {
    router.post(
        `/liquidaciones/${props.liquidacion.id}/aprobar`,
        {
            aprobador_id: 1, // Debería venir del auth user
        },
        {
            onSuccess: () => {
                showApproveModal.value = false;
                router.reload();
            },
        },
    );
};

const cerrarLiquidacion = () => {
    router.post(
        `/liquidaciones/${props.liquidacion.id}/cerrar`,
        {},
        {
            onSuccess: () => {
                showCloseModal.value = false;
                router.reload();
            },
        },
    );
};

const exportarLiquidacion = (format: string) => {
    router.get(
        `/liquidaciones/${props.liquidacion.id}/exportar?format=${format}`,
    );
};
</script>

<template>
    <Layout>
        <div class="px-4 sm:px-6 lg:px-8">
            <!-- Header -->
            <div class="sm:flex sm:items-center">
                <div class="sm:flex-auto">
                    <Link
                        :href="route('liquidaciones.index')"
                        class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                    >
                        <ArrowLeftIcon class="h-4 w-4 mr-2" />
                        Volver a Liquidaciones
                    </Link>
                    <h1 class="text-2xl font-semibold text-gray-900">
                        Detalles de Liquidación
                    </h1>
                    <p class="mt-2 text-sm text-gray-700">
                        Información completa de la liquidación de nómina
                    </p>
                </div>
                <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                    <div class="flex gap-2">
                        <!-- Editar -->
                        <Link
                            v-if="canEdit"
                            :href="route('liquidaciones.edit', liquidacion.id)"
                            class="inline-flex items-center justify-center rounded-md bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                        >
                            <PencilIcon class="h-4 w-4 mr-2" />
                            Editar
                        </Link>

                        <!-- Calcular -->
                        <button
                            v-if="canCalculate"
                            @click="showCalculateModal = true"
                            class="inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600"
                        >
                            <CalculatorIcon class="h-4 w-4 mr-2" />
                            Calcular
                        </button>

                        <!-- Pasar a revisión -->
                        <button
                            v-if="canPassToRevision"
                            @click="pasarARevision"
                            class="inline-flex items-center justify-center rounded-md bg-yellow-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-yellow-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-yellow-600"
                        >
                            <CheckCircleIcon class="h-4 w-4 mr-2" />
                            Pasar a Revisión
                        </button>

                        <!-- Aprobar -->
                        <button
                            v-if="canApprove"
                            @click="showApproveModal = true"
                            class="inline-flex items-center justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-green-600"
                        >
                            <CheckCircleIcon class="h-4 w-4 mr-2" />
                            Aprobar
                        </button>

                        <!-- Cerrar -->
                        <button
                            v-if="canClose"
                            @click="showCloseModal = true"
                            class="inline-flex items-center justify-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-600"
                        >
                            <LockClosedIcon class="h-4 w-4 mr-2" />
                            Cerrar
                        </button>

                        <!-- Exportar -->
                        <div class="relative">
                            <button
                                class="inline-flex items-center justify-center rounded-md bg-purple-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-purple-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-purple-600"
                            >
                                <DocumentArrowDownIcon class="h-4 w-4 mr-2" />
                                Exportar
                            </button>
                            <div
                                class="absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 hidden"
                            >
                                <div class="py-1">
                                    <button
                                        @click="exportarLiquidacion('excel')"
                                        class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 w-full text-left"
                                    >
                                        Exportar Excel
                                    </button>
                                    <button
                                        @click="exportarLiquidacion('pdf')"
                                        class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 w-full text-left"
                                    >
                                        Exportar PDF
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Información General -->
            <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Información Básica -->
                <div class="lg:col-span-2">
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">
                                Información General
                            </h3>

                            <dl
                                class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2"
                            >
                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500 flex items-center"
                                    >
                                        <BuildingOfficeIcon
                                            class="h-4 w-4 mr-2"
                                        />
                                        Empresa
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ liquidacion.empresa?.razon_social }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500 flex items-center"
                                    >
                                        <CalendarIcon class="h-4 w-4 mr-2" />
                                        Período
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ liquidacion.periodo?.descripcion }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Tipo
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ getTipoLabel(liquidacion.tipo) }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Estado
                                    </dt>
                                    <dd class="mt-1">
                                        <span
                                            :class="`inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-${getEstadoColor(liquidacion.estado)}-50 text-${getEstadoColor(liquidacion.estado)}-700 ring-${getEstadoColor(liquidacion.estado)}-600/20`"
                                        >
                                            {{
                                                getEstadoLabel(
                                                    liquidacion.estado,
                                                )
                                            }}
                                        </span>
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Fecha Creación
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ formatDate(liquidacion.created_at) }}
                                    </dd>
                                </div>

                                <div v-if="liquidacion.fecha_aprobacion">
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Fecha Aprobación
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{
                                            formatDate(
                                                liquidacion.fecha_aprobacion,
                                            )
                                        }}
                                    </dd>
                                </div>

                                <div v-if="liquidacion.aprobador">
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Aprobado por
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ liquidacion.aprobador?.name }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div>
                    <div class="bg-white shadow rounded-lg">
                        <div class="px-4 py-5 sm:p-6">
                            <h3
                                class="text-lg font-medium text-gray-900 mb-4 flex items-center"
                            >
                                <ChartBarIcon class="h-5 w-5 mr-2" />
                                Estadísticas
                            </h3>

                            <dl class="space-y-4">
                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500 flex items-center"
                                    >
                                        <UserGroupIcon class="h-4 w-4 mr-2" />
                                        Total Empleados
                                    </dt>
                                    <dd
                                        class="mt-1 text-2xl font-semibold text-gray-900"
                                    >
                                        {{ estadisticas.total_empleados }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500 flex items-center"
                                    >
                                        <CurrencyDollarIcon
                                            class="h-4 w-4 mr-2"
                                        />
                                        Total Devengado
                                    </dt>
                                    <dd
                                        class="mt-1 text-lg font-semibold text-green-600"
                                    >
                                        {{
                                            formatCurrency(
                                                estadisticas.total_devengado,
                                            )
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Total Deducciones
                                    </dt>
                                    <dd
                                        class="mt-1 text-lg font-semibold text-red-600"
                                    >
                                        {{
                                            formatCurrency(
                                                estadisticas.total_deduccion,
                                            )
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Total Neto
                                    </dt>
                                    <dd
                                        class="mt-1 text-xl font-bold text-blue-600"
                                    >
                                        {{
                                            formatCurrency(
                                                estadisticas.total_neto,
                                            )
                                        }}
                                    </dd>
                                </div>

                                <div>
                                    <dt
                                        class="text-sm font-medium text-gray-500"
                                    >
                                        Promedio Neto
                                    </dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{
                                            formatCurrency(
                                                estadisticas.promedio_neto,
                                            )
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empleados Liquidados -->
            <div class="mt-8">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Empleados Liquidados
                        </h3>

                        <div
                            class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg"
                        >
                            <table class="min-w-full divide-y divide-gray-300">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            scope="col"
                                            class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6"
                                        >
                                            Empleado
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Días Trabajados
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Salario Base
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Devengado
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Deducción
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Neto a Pagar
                                        </th>
                                        <th
                                            scope="col"
                                            class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                        >
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody
                                    class="divide-y divide-gray-200 bg-white"
                                >
                                    <tr
                                        v-for="le in liquidacion.liquidaciones_empleado"
                                        :key="le.id"
                                    >
                                        <td
                                            class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6"
                                        >
                                            {{
                                                le.contrato?.empleado
                                                    ?.nombre_completo
                                            }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                        >
                                            {{ le.dias_trabajados }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                        >
                                            {{
                                                formatCurrency(le.salario_base)
                                            }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                        >
                                            {{
                                                formatCurrency(
                                                    le.total_devengado,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                        >
                                            {{
                                                formatCurrency(
                                                    le.total_deduccion,
                                                )
                                            }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900"
                                        >
                                            {{ formatCurrency(le.neto_pagar) }}
                                        </td>
                                        <td
                                            class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                        >
                                            <button
                                                @click="
                                                    verDetallesEmpleado(
                                                        le.contrato?.empleado
                                                            ?.id,
                                                    )
                                                "
                                                class="text-indigo-600 hover:text-indigo-900"
                                            >
                                                Ver Detalles
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de Cálculo -->
        <TransitionRoot as="template" :show="showCalculateModal">
            <Dialog class="relative z-10" @close="showCalculateModal = false">
                <TransitionChild
                    as="template"
                    enter="ease-out duration-300"
                    enter-from="opacity-0"
                    enter-to="opacity-100"
                    leave="ease-in duration-200"
                    leave-from="opacity-100"
                    leave-to="opacity-0"
                >
                    <div
                        class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
                    />
                </TransitionChild>

                <div class="fixed inset-0 z-10 overflow-y-auto">
                    <div
                        class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0"
                    >
                        <TransitionChild
                            as="template"
                            enter="ease-out duration-300"
                            enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            enter-to="opacity-100 translate-y-0 sm:scale-100"
                            leave="ease-in duration-200"
                            leave-from="opacity-100 translate-y-0 sm:scale-100"
                            leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        >
                            <DialogPanel
                                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg"
                            >
                                <div
                                    class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4"
                                >
                                    <div class="sm:flex sm:items-start">
                                        <div
                                            class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left"
                                        >
                                            <DialogTitle
                                                as="h3"
                                                class="text-lg font-semibold leading-6 text-gray-900"
                                            >
                                                Calcular Liquidación
                                            </DialogTitle>
                                            <div class="mt-2">
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    ¿Está seguro que desea
                                                    calcular esta liquidación?
                                                    Se procesarán todos los
                                                    conceptos para cada
                                                    empleado.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex w-full justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 sm:ml-3 sm:w-auto"
                                        @click="calcularLiquidacion"
                                    >
                                        Calcular
                                    </button>
                                    <button
                                        type="button"
                                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto"
                                        @click="showCalculateModal = false"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </DialogPanel>
                        </TransitionChild>
                    </div>
                </div>
            </Dialog>
        </TransitionRoot>

        <!-- Modal de Aprobación -->
        <TransitionRoot as="template" :show="showApproveModal">
            <Dialog class="relative z-10" @close="showApproveModal = false">
                <TransitionChild
                    as="template"
                    enter="ease-out duration-300"
                    enter-from="opacity-0"
                    enter-to="opacity-100"
                    leave="ease-in duration-200"
                    leave-from="opacity-100"
                    leave-to="opacity-0"
                >
                    <div
                        class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
                    />
                </TransitionChild>

                <div class="fixed inset-0 z-10 overflow-y-auto">
                    <div
                        class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0"
                    >
                        <TransitionChild
                            as="template"
                            enter="ease-out duration-300"
                            enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            enter-to="opacity-100 translate-y-0 sm:scale-100"
                            leave="ease-in duration-200"
                            leave-from="opacity-100 translate-y-0 sm:scale-100"
                            leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        >
                            <DialogPanel
                                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg"
                            >
                                <div
                                    class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4"
                                >
                                    <div class="sm:flex sm:items-start">
                                        <div
                                            class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left"
                                        >
                                            <DialogTitle
                                                as="h3"
                                                class="text-lg font-semibold leading-6 text-gray-900"
                                            >
                                                Aprobar Liquidación
                                            </DialogTitle>
                                            <div class="mt-2">
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    ¿Está seguro que desea
                                                    aprobar esta liquidación?
                                                    Una vez aprobada, no se
                                                    podrán realizar
                                                    modificaciones.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex w-full justify-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 sm:ml-3 sm:w-auto"
                                        @click="aprobarLiquidacion"
                                    >
                                        Aprobar
                                    </button>
                                    <button
                                        type="button"
                                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto"
                                        @click="showApproveModal = false"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </DialogPanel>
                        </TransitionChild>
                    </div>
                </div>
            </Dialog>
        </TransitionRoot>

        <!-- Modal de Cierre -->
        <TransitionRoot as="template" :show="showCloseModal">
            <Dialog class="relative z-10" @close="showCloseModal = false">
                <TransitionChild
                    as="template"
                    enter="ease-out duration-300"
                    enter-from="opacity-0"
                    enter-to="opacity-100"
                    leave="ease-in duration-200"
                    leave-from="opacity-100"
                    leave-to="opacity-0"
                >
                    <div
                        class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
                    />
                </TransitionChild>

                <div class="fixed inset-0 z-10 overflow-y-auto">
                    <div
                        class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0"
                    >
                        <TransitionChild
                            as="template"
                            enter="ease-out duration-300"
                            enter-from="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            enter-to="opacity-100 translate-y-0 sm:scale-100"
                            leave="ease-in duration-200"
                            leave-from="opacity-100 translate-y-0 sm:scale-100"
                            leave-to="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        >
                            <DialogPanel
                                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg"
                            >
                                <div
                                    class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4"
                                >
                                    <div class="sm:flex sm:items-start">
                                        <div
                                            class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left"
                                        >
                                            <DialogTitle
                                                as="h3"
                                                class="text-lg font-semibold leading-6 text-gray-900"
                                            >
                                                Cerrar Liquidación
                                            </DialogTitle>
                                            <div class="mt-2">
                                                <p
                                                    class="text-sm text-gray-500"
                                                >
                                                    ¿Está seguro que desea
                                                    cerrar esta liquidación? Una
                                                    vez cerrada, quedará
                                                    archivada y no se podrán
                                                    realizar más operaciones.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex w-full justify-center rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-gray-500 sm:ml-3 sm:w-auto"
                                        @click="cerrarLiquidacion"
                                    >
                                        Cerrar
                                    </button>
                                    <button
                                        type="button"
                                        class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto"
                                        @click="showCloseModal = false"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </DialogPanel>
                        </TransitionChild>
                    </div>
                </div>
            </Dialog>
        </TransitionRoot>
    </Layout>
</template>
