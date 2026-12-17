import { defineConfig } from 'vite-plus';

// Keep Laravel's build and HMR plugins out of Node tests.
export default defineConfig({
    resolve: {
        tsconfigPaths: true,
    },
    test: {
        environment: 'node',
        include: ['resources/js/**/*.test.ts'],
    },
});
