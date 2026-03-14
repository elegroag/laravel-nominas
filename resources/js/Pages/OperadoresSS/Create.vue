<script setup lang="ts">
import { ref, computed } from 'vue'
import { Link, useForm, router } from '@inertiajs/vue3'
import PrimaryButton from '@/Components/PrimaryButton.vue'
import SecondaryButton from '@/Components/SecondaryButton.vue'

interface Props {
    // Props vacías ya que no se requieren datos predefinidos para crear
}

const props = defineProps<Props>()

// Formulario
const form = useForm({
    nombre: '',
    nit: '',
    codigo: '',
    tipo: '',
    telefono: '',
    email: '',
    direccion: '',
    activo: true,
})

// Validaciones
const errors = computed(() => form.errors)

// Métodos
const submit = () => {
    form.post('/operadores-ss', {
        onSuccess: () => {
            router.visit('/operadores-ss')
        }
    })
}

const cancel = () => {
    router.visit('/operadores-ss')
}

const getTipoLabel = (tipo: string) => {
    const tipos: { [key: string]: string } = {
        'PENSION': 'Pensión',
        'SALUD': 'Salud',
        'ARL': 'ARL',
        'CAJA_COMPENSACION': 'Caja de Compensación',
    }
    return tipos[tipo] || tipo
}

const getTipoColor = (tipo: string) => {
    const colores: { [key: string]: string } = {
        'PENSION': 'text-purple-600 bg-purple-50',
        'SALUD': 'text-blue-600 bg-blue-50',
        'ARL': 'text-orange-600 bg-orange-50',
        'CAJA_COMPENSACION': 'text-green-600 bg-green-50',
    }
    return colores[tipo] || 'text-gray-600 bg-gray-50'
}

// Computed
const isFormValid = computed(() => {
    return form.nombre && form.nit && form.codigo && form.tipo
})

const getEstadoLabel = (activo: boolean) => {
    return activo ? 'Activo' : 'Inactivo'
}

const getEstadoColor = (activo: boolean) => {
    return activo ? 'text-green-600 bg-green-50' : 'text-red-600 bg-red-50'
}

const getDescripcionTipo = (tipo: string) => {
    const descripciones: { [key: string]: string } = {
        'PENSION': 'Fondos de pensiones para jubilación y pensiones',
        'SALUD': 'Entidades de salud y medicina prepagada',
        'ARL': 'Administradoras de riesgos laborales',
        'CAJA_COMPENSACION': 'Cajas de compensación familiar',
    }
    return descripciones[tipo] || ''
}
</script>

