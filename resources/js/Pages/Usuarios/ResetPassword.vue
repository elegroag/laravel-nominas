<script setup lang="ts">
import { ref, computed } from "vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AppLayout.vue";

interface Usuario {
    id: number;
    username: string;
    email: string;
    activo: boolean;
    nombre_completo: string;
}

interface Props {
    usuario: Usuario;
}

const props = defineProps<Props>();

const form = useForm({
    password: "",
    password_confirmation: "",
});

const submit = () => {
    form.put(getRoute("usuarios.reset-password", { id: props.usuario.id }));
};

const cancel = () => {
    router.get(getRoute("usuarios.show", { id: props.usuario.id }));
};

// Función para obtener rutas
const getRoute = (name: string, params?: any) => {
    return route(name, params);
};

// Helper functions
const getPasswordStrength = (password: string) => {
    if (!password) return { strength: 0, text: "", color: "" };

    let strength = 0;
    if (password.length >= 8) strength++;
    if (password.match(/[a-z]/)) strength++;
    if (password.match(/[A-Z]/)) strength++;
    if (password.match(/[0-9]/)) strength++;
    if (password.match(/[^a-zA-Z0-9]/)) strength++;

    const strengthMap = [
        { strength: 0, text: "Muy débil", color: "text-red-600" },
        { strength: 1, text: "Débil", color: "text-orange-600" },
        { strength: 2, text: "Regular", color: "text-yellow-600" },
        { strength: 3, text: "Buena", color: "text-blue-600" },
        { strength: 4, text: "Fuerte", color: "text-green-600" },
        { strength: 5, text: "Muy fuerte", color: "text-green-700" },
    ];

    return strengthMap[Math.min(strength, 5)];
};

const getPasswordRequirements = (password: string) => {
    const requirements = {
        length: password.length >= 8,
        lowercase: password.match(/[a-z]/) !== null,
        uppercase: password.match(/[A-Z]/) !== null,
        number: password.match(/[0-9]/) !== null,
        special: password.match(/[^a-zA-Z0-9]/) !== null,
    };

    return requirements;
};

const passwordStrength = computed(() => getPasswordStrength(form.password));
const passwordRequirements = computed(() =>
    getPasswordRequirements(form.password),
);
const allRequirementsMet = computed(() => {
    const req = passwordRequirements.value;
    return (
        req.length &&
        req.lowercase &&
        req.uppercase &&
        req.number &&
        req.special
    );
});

// Password generator functions
const generatePassword = () => {
    const length = 12;
    const charset =
        "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?";
    let password = "";

    // Ensure at least one of each required character type
    password += "abcdefghijklmnopqrstuvwxyz"[Math.floor(Math.random() * 26)];
    password += "ABCDEFGHIJKLMNOPQRSTUVWXYZ"[Math.floor(Math.random() * 26)];
    password += "0123456789"[Math.floor(Math.random() * 10)];
    password += "!@#$%^&*()_+-=[]{}|;:,.<>?"[Math.floor(Math.random() * 24)];

    // Fill the rest
    for (let i = 4; i < length; i++) {
        password += charset[Math.floor(Math.random() * charset.length)];
    }

    // Shuffle the password
    const shuffledPassword = password
        .split("")
        .sort(() => Math.random() - 0.5)
        .join("");

    // Set the generated password to the form
    form.password = shuffledPassword;
    form.password_confirmation = shuffledPassword;
};

const copyPassword = () => {
    navigator.clipboard.writeText(form.password).then(() => {
        // You could show a success message here
        alert("Contraseña copiada al portapapeles");
    });
};
</script>

