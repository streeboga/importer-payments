import React from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import Dashboard from './dashboard/Dashboard';
import '../css/app.css';

const queryClient = new QueryClient();

createRoot(document.getElementById('app')).render(
    <React.StrictMode>
        <QueryClientProvider client={queryClient}>
            <Dashboard />
        </QueryClientProvider>
    </React.StrictMode>,
);