<template>
    <div class="px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="sm:flex sm:items-center">
            <div class="sm:flex-auto">
                <Link
                    href="/operadores-ss"
                    class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 mb-4"
                >
                    ← Volver a Operadores de Seguridad Social
                </Link>
                <h1 class="text-2xl font-semibold text-gray-900">
                    Nuevo Operador de Seguridad Social
                </h1>
                <p class="mt-2 text-sm text-gray-700">
                    Registra un nuevo operador para gestión de afiliaciones y liquidaciones
                </p>
            </div>
        </div>

        <!-- Formulario -->
        <div class="mt-8">
            <form @submit.prevent="submit" class="space-y-6">
                <div class="bg-white shadow rounded-lg">
                    <div class="px-4 py-5 sm:p-6">
                        <!-- Información Básica -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Información Básica</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Nombre -->
                                <div>
                                    <label
                                        for="nombre"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Nombre del Operador <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="nombre"
                                            v-model="form.nombre"
                                            type="text"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.nombre ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: Fondo de Pensiones Protección"
                                            required
                                        />
                                        <p
                                            v-if="errors.nombre"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.nombre }}
                                        </p>
                                    </div>
                                </div>

                                <!-- NIT -->
                                <div>
                                    <label
                                        for="nit"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        NIT <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="nit"
                                            v-model="form.nit"
                                            type="text"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.nit ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: 900123456-1"
                                            required
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Número de identificación tributaria
                                        </p>
                                        <p
                                            v-if="errors.nit"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.nit }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Código -->
                                <div>
                                    <label
                                        for="codigo"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Código <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="codigo"
                                            v-model="form.codigo"
                                            type="text"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.codigo ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: AFP001"
                                            required
                                        />
                                        <p class="mt-2 text-sm text-gray-500">
                                            Código único para identificar el operador
                                        </p>
                                        <p
                                            v-if="errors.codigo"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.codigo }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Tipo -->
                                <div>
                                    <label
                                        for="tipo"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Tipo de Operador <span class="text-red-500">*</span>
                                    </label>
                                    <div class="mt-1">
                                        <select
                                            id="tipo"
                                            v-model="form.tipo"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.tipo ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            required
                                        >
                                            <option value="">Seleccione un tipo</option>
                                            <option value="PENSION">Pensión</option>
                                            <option value="SALUD">Salud</option>
                                            <option value="ARL">ARL</option>
                                            <option value="CAJA_COMPENSACION">Caja de Compensación</option>
                                        </select>
                                        <p v-if="form.tipo" class="mt-2 text-sm text-gray-500">
                                            {{ getDescripcionTipo(form.tipo) }}
                                        </p>
                                        <p
                                            v-if="errors.tipo"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.tipo }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Información de Contacto -->
                        <div class="mb-8">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Información de Contacto</h3>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Teléfono -->
                                <div>
                                    <label
                                        for="telefono"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Teléfono
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="telefono"
                                            v-model="form.telefono"
                                            type="text"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.telefono ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: (1) 1234567"
                                        />
                                        <p
                                            v-if="errors.telefono"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.telefono }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div>
                                    <label
                                        for="email"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Correo Electrónico
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="email"
                                            v-model="form.email"
                                            type="email"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.email ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: contacto@operador.com"
                                        />
                                        <p
                                            v-if="errors.email"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.email }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Dirección -->
                                <div class="md:col-span-2">
                                    <label
                                        for="direccion"
                                        class="block text-sm font-medium text-gray-700"
                                    >
                                        Dirección
                                    </label>
                                    <div class="mt-1">
                                        <input
                                            id="direccion"
                                            v-model="form.direccion"
                                            type="text"
                                            :class="[
                                                'block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm',
                                                errors.direccion ? 'border-red-500 focus:border-red-500 focus:ring-red-500' : '',
                                            ]"
                                            placeholder="Ej: Calle 123 #45-67, Bogotá"
                                        />
                                        <p
                                            v-if="errors.direccion"
                                            class="mt-2 text-sm text-red-600"
                                        >
                                            {{ errors.direccion }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estado -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Estado
                            </label>
                            <div class="flex items-center">
                                <input
                                    id="activo"
                                    v-model="form.activo"
                                    type="checkbox"
                                    class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                />
                                <label
                                    for="activo"
                                    class="ml-3 block text-sm font-medium text-gray-700"
                                >
                                    Operador activo
                                </label>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                Los operadores activos pueden recibir nuevas afiliaciones
                            </p>
                        </div>

                        <!-- Resumen -->
                        <div v-if="isFormValid" class="mt-6 p-4 bg-gray-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-gray-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-gray-800">
                                        Resumen del Operador
                                    </h3>
                                    <div class="mt-2 text-sm text-gray-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Nombre:</strong> {{ form.nombre }}</li>
                                            <li><strong>NIT:</strong> {{ form.nit }}</li>
                                            <li><strong>Código:</strong> {{ form.codigo }}</li>
                                            <li><strong>Tipo:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getTipoColor(form.tipo)}`">
                                                    {{ getTipoLabel(form.tipo) }}
                                                </span>
                                            </li>
                                            <li><strong>Contacto:</strong> {{ form.telefono || 'No especificado' }} / {{ form.email || 'No especificado' }}</li>
                                            <li><strong>Dirección:</strong> {{ form.direccion || 'No especificada' }}</li>
                                            <li><strong>Estado:</strong> 
                                                <span :class="`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getEstadoColor(form.activo)}`">
                                                    {{ getEstadoLabel(form.activo) }}
                                                </span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Información de Ayuda -->
                        <div class="mt-6 p-4 bg-blue-50 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <span class="text-blue-400 text-xl">ℹ</span>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">
                                        Información sobre Operadores de Seguridad Social
                                    </h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li><strong>Pensión:</strong> Fondos que administran pensiones de jubilación</li>
                                            <li><strong>Salud:</strong> EPS y entidades de medicina prepagada</li>
                                            <li><strong>ARL:</strong> Administradoras de riesgos laborales</li>
                                            <li><strong>Caja de Compensación:</strong> Entidades de compensación familiar</li>
                                            <li><strong>Código:</strong> Debe ser único para cada operador</li>
                                            <li><strong>NIT:</strong> Identificación tributaria del operador</li>
                                            <li><strong>Estado:</strong> Solo los operadores activos pueden recibir afiliaciones</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones -->
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton @click="cancel">
                        Cancelar
                    </SecondaryButton>

                    <PrimaryButton
                        type="submit"
                        :disabled="!isFormValid || form.processing"
                        :class="{ 'opacity-50 cursor-not-allowed': !isFormValid || form.processing }"
                    >
                        <span v-if="form.processing">Creando...</span>
                        <span v-else>Crear Operador</span>
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
