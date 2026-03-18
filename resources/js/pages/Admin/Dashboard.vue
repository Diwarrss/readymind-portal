<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

const props = withDefaults(
    defineProps<{
        stats?: {
            tenants: number;
            customers: number;
            productRequests: number;
        };
    }>(),
    { stats: () => ({ tenants: 0, customers: 0, productRequests: 0 }) }
);
</script>

<template>
    <Head title="Admin Dashboard" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Admin Dashboard</h1>
                <p class="text-muted-foreground">
                    Welcome to the ReadyMind admin panel.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Tenants</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ props.stats?.tenants ?? 0 }}</div>
                        <p class="text-xs text-muted-foreground">Total tenants</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Customers</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ props.stats?.customers ?? 0 }}</div>
                        <p class="text-xs text-muted-foreground">Total customers</p>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium">Product Requests</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold">{{ props.stats?.productRequests ?? 0 }}</div>
                        <p class="text-xs text-muted-foreground">Total requests</p>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AdminLayout>
</template>
