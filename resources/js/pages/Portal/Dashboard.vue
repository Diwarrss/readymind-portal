<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PortalLayout from '@/layouts/PortalLayout.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

interface LicenseSubscription {
    id: number;
    offer_name: string;
    quantity: number;
    status: string;
    partner_subscription_id: string;
}

interface LicensePrice {
    offer_id: string;
    unit_price: number;
    currency: string;
}

const props = defineProps<{
    licenses: LicenseSubscription[];
    licensePrices: Record<string, LicensePrice>;
}>();

const incrementModal = ref(false);
const selectedSubscription = ref<LicenseSubscription | null>(null);
const incrementAmount = ref(1);

const productRequestModal = ref(false);
const productDescription = ref('');

const priceForOffer = (offerId: string) => {
    return props.licensePrices[offerId]?.unit_price ?? null;
};

const openIncrementModal = (license: LicenseSubscription) => {
    selectedSubscription.value = license;
    incrementAmount.value = 1;
    incrementModal.value = true;
};

const submitIncrement = () => {
    if (!selectedSubscription.value) return;
    router.post(
        `/portal/licenses/${selectedSubscription.value.id}/increment`,
        { delta: incrementAmount.value },
        { preserveScroll: true }
    );
    incrementModal.value = false;
};

const submitProductRequest = () => {
    router.post('/portal/product-requests', {
        product_description: productDescription.value,
    }, { preserveScroll: true });
    productRequestModal.value = false;
    productDescription.value = '';
};
</script>

<template>
    <Head title="Dashboard - Portal" />

    <PortalLayout>
        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold text-gray-900">
                    Mis licencias
                </h1>
                <Button @click="productRequestModal = true">
                    Solicitar nuevo producto
                </Button>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white shadow">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Producto
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Cantidad
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Precio unitario
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr
                            v-for="license in licenses"
                            :key="license.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-gray-900">
                                {{ license.offer_name }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                {{ license.quantity }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                <template v-if="priceForOffer(license.offer_id)">
                                    {{ priceForOffer(license.offer_id) }} {{ licensePrices[license.offer_id]?.currency ?? 'USD' }}
                                </template>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="openIncrementModal(license)"
                                >
                                    +
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="!licenses.length">
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                                No hay licencias asignadas. Contacta al administrador.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal incrementar -->
        <Dialog v-model:open="incrementModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Incrementar licencias</DialogTitle>
                    <DialogDescription>
                        Añadir licencias a {{ selectedSubscription?.offer_name }}
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-4">
                    <div>
                        <Label for="amount">Cantidad a añadir</Label>
                        <Input
                            id="amount"
                            v-model.number="incrementAmount"
                            type="number"
                            min="1"
                            class="mt-1"
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="incrementModal = false">Cancelar</Button>
                    <Button @click="submitIncrement">Confirmar</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Modal solicitar producto -->
        <Dialog v-model:open="productRequestModal">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Solicitar nuevo producto</DialogTitle>
                    <DialogDescription>
                        Describe el producto o servicio que necesitas. Un administrador revisará tu solicitud.
                    </DialogDescription>
                </DialogHeader>
                <div class="grid gap-4 py-4">
                    <div>
                        <Label for="description">Descripción</Label>
                        <Textarea
                            id="description"
                            v-model="productDescription"
                            rows="4"
                            placeholder="Ej: Microsoft 365 Business Premium, 50 licencias..."
                            class="mt-1"
                        />
                    </div>
                </div>
                <DialogFooter>
                    <Button variant="outline" @click="productRequestModal = false">Cancelar</Button>
                    <Button @click="submitProductRequest">Enviar solicitud</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </PortalLayout>
</template>
