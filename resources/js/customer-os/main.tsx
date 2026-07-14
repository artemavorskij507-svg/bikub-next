import React from 'react';
import { createRoot } from 'react-dom/client';
import { CustomerApp } from './app/CustomerApp';

if ('serviceWorker' in navigator) navigator.serviceWorker.register('/customer-sw.js', { scope: '/' }).catch(() => undefined);

const root = document.getElementById('customer-os-root');
if (!root) throw new Error('customer-os-root missing');
createRoot(root).render(<React.StrictMode><CustomerApp /></React.StrictMode>);
