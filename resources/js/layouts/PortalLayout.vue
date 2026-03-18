<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const customer = computed(() => page.props.auth?.customer ?? null);
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <nav class="border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between">
                    <div class="flex items-center">
                        <Link
                            href="/portal/dashboard"
                            class="text-xl font-semibold text-gray-900"
                        >
                            ReadyMind Portal
                        </Link>
                        <div class="ml-10 flex space-x-4">
                            <Link
                                href="/portal/dashboard"
                                class="rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                :class="{ 'bg-gray-100': $page.url.startsWith('/portal/dashboard') }"
                            >
                                Dashboard
                            </Link>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <span class="text-sm text-gray-600">
                            {{ customer?.name ?? '' }}
                        </span>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
                        >
                            Cerrar sesión
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <main class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <slot />
            </div>
        </main>
    </div>
</template>
