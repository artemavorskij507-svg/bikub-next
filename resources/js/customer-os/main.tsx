import React from 'react';
import { createRoot } from 'react-dom/client';
import { CustomerApp } from './app/CustomerApp';

const root = document.getElementById('customer-os-root');
if (!root) throw new Error('customer-os-root missing');
createRoot(root).render(<React.StrictMode><CustomerApp /></React.StrictMode>);