<template>
    <Head title="Restablecer Contraseña" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center">
                <Link
                    :href="getRoute('usuarios.show', { id: props.usuario.id })"
                    class="text-blue-600 hover:text-blue-800 mr-4"
                >
                    ← Volver a Detalles
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Restablecer Contraseña: {{ props.usuario.username }}
                </h2>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div
                    class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"
                >
                    <div class="p-6">
                        <!-- User Information -->
                        <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                            <h4 class="text-sm font-medium text-blue-800 mb-2">
                                Información del Usuario
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-blue-700">
                                        <strong>Username:</strong>
                                        {{ props.usuario.username }}
                                    </p>
                                    <p class="text-sm text-blue-700">
                                        <strong>Email:</strong>
                                        {{ props.usuario.email }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm text-blue-700">
                                        <strong>Nombre:</strong>
                                        {{ props.usuario.nombre_completo }}
                                    </p>
                                    <p class="text-sm text-blue-700">
                                        <strong>Estado:</strong>
                                        {{
                                            props.usuario.activo
                                                ? "Activo"
                                                : "Inactivo"
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <form @submit.prevent="submit">
                            <!-- Password -->
                            <div
                                class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6"
                            >
                                <div>
                                    <label
                                        for="password"
                                        class="block text-sm font-medium text-gray-700 mb-2"
                                    >
                                        Nueva Contraseña
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        type="password"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{
                                            'border-red-500':
                                                form.errors.password,
                                        }"
                                        placeholder="Mínimo 8 caracteres"
                                        required
                                    />
                                    <p
                                        v-if="form.errors.password"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.password }}
                                    </p>
                                    <!-- Password Strength Indicator -->
                                    <div v-if="form.password" class="mt-2">
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <span class="text-xs text-gray-500"
                                                >Fortaleza:</span
                                            >
                                            <span
                                                :class="passwordStrength.color"
                                                class="text-xs font-medium"
                                            >
                                                {{ passwordStrength.text }}
                                            </span>
                                        </div>
                                        <div
                                            class="w-full bg-gray-200 rounded-full h-1.5 mt-1"
                                        >
                                            <div
                                                :class="
                                                    passwordStrength.color.replace(
                                                        'text',
                                                        'bg',
                                                    )
                                                "
                                                class="h-1.5 rounded-full transition-all duration-300"
                                                :style="{
                                                    width: `${(passwordStrength.strength / 5) * 100}%`,
                                                }"
                                            ></div>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <label
                                        for="password_confirmation"
                                        class="block text-sm font-medium text-gray-700 mb-2"
                                    >
                                        Confirmar Contraseña
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="password_confirmation"
                                        v-model="form.password_confirmation"
                                        type="password"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"
                                        :class="{
                                            'border-red-500':
                                                form.errors
                                                    .password_confirmation,
                                        }"
                                        placeholder="Repetir contraseña"
                                        required
                                    />
                                    <p
                                        v-if="form.errors.password_confirmation"
                                        class="mt-1 text-sm text-red-600"
                                    >
                                        {{ form.errors.password_confirmation }}
                                    </p>
                                </div>
                            </div>

                            <!-- Password Requirements -->
                            <div
                                v-if="form.password"
                                class="mb-6 p-4 bg-gray-50 rounded-lg"
                            >
                                <h4
                                    class="text-sm font-medium text-gray-800 mb-3"
                                >
                                    Requisitos de Contraseña
                                </h4>
                                <div class="space-y-2">
                                    <div class="flex items-center">
                                        <svg
                                            :class="
                                                passwordRequirements.length
                                                    ? 'text-green-500'
                                                    : 'text-gray-400'
                                            "
                                            class="h-4 w-4 mr-2"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <span
                                            :class="
                                                passwordRequirements.length
                                                    ? 'text-green-700'
                                                    : 'text-gray-600'
                                            "
                                            class="text-sm"
                                        >
                                            Al menos 8 caracteres
                                        </span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg
                                            :class="
                                                passwordRequirements.lowercase
                                                    ? 'text-green-500'
                                                    : 'text-gray-400'
                                            "
                                            class="h-4 w-4 mr-2"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <span
                                            :class="
                                                passwordRequirements.lowercase
                                                    ? 'text-green-700'
                                                    : 'text-gray-600'
                                            "
                                            class="text-sm"
                                        >
                                            Al menos una letra minúscula
                                        </span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg
                                            :class="
                                                passwordRequirements.uppercase
                                                    ? 'text-green-500'
                                                    : 'text-gray-400'
                                            "
                                            class="h-4 w-4 mr-2"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <span
                                            :class="
                                                passwordRequirements.uppercase
                                                    ? 'text-green-700'
                                                    : 'text-gray-600'
                                            "
                                            class="text-sm"
                                        >
                                            Al menos una letra mayúscula
                                        </span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg
                                            :class="
                                                passwordRequirements.number
                                                    ? 'text-green-500'
                                                    : 'text-gray-400'
                                            "
                                            class="h-4 w-4 mr-2"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <span
                                            :class="
                                                passwordRequirements.number
                                                    ? 'text-green-700'
                                                    : 'text-gray-600'
                                            "
                                            class="text-sm"
                                        >
                                            Al menos un número
                                        </span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg
                                            :class="
                                                passwordRequirements.special
                                                    ? 'text-green-500'
                                                    : 'text-gray-400'
                                            "
                                            class="h-4 w-4 mr-2"
                                            fill="currentColor"
                                            viewBox="0 0 20 20"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                        <span
                                            :class="
                                                passwordRequirements.special
                                                    ? 'text-green-700'
                                                    : 'text-gray-600'
                                            "
                                            class="text-sm"
                                        >
                                            Al menos un carácter especial
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div
                                class="flex items-center justify-end space-x-4 pt-6 border-t"
                            >
                                <button
                                    type="button"
                                    @click="cancel"
                                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500"
                                    :disabled="form.processing"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    class="px-4 py-2 bg-orange-600 text-white rounded-md hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:opacity-25"
                                    :disabled="
                                        form.processing || !allRequirementsMet
                                    "
                                >
                                    <span v-if="form.processing"
                                        >Restableciendo...</span
                                    >
                                    <span v-else>Restablecer Contraseña</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Information -->
                <div
                    class="mt-6 bg-orange-50 border border-orange-200 rounded-lg p-4"
                >
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg
                                class="h-5 w-5 text-orange-400"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-orange-800">
                                Información de Seguridad
                            </h3>
                            <div class="mt-2 text-sm text-orange-700">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>
                                        Al restablecer la contraseña, el usuario
                                        deberá usar la nueva contraseña en su
                                        próximo inicio de sesión
                                    </li>
                                    <li>
                                        Se recomienda notificar al usuario sobre
                                        el cambio de contraseña
                                    </li>
                                    <li>
                                        La nueva contraseña debe cumplir con
                                        todos los requisitos de seguridad
                                    </li>
                                    <li>
                                        Esta acción se registrará en el log de
                                        auditoría del sistema
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Password Generator -->
                <div
                    class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg"
                >
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">
                            Generador de Contraseña
                        </h3>
                        <div class="flex items-center space-x-4">
                            <button
                                type="button"
                                @click="generatePassword"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                            >
                                Generar Contraseña Segura
                            </button>
                            <div
                                v-if="form.password"
                                class="flex items-center space-x-2"
                            >
                                <input
                                    :value="form.password"
                                    readonly
                                    class="px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-sm"
                                    type="text"
                                />
                                <button
                                    type="button"
                                    @click="copyPassword"
                                    class="px-3 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 text-sm"
                                >
                                    Copiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
