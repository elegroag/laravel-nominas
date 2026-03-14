<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import ConfirmationModal from "@/Components/ConfirmationModal.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";

interface Props {
    liquidaciones: any;
    filters: any;
    empresas: any[];
    periodos: any[];
}

const props = defineProps<Props>();

// Estado
const search = ref(props.filters.search || "");
const empresaId = ref(props.filters.empresa_id || "");
const periodoId = ref(props.filters.periodo_id || "");
const tipo = ref(props.filters.tipo || "");
const estado = ref(props.filters.estado || "");

// Modal de confirmación
const confirmingDeletion = ref(false);
const liquidacionToDelete = ref(null);

// Estados de liquidación
const estados = [
    { value: "PRE", label: "Pre-liquidación", color: "yellow" },
    { value: "REVISION", label: "En revisión", color: "blue" },
    { value: "APROBADO", label: "Aprobado", color: "green" },
    { value: "CERRADO", label: "Cerrado", color: "gray" },
];

// Tipos de liquidación
const tipos = [
    { value: "ORDINARIA", label: "Ordinaria" },
    { value: "COMPLEMENTARIA", label: "Complementaria" },
    { value: "RETROACTIVA", label: "Retroactiva" },
];

// Computed
const filteredLiquidaciones = computed(() => {
    return props.liquidaciones.data;
});

const pagination = computed(() => {
    return {
        current_page: props.liquidaciones.current_page,
        last_page: props.liquidaciones.last_page,
        per_page: props.liquidaciones.per_page,
        total: props.liquidaciones.total,
        from: props.liquidaciones.from,
        to: props.liquidaciones.to,
    };
});

// Métodos
const applyFilters = () => {
    const params = new URLSearchParams();

    if (search.value) params.append("search", search.value);
    if (empresaId.value) params.append("empresa_id", empresaId.value);
    if (periodoId.value) params.append("periodo_id", periodoId.value);
    if (tipo.value) params.append("tipo", tipo.value);
    if (estado.value) params.append("estado", estado.value);

    router.get("/liquidaciones", Object.fromEntries(params));
};

const clearFilters = () => {
    search.value = "";
    empresaId.value = "";
    periodoId.value = "";
    tipo.value = "";
    estado.value = "";

    router.get("/liquidaciones");
};

const deleteLiquidacion = (liquidacion: any) => {
    liquidacionToDelete.value = liquidacion;
    confirmingDeletion.value = true;
};

const confirmDelete = () => {
    if (liquidacionToDelete.value) {
        router.delete(`/liquidaciones/${liquidacionToDelete.value.id}`, {
            onSuccess: () => {
                confirmingDeletion.value = false;
                liquidacionToDelete.value = null;
            },
        });
    }
};

const getEstadoLabel = (estado: string) => {
    const estadoInfo = estados.find((e) => e.value === estado);
    return estadoInfo ? estadoInfo.label : estado;
};

const getTipoLabel = (tipo: string) => {
    const tipoInfo = tipos.find((t) => t.value === tipo);
    return tipoInfo ? tipoInfo.label : tipo;
};

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat("es-CO", {
        style: "currency",
        currency: "COP",
        minimumFractionDigits: 2,
    }).format(amount);
};

const canEdit = (liquidacion: any) => {
    return liquidacion.estado === "PRE";
};

