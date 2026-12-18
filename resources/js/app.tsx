import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import type { Auth } from '@/types';

const appName = import.meta.env.VITE_APP_NAME || 'AYGKOS';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name, page) => {
        const user = (page.props as { auth?: Auth }).auth?.user;

        switch (true) {
            case name === 'landing':
            case name === 'search':
            case name.startsWith('kosts/'):
            case name === 'customer/favorites/index':
            case name.startsWith('customer/complaints/'):
            case name.startsWith('customer/profile'):
                return null;
            case name === 'notifications/index' && user?.role === 'customer':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
