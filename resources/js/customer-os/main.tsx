import React from 'react';
import { createRoot } from 'react-dom/client';
import { CustomerApp } from './app/CustomerApp';
import { initCustomerEcho } from './realtime/echo';

if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('/account-sw.js', { scope: '/account/' }).catch(() => undefined);
}

initCustomerEcho();

const root = document.getElementById('customer-os-root');
if (!root) throw new Error('customer-os-root missing');
createRoot(root).render(<React.StrictMode><CustomerApp /></React.StrictMode>);
