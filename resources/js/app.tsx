import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';

void createInertiaApp({
    resolve: (name) => import(`./pages/${name}.tsx`),
    progress: {
        color: '#F53003',
    },
});
