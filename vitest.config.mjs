import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

// Separate from vite.config.mjs so tests don't load the Laravel plugin. The Vue plugin compiles the
// components that component tests mount.
export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'node',
        include: ['tests/js/**/*.test.js'],
    },
});
