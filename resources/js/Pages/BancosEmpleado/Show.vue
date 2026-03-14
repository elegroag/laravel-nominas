<script setup lang="ts">
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'

interface Empleado {
  id: number
  primer_nombre: string
  segundo_nombre?: string
  primer_apellido: string
  segundo_apellido?: string
  nombre_completo: string
  num_doc: string
  email?: string
  telefono?: string
}

interface Banco {
  id: number
  empleado_id: number
  banco_codigo: string
  tipo_cuenta: string
  num_cuenta: string
  principal: boolean
  nombre_banco: string
  tipo_cuenta_texto: string
  numero_cuenta_enmascarado: string
  descripcion_completa: string
  created_at: string
  updated_at: string
}

interface Props {
  bancoEmpleado: Banco & { empleado: Empleado }
  estadisticas: {
    es_principal: boolean
    tipo_cuenta_texto: string
    nombre_banco: string
    numero_enmascarado: string
    descripcion_completa: string
    total_cuentas_empleado: number
    otras_cuentas: Array<Banco & { empleado: Empleado }>
  }
}

const props = defineProps<Props>()

const tabActiva = ref('informacion')

const cambiarTab = (tab: string) => {
  tabActiva.value = tab
}

const marcarComoPrincipal = () => {
  if (confirm(`¿Está seguro de marcar esta cuenta como principal para ${props.bancoEmpleado.empleado.nombre_completo}?`)) {
    router.post(`/bancos-empleado/${props.bancoEmpleado.id}/marcar-como-principal`, {}, {
      onSuccess: () => {
        router.reload()
      }
    })
  }
}

const eliminarCuenta = () => {
  if (confirm(`¿Está seguro de eliminar esta cuenta bancaria?`)) {
    router.delete(`/bancos-empleado/${props.bancoEmpleado.id}`, {
      onSuccess: () => {
        router.visit('/bancos-empleado')
      }
    })
  }
}

