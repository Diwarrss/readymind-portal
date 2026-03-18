<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

defineProps<{
    productRequests: {
        data: Array<{
            id: number;
            product_description: string;
            status: string;
            customer: { name: string; tenant?: { name: string } };
            created_at: string;
        }>;
    };
}>();
</script>

<template>
    <Head title="Product Requests" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Product Requests</h1>
                <p class="text-muted-foreground">View customer product requests.</p>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>All Product Requests</CardTitle>
                    <CardDescription>List of product requests from customers.</CardDescription>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Customer</TableHead>
                                <TableHead>Tenant</TableHead>
                                <TableHead>Description</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Date</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="req in productRequests.data" :key="req.id">
                                <TableCell class="font-medium">{{ req.customer?.name }}</TableCell>
                                <TableCell>{{ req.customer?.tenant?.name }}</TableCell>
                                <TableCell class="max-w-xs truncate">{{ req.product_description }}</TableCell>
                                <TableCell>{{ req.status }}</TableCell>
                                <TableCell>{{ new Date(req.created_at).toLocaleDateString() }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    </AdminLayout>
</template>
