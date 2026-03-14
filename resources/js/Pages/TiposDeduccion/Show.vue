<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    tipoDeduccion: any
}

const props = defineProps<Props>()

// Computed
const getEstadoLabel = (esLey: boolean) => {
    return esLey ? 'Ley' : 'Voluntaria'
}

const getEstadoColor = (esLey: boolean) => {
    return esLey ? 'text-green-600 bg-green-50' : 'text-blue-600 bg-blue-50'
}

const formatCurrency = (amount: number) => {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        minimumFractionDigits: 2,
    }).format(amount)
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/tipos-deduccion"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Tipos de Deducción
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Detalles del Tipo de Deducción
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Información completa del tipo de deducción
                </p>
            </div>
            <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none">
                <Link :href="`/tipos-deduccion/${tipoDeduccion.id}/edit`">
                    <PrimaryButton>
                        Editar
                    </PrimaryButton>
                </Link>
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

                        <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Código
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ tipoDeduccion.codigo }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Nombre
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ tipoDeduccion.nombre }}
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tipo
                                </dt>
                                <dd class="mt-1">
                                    <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(tipoDeduccion.es_ley)}`">
                                        {{ getEstadoLabel(tipoDeduccion.es_ley) }}
                                    </span>
                                </dd>
                            </div>

                            <div>
                                <dt class="text-sm font-medium text-gray-500">
                                    Tope Porcentual
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ tipoDeduccion.tope_pct ? tipoDeduccion.tope_pct + '%' : 'Sin límite' }}
                                </dd>
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-sm font-medium text-gray-500">
                                    Descripción
                                </dt>
                                <dd class="mt-1 text-sm text-gray-900">
                                    {{ tipoDeduccion.descripcion || 'Sin descripción' }}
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
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Estadísticas
                        </h3>

                        <dl class="space-y-4">
                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Deducciones Activas
                                </dt>
                                <dd class="text-sm text-gray-900 font-semibold">
                                    {{ tipoDeduccion.deducciones_empleado?.filter(d => d.activa).length || 0 }}
                                </dd>
                            </div>

                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Total Deducciones
                                </dt>
                                <dd class="text-sm text-gray-900 font-semibold">
                                    {{ tipoDeduccion.deducciones_empleado?.length || 0 }}
                                </dd>
                            </div>

                            <div class="flex justify-between">
                                <dt class="text-sm font-medium text-gray-500">
                                    Valor Total Mensual
                                </dt>
                                <dd class="text-sm text-gray-900 font-semibold">
                                    {{ formatCurrency(
                                        (tipoDeduccion.deducciones_empleado?.filter(d => d.activa)
                                            .reduce((sum, d) => sum + parseFloat(d.valor_cuota), 0) || 0)
                                    ) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <!-- Deducciones Asociadas -->
        <div class="mt-8">
            <div class="bg-white shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">
                        Deducciones Asociadas
                    </h3>

                    <div v-if="tipoDeduccion.deducciones_empleado?.length > 0" class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Empleado
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Valor Cuota
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Cuotas
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Estado
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Fecha Inicio
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="deduccion in tipoDeduccion.deducciones_empleado" :key="deduccion.id">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ deduccion.contrato?.empleado?.primer_nombre }} {{ deduccion.contrato?.empleado?.primer_apellido }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatCurrency(deduccion.valor_cuota) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ deduccion.cuotas_pagadas }}/{{ deduccion.num_cuotas || '∞' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                                            deduccion.activa 
                                                ? 'text-green-600 bg-green-50' 
                                                : 'text-gray-600 bg-gray-50'
                                        }`">
                                            {{ deduccion.activa ? 'Activa' : 'Inactiva' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ new Date(deduccion.fecha_inicio).toLocaleDateString('es-CO') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else class="text-center py-8">
                        <div class="text-gray-400 text-lg mb-2">📋</div>
                        <p class="text-gray-500">
                            No hay deducciones asociadas a este tipo
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Información Adicional -->
        <div class="mt-8 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <span class="text-blue-400 text-xl">ℹ</span>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-blue-800">
                        Información sobre este tipo de deducción
                    </h3>
                    <div class="mt-2 text-sm text-blue-700">
                        <p v-if="tipoDeduccion.es_ley">
                            Este es un tipo de deducción obligatoria por ley. Se aplica automáticamente a todos los empleados según la normativa vigente.
                        </p>
                        <p v-else>
                            Este es un tipo de deducción voluntaria. Los empleados pueden solicitarla voluntariamente según sus necesidades.
                        </p>
                        <p class="mt-2" v-if="tipoDeduccion.tope_pct">
                            El tope máximo permitido para esta deducción es del {{ tipoDeduccion.tope_pct }}% del salario base del empleado.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