const formatearFecha = (fecha: string) => {
  return new Date(fecha).toLocaleDateString('es-CO', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

const getTipoCuentaColor = (tipo: string) => {
  return tipo === 'AHORROS' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'
}

const getPrincipalColor = (principal: boolean) => {
  return principal ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'
}

const getIconPath = (iconName: string) => {
  const icons: Record<string, string> = {
    'credit-card': 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
    'bank': 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    'user': 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    'star': 'M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z',
    'calendar': 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'
  }
  return icons[iconName] || icons['credit-card']
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-6">
          <div>
            <h1 class="text-2xl font-semibold text-gray-900">Cuenta Bancaria</h1>
            <p class="mt-1 text-sm text-gray-600">
              Información detallada de la cuenta bancaria
            </p>
          </div>
          <div class="flex space-x-3">
            <Link href="/bancos-empleado" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
              </svg>
              Volver
            </Link>
            <Link :href="`/bancos-empleado/${bancoEmpleado.id}/edit`" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
              <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
              Editar
            </Link>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Account Info Card -->
      <div class="bg-white shadow rounded-lg mb-6">
        <div class="px-6 py-4 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <div class="flex items-center">
              <div class="flex-shrink-0 h-12 w-12">
                <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                  <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path :d="getIconPath('credit-card')"></path>
                  </svg>
                </div>
              </div>
              <div class="ml-4">
                <h2 class="text-xl font-semibold text-gray-900">{{ bancoEmpleado.descripcion_completa }}</h2>
                <p class="text-sm text-gray-600">{{ bancoEmpleado.empleado.nombre_completo }}</p>
              </div>
            </div>
            <div class="flex items-center space-x-2">
              <span :class="getPrincipalColor(bancoEmpleado.principal)">
                {{ bancoEmpleado.principal ? 'Principal' : 'Secundaria' }}
              </span>
              <span :class="getTipoCuentaColor(bancoEmpleado.tipo_cuenta)">
                {{ bancoEmpleado.tipo_cuenta_texto }}
              </span>
            </div>
          </div>
        </div>
        
        <div class="p-6">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Información del Empleado</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Empleado:</span> {{ bancoEmpleado.empleado.nombre_completo }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Documento:</span> {{ bancoEmpleado.empleado.num_doc }}
                </div>
                <div v-if="bancoEmpleado.empleado.email" class="text-sm text-gray-900">
                  <span class="font-medium">Email:</span> {{ bancoEmpleado.empleado.email }}
                </div>
                <div v-if="bancoEmpleado.empleado.telefono" class="text-sm text-gray-900">
                  <span class="font-medium">Teléfono:</span> {{ bancoEmpleado.empleado.telefono }}
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Información Bancaria</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Banco:</span> {{ bancoEmpleado.nombre_banco }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Código:</span> {{ bancoEmpleado.banco_codigo }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Tipo Cuenta:</span> {{ bancoEmpleado.tipo_cuenta_texto }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Principal:</span> 
                  <span :class="getPrincipalColor(bancoEmpleado.principal)">
                    {{ bancoEmpleado.principal ? 'Sí' : 'No' }}
                  </span>
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Número de Cuenta</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Completo:</span> {{ bancoEmpleado.num_cuenta }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Enmascarado:</span> {{ bancoEmpleado.numero_cuenta_enmascarado }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Seguridad:</span> 
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    Protegida
                  </span>
                </div>
              </div>
            </div>
            
            <div>
              <h3 class="text-sm font-medium text-gray-500 mb-2">Registro</h3>
              <div class="space-y-2">
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Creado:</span> {{ formatearFecha(bancoEmpleado.created_at) }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Actualizado:</span> {{ formatearFecha(bancoEmpleado.updated_at) }}
                </div>
                <div class="text-sm text-gray-900">
                  <span class="font-medium">Total Cuentas:</span> {{ estadisticas.total_cuentas_empleado }}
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
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Información General
            </button>
            <button
              @click="cambiarTab('otras-cuentas')"
              :class="[
                'py-4 px-6 border-b-2 font-medium text-sm',
                tabActiva === 'otras-cuentas'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              ]"
            >
              Otras Cuentas
            </button>
          </nav>
        </div>

        <!-- Tab Content -->
        <div class="p-6">
          <!-- Información General Tab -->
          <div v-if="tabActiva === 'informacion'" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-gray-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Detalles de la Cuenta</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Tipo de Cuenta:</span>
                    <span :class="getTipoCuentaColor(bancoEmpleado.tipo_cuenta)">
                      {{ bancoEmpleado.tipo_cuenta_texto }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Cuenta Principal:</span>
                    <span :class="getPrincipalColor(bancoEmpleado.principal)">
                      {{ bancoEmpleado.principal ? 'Sí' : 'No' }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Total Cuentas del Empleado:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ estadisticas.total_cuentas_empleado }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Estado:</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                      Activa
                    </span>
                  </div>
                </div>
              </div>

              <div class="bg-blue-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información del Banco</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Nombre del Banco:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.nombre_banco }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Código del Banco:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.banco_codigo }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Tipo de Cuenta:</span>
                    <span :class="getTipoCuentaColor(bancoEmpleado.tipo_cuenta)">
                      {{ bancoEmpleado.tipo_cuenta_texto }}
                    </span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Número de Cuenta:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.numero_cuenta_enmascarado }}</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-green-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Información del Empleado</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Nombre Completo:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.empleado.nombre_completo }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Número de Documento:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.empleado.num_doc }}</span>
                  </div>
                  <div v-if="bancoEmpleado.empleado.email" class="flex justify-between">
                    <span class="text-sm text-gray-500">Correo Electrónico:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.empleado.email }}</span>
                  </div>
                  <div v-if="bancoEmpleado.empleado.telefono" class="flex justify-between">
                    <span class="text-sm text-gray-500">Teléfono:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ bancoEmpleado.empleado.telefono }}</span>
                  </div>
                </div>
              </div>

              <div class="bg-purple-50 rounded-lg p-4">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Historial de Registro</h3>
                <div class="space-y-3">
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Fecha de Creación:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ formatearFecha(bancoEmpleado.created_at) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">Última Actualización:</span>
                    <span class="text-sm text-gray-900 font-medium">{{ formatearFecha(bancoEmpleado.updated_at) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">ID de Registro:</span>
                    <span class="text-sm text-gray-900 font-medium">#{{ bancoEmpleado.id }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-sm text-gray-500">ID del Empleado:</span>
                    <span class="text-sm text-gray-900 font-medium">#{{ bancoEmpleado.empleado_id }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Otras Cuentas Tab -->
          <div v-if="tabActiva === 'otras-cuentas'" class="space-y-4">
            <div v-if="estadisticas.otras_cuentas && estadisticas.otras_cuentas.length > 0">
              <div class="bg-blue-50 rounded-lg p-4 mb-4">
                <h3 class="text-lg font-medium text-blue-900">Otras cuentas de {{ bancoEmpleado.empleado.nombre_completo }}</h3>
                <p class="text-sm text-blue-700 mt-1">
                  Este empleado tiene {{ estadisticas.total_cuentas_empleado }} cuentas bancarias registradas.
                </p>
              </div>
              
              <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                <table class="min-w-full divide-y divide-gray-300">
                  <thead class="bg-gray-50">
                    <tr>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Banco
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Tipo Cuenta
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Número Cuenta
                      </th>
                      <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Principal
                      </th>
                      <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Acciones
                      </th>
                    </tr>
                  </thead>
                  <tbody class="bg-white divide-y divide-gray-200">
                    <tr v-for="cuenta in estadisticas.otras_cuentas" :key="cuenta.id">
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ cuenta.nombre_banco }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <span :class="getTipoCuentaColor(cuenta.tipo_cuenta)">
                          {{ cuenta.tipo_cuenta_texto }}
                        </span>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {{ cuenta.numero_cuenta_enmascarado }}
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap">
                        <span :class="getPrincipalColor(cuenta.principal)">
                          {{ cuenta.principal ? 'Principal' : 'Secundaria' }}
                        </span>
                      </td>
                      <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                        <Link :href="`/bancos-empleado/${cuenta.id}`" class="text-blue-600 hover:text-blue-900">
                          Ver
                        </Link>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
            <div v-else class="text-center py-8">
              <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
              </svg>
              <h3 class="mt-2 text-sm font-medium text-gray-900">Sin otras cuentas</h3>
              <p class="mt-1 text-sm text-gray-500">Este empleado no tiene otras cuentas bancarias registradas.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="mt-6 flex justify-end space-x-3">
        <button
          v-if="!bancoEmpleado.principal"
          @click="marcarComoPrincipal"
          class="inline-flex items-center px-4 py-2 border border-yellow-300 text-sm font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
          </svg>
          Marcar como Principal
        </button>
        <button
          @click="eliminarCuenta"
          class="inline-flex items-center px-4 py-2 border border-red-300 text-sm font-medium rounded-md text-red-700 bg-white hover:bg-red-50"
        >
          <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
          </svg>
          Eliminar Cuenta
        </button>
      </div>
    </div>
  </div>
</template>
