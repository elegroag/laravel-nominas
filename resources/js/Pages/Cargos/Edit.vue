<script setup lang="ts">
import { ref } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";

interface Cargo {
    id: number;
    codigo: string;
    nombre: string;
    nivel: number;
    activo: boolean;
    empresa_id: number;
    empresa?: {
        id: number;
        razon_social: string;
    };
}

interface Props {
    cargo: Cargo;
    empresas: Array<{ id: number; razon_social: string }>;
    niveles: Array<{ value: number; label: string }>;
}

const props = defineProps<Props>();

const form = useForm({
    codigo: props.cargo.codigo,
    nombre: props.cargo.nombre,
    nivel: props.cargo.nivel,
    empresa_id: props.cargo.empresa_id,
    activo: props.cargo.activo,
});

const submit = () => {
    form.put(`/cargos/${props.cargo.id}`, {
        onSuccess: () => {
            router.visit("/cargos");
        },
        onError: (errors) => {
            alert("Error al actualizar el cargo. Verifique los datos.");
        },
    });
};

const validarCodigo = () => {
    form.codigo = form.codigo.replace(/[^a-zA-Z0-9_-]/g, "").toUpperCase();
};

const cancelar = () => {
    router.visit("/cargos");
};

const haCambiado = () => {
    return (
        form.codigo !== props.cargo.codigo ||
        form.nombre !== props.cargo.nombre ||
        form.nivel !== props.cargo.nivel ||
        form.empresa_id !== props.cargo.empresa_id ||
        form.activo !== props.cargo.activo
    );
};

const getNivelColor = (nivel: number) => {
    const colors = [
        "text-gray-700", // Nivel 1 - Operativo
        "text-blue-700", // Nivel 2 - Operativo
        "text-green-700", // Nivel 3 - Táctico
        "text-purple-700", // Nivel 4 - Directivo
        "text-orange-700", // Nivel 5 - Ejecutivo
        "text-red-700", // Nivel 6+ - Estratégico
    ];
    return colors[Math.min(nivel - 1, colors.length - 1)];
};