const canDelete = (liquidacion: any) => {
    return liquidacion.estado === "PRE";
};
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <h1 class="text-2xl font-semibold text-gray-900">
                    Liquidaciones
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Gestiona las liquidaciones de nómina por empresa y período
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link
                    href="/liquidaciones/create"
                    class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
                >
                    + Nueva Liquidación
                </Link>
            </div>
        </div>

        <!-- Filtros -->
        <div class="mt-8 bg-white shadow rounded-lg p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Buscar</label
                    >
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Buscar..."
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Empresa</label
                    >
                    <select
                        v-model="empresaId"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option value="">Todas</option>
                        <option
                            v-for="empresa in empresas"
                            :key="empresa.id"
                            :value="empresa.id"
                        >
                            {{ empresa.razon_social }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Período</label
                    >
                    <select
                        v-model="periodoId"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="periodo in periodos"
                            :key="periodo.id"
                            :value="periodo.id"
                        >
                            {{ periodo.descripcion }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Tipo</label
                    >
                    <select
                        v-model="tipo"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="tipoItem in tipos"
                            :key="tipoItem.value"
                            :value="tipoItem.value"
                        >
                            {{ tipoItem.label }}
                        </option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700"
                        >Estado</label
                    >
                    <select
                        v-model="estado"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="estadoItem in estados"
                            :key="estadoItem.value"
                            :value="estadoItem.value"
                        >
                            {{ estadoItem.label }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex gap-2">
                <PrimaryButton @click="applyFilters"> Filtrar </PrimaryButton>

                <SecondaryButton @click="clearFilters">
                    Limpiar
                </SecondaryButton>
            </div>
        </div>

        <!-- Tabla de Liquidaciones -->
        <div class="mt-8 flow-root">
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div
                    class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8"
                >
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
                                        Empresa
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Período
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Tipo
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Estado
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Total Neto
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Empleados
                                    </th>
                                    <th
                                        scope="col"
                                        class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900"
                                    >
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                <tr
                                    v-for="liquidacion in filteredLiquidaciones"
                                    :key="liquidacion.id"
                                >
                                    <td
                                        class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6"
                                    >
                                        {{ liquidacion.empresa?.razon_social }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                    >
                                        {{ liquidacion.periodo?.descripcion }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                    >
                                        {{ getTipoLabel(liquidacion.tipo) }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm"
                                    >
                                        <span
                                            class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset bg-gray-50 text-gray-700 ring-gray-600/20"
                                        >
                                            {{
                                                getEstadoLabel(
                                                    liquidacion.estado,
                                                )
                                            }}
                                        </span>
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                    >
                                        {{
                                            formatCurrency(
                                                liquidacion.total_neto,
                                            )
                                        }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                    >
                                        {{ liquidacion.total_empleados || 0 }}
                                    </td>
                                    <td
                                        class="whitespace-nowrap px-3 py-4 text-sm text-gray-500"
                                    >
                                        <div class="flex items-center gap-2">
                                            <!-- Ver -->
                                            <Link
                                                :href="`/liquidaciones/${liquidacion.id}`"
                                                class="text-indigo-600 hover:text-indigo-900"
                                                title="Ver detalles"
                                            >
                                                Ver
                                            </Link>

                                            <!-- Editar -->
                                            <Link
                                                v-if="canEdit(liquidacion)"
                                                :href="`/liquidaciones/${liquidacion.id}/edit`"
                                                class="text-blue-600 hover:text-blue-900"
                                                title="Editar"
                                            >
                                                Editar
                                            </Link>

                                            <!-- Eliminar -->
                                            <button
                                                v-if="canDelete(liquidacion)"
                                                @click="
                                                    deleteLiquidacion(
                                                        liquidacion,
                                                    )
                                                "
                                                class="text-red-600 hover:text-red-900"
                                                title="Eliminar"
                                            >
                                                Eliminar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Paginación -->
        <div class="mt-8 flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Mostrando
                <span class="font-medium">{{ pagination.from }}</span> a
                <span class="font-medium">{{ pagination.to }}</span> de
                <span class="font-medium">{{ pagination.total }}</span>
                resultados
            </div>

            <div class="flex gap-2">
                <Link
                    v-if="pagination.current_page > 1"
                    :href="`/liquidaciones?page=${pagination.current_page - 1}`"
                    class="relative inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 ring-1 ring-inset ring-gray-300 hover:bg-gray-50"
                >
                    Anterior
                </Link>

                <Link
                    v-if="pagination.current_page < pagination.last_page"
                    :href="`/liquidaciones?page=${pagination.current_page + 1}`"
                    class="relative inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 ring-1 ring-inset ring-gray-300 hover:bg-gray-50"
                >
                    Siguiente
                </Link>
            </div>
        </div>
    </div>

    <!-- Modal de eliminación -->
    <ConfirmationModal
        :show="confirmingDeletion"
        @close="confirmingDeletion = false"
    >
        <template #title> Eliminar Liquidación </template>

        <template #content>
            ¿Está seguro que desea eliminar esta liquidación? Esta acción no se
            puede deshacer.
        </template>

        <template #footer>
            <PrimaryButton @click="confirmDelete"> Eliminar </PrimaryButton>

            <SecondaryButton @click="confirmingDeletion = false">
                Cancelar
            </SecondaryButton>
        </template>
    </ConfirmationModal>
</template>
