import '@inertiajs/core';
import type { SharedPageProps } from './modules/shared';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedPageProps;
    }
}
