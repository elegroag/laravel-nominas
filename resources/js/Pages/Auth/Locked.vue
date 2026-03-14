<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

defineProps<{
    seconds: number;
    username?: string;
}>();

// Computed properties
const minutes = Math.ceil(props.seconds / 60);
const timeRemaining = `${minutes} minuto${minutes !== 1 ? 's' : ''}`;
</script>

<template>
    <Head title="Cuenta Bloqueada" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-lg">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-red-800">
                        Cuenta Temporalmente Bloqueada
                    </h3>
                    <div class="mt-2 text-sm text-red-700">
                        <p>
                            Tu cuenta ha sido bloqueada temporalmente debido a múltiples intentos de acceso fallidos.
                        </p>
                        <p class="mt-1">
                            Podrás intentar nuevamente en <strong>{{ timeRemaining }}</strong>.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-orange-100 rounded-full mb-4">
                    <svg class="w-8 h-8 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900">
                    Acceso Bloqueado
                </h2>
                <p class="mt-2 text-gray-600">
                    Por seguridad, tu cuenta ha sido bloqueada temporalmente.
                </p>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-gray-900 mb-2">¿Por qué sucedió esto?</h3>
                <ul class="text-sm text-gray-600 space-y-1">
                    <li>• Se detectaron múltiples intentos de acceso fallidos</li>
                    <li>• Esta es una medida de seguridad para proteger tu cuenta</li>
                    <li>• El bloqueo se eliminará automáticamente después del tiempo de espera</li>
                </ul>
            </div>

            <div class="bg-blue-50 p-4 rounded-lg">
                <h3 class="text-sm font-medium text-blue-900 mb-2">¿Qué puedes hacer?</h3>
                <ul class="text-sm text-blue-800 space-y-1">
                    <li>• Esperar el tiempo de bloqueo y volver a intentar</li>
                    <li>• Asegurarte de estar usando la contraseña correcta</li>
                    <li>• Si olvidaste tu contraseña, usa el enlace de recuperación</li>
                    <li>• Contactar al administrador si el problema persiste</li>
                </ul>
            </div>

            <div class="flex flex-col space-y-3">
                <Link
                    :href="route('password.request')"
                    class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Recuperar Contraseña
                </Link>

                <Link
                    :href="route('login')"
                    class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Volver al Login
                </Link>
            </div>

            <div class="text-center">
                <p class="text-xs text-gray-500">
                    Si crees que esto es un error, contacta al administrador del sistema.
                </p>
            </div>
        </div>
    </AuthenticationCard>
</template>
