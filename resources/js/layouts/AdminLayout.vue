<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Sidebar,
    SidebarContent,
    SidebarProvider,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { LayoutDashboard, Users, Building2, Package } from 'lucide-vue-next';

const page = usePage();
const user = page.props.auth?.user;

const navItems = [
    { title: 'Dashboard', href: '/admin', icon: LayoutDashboard },
    { title: 'Tenants', href: '/admin/tenants', icon: Building2 },
    { title: 'Customers', href: '/admin/customers', icon: Users },
    { title: 'Product Requests', href: '/admin/product-requests', icon: Package },
];
</script>

<template>
    <SidebarProvider>
    <div class="flex min-h-screen">
        <Sidebar>
            <SidebarHeader class="border-b border-sidebar-border">
                <Link href="/admin" class="flex items-center gap-2 px-4 py-3">
                    <span class="text-lg font-semibold">ReadyMind Admin</span>
                </Link>
            </SidebarHeader>
            <SidebarContent>
                <SidebarGroup>
                    <SidebarGroupLabel>Admin</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem v-for="item in navItems" :key="item.href">
                                <SidebarMenuButton as-child>
                                    <Link
                                        :href="item.href"
                                        :class="{
                                            'bg-sidebar-accent': $page.url === item.href || $page.url.startsWith(item.href + '/'),
                                        }"
                                    >
                                        <component :is="item.icon" class="size-4" />
                                        <span>{{ item.title }}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>
            <SidebarFooter class="border-t border-sidebar-border">
                <div class="flex items-center gap-2 p-4">
                    <Avatar class="size-8">
                        <AvatarFallback>{{ user?.name?.charAt(0) ?? 'A' }}</AvatarFallback>
                    </Avatar>
                    <div class="flex-1 truncate text-sm">
                        <div class="font-medium">{{ user?.name }}</div>
                        <div class="text-muted-foreground truncate">{{ user?.email }}</div>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button variant="ghost" size="icon" class="size-8" />
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem as-child>
                                <Link :href="route('profile.edit')">Profile</Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem as-child>
                                <Link :href="route('logout')" method="post" as="button">
                                    Log Out
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </SidebarFooter>
        </Sidebar>
        <main class="flex-1 overflow-auto bg-muted/30 p-6">
            <slot />
        </main>
    </div>
    </SidebarProvider>
</template>