const getNivelBadgeColor = (nivel: number) => {
    const colors = [
        "bg-gray-100 text-gray-800", // Nivel 1
        "bg-blue-100 text-blue-800", // Nivel 2
        "bg-green-100 text-green-800", // Nivel 3
        "bg-purple-100 text-purple-800", // Nivel 4
        "bg-orange-100 text-orange-800", // Nivel 5
        "bg-red-100 text-red-800", // Nivel 6+
    ];
    return colors[Math.min(nivel - 1, colors.length - 1)];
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
                            Editar Cargo
                        </h1>
                        <p class="mt-1 text-sm text-gray-600">
                            Modifique los datos del cargo seleccionado
                        </p>
                    </div>
                    <Link
                        href="/cargos"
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
            <!-- Información Actual -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex items-center">
                        <svg
                            class="h-5 w-5 text-blue-400 mr-2"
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
                        <div>
                            <h3 class="text-sm font-medium text-blue-800">
                                Cargo Actual
                            </h3>
                            <p class="text-sm text-blue-700 mt-1">
                                Editando:
                                <strong>{{ cargo.nombre }}</strong> (ID:
                                {{ cargo.id }})
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Formulario -->
            <div class="bg-white shadow rounded-lg">
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Empresa -->
                            <div>
                                <label
                                    for="empresa_id"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Empresa <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="empresa_id"
                                    v-model="form.empresa_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                >
                                    <option
                                        v-for="empresa in empresas"
                                        :key="empresa.id"
                                        :value="empresa.id"
                                    >
                                        {{ empresa.razon_social }}
                                    </option>
                                </select>
                                <p class="mt-1 text-sm text-gray-500">
                                    Seleccione la empresa a la que pertene este
                                    cargo
                                </p>
                            </div>

                            <!-- Código -->
                            <div>
                                <label
                                    for="codigo"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Código <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="codigo"
                                    v-model="form.codigo"
                                    type="text"
                                    placeholder="Ej: GERENTE, ANALISTA, ASISTENTE"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    @blur="validarCodigo"
                                    required
                                />
                                <p class="mt-1 text-sm text-gray-500">
                                    Código único dentro de la empresa. Use
                                    letras mayúsculas y guiones bajos.
                                </p>
                            </div>

                            <!-- Nombre -->
                            <div>
                                <label
                                    for="nombre"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Nombre <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="nombre"
                                    v-model="form.nombre"
                                    type="text"
                                    placeholder="Ej: Gerente General, Analista Financiero"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                />
                                <p class="mt-1 text-sm text-gray-500">
                                    Nombre descriptivo del cargo
                                </p>
                            </div>

                            <!-- Nivel -->
                            <div>
                                <label
                                    for="nivel"
                                    class="block text-sm font-medium text-gray-700"
                                >
                                    Nivel Jerárquico
                                    <span class="text-red-500">*</span>
                                </label>
                                <select
                                    id="nivel"
                                    v-model="form.nivel"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    required
                                >
                                    <option
                                        v-for="nivel in niveles"
                                        :key="nivel.value"
                                        :value="nivel.value"
                                    >
                                        {{ nivel.label }}
                                    </option>
                                </select>
                                <p class="mt-1 text-sm text-gray-500">
                                    Defina el nivel jerárquico del cargo en la
                                    estructura organizacional
                                </p>
                            </div>

                            <!-- Estado -->
                            <div class="md:col-span-2">
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Estado
                                </label>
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
                                    >
                                        Activo
                                    </label>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">
                                    Los cargos inactivos no pueden asignarse a
                                    nuevos empleados
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Advertencia de Cambios -->
                    <div v-if="haCambiado()" class="px-6 pb-6">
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
                                        Cambios sin guardar
                                    </h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        Ha realizado cambios en los datos del
                                        cargo. Asegúrese de guardar los cambios
                                        antes de salir.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Vista Previa de Niveles -->
                    <div class="px-6 pb-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Niveles Jerárquicos
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div
                                v-for="nivel in niveles.slice(0, 6)"
                                :key="nivel.value"
                                class="border border-gray-200 rounded-lg p-4"
                                :class="
                                    nivel.value === form.nivel
                                        ? 'border-blue-500 bg-blue-50'
                                        : ''
                                "
                            >
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <span
                                            :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mr-2',
                                                getNivelBadgeColor(nivel.value),
                                            ]"
                                        >
                                            Nivel {{ nivel.value }}
                                        </span>
                                        <div>
                                            <p
                                                class="font-medium text-gray-900"
                                            >
                                                {{ nivel.label }}
                                            </p>
                                        </div>
                                    </div>
                                    <div
                                        v-if="nivel.value === form.nivel"
                                        class="flex-shrink-0"
                                    >
                                        <svg
                                            class="w-5 h-5 text-blue-600"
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
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Información Adicional -->
                    <div class="px-6 pb-6">
                        <div
                            class="bg-blue-50 border border-blue-200 rounded-md p-4"
                        >
                            <div class="flex">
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
                                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                        ></path>
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3
                                        class="text-sm font-medium text-blue-800"
                                    >
                                        Consideraciones importantes
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul
                                            class="list-disc list-inside space-y-1"
                                        >
                                            <li>
                                                El cambio de código puede
                                                afectar referencias en contratos
                                                existentes
                                            </li>
                                            <li>
                                                El cambio de nivel afecta el
                                                análisis salarial y la
                                                estructura organizacional
                                            </li>
                                            <li>
                                                Desactivar un cargo no elimina
                                                los contratos existentes
                                            </li>
                                            <li>
                                                Los cambios se reflejarán
                                                inmediatamente en todo el
                                                sistema
                                            </li>
                                            <li>
                                                Verifique que los datos sean
                                                correctos antes de guardar
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones -->
                    <div class="px-6 pb-6 flex justify-end space-x-3">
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
                            {{
                                form.processing
                                    ? "Guardando..."
                                    : "Guardar Cambios"
                            }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Estadísticas del Cargo -->
            <div class="bg-white shadow rounded-lg mt-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Estadísticas Actuales
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center">
                                <svg
                                    class="w-8 h-8 text-blue-600"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2h-4a2 2 0 00-2 2v12z"
                                    ></path>
                                </svg>
                                <div class="ml-4">
                                    <p
                                        class="text-sm font-medium text-gray-600"
                                    >
                                        Nivel Jerárquico
                                    </p>
                                    <p
                                        class="text-2xl font-semibold text-gray-900"
                                    >
                                        Nivel {{ cargo.nivel }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center">
                                <svg
                                    class="w-8 h-8 text-green-600"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 3 3-1.343 3-3-3-1.343-3-3-3z"
                                    ></path>
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 8V4m0 0H8m0 0l-4 4m4-4v4m0 0h4m-4-4h4"
                                    ></path>
                                </svg>
                                <div class="ml-4">
                                    <p
                                        class="text-sm font-medium text-gray-600"
                                    >
                                        Empresa
                                    </p>
                                    <p
                                        class="text-2xl font-semibold text-gray-900"
                                    >
                                        {{ cargo.empresa?.razon_social }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="flex items-center">
                                <svg
                                    class="w-8 h-8 text-purple-600"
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
                                <div class="ml-4">
                                    <p
                                        class="text-sm font-medium text-gray-600"
                                    >
                                        Estado
                                    </p>
                                    <p
                                        class="text-2xl font-semibold text-gray-900"
                                    >
                                        {{
                                            cargo.activo ? "Activo" : "Inactivo"
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
