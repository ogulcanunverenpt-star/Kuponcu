import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Builds a single IIFE-free ES module and stylesheet into Laravel's public assets.
// emptyOutDir stays false: public/assets also holds the hand-written app.css and app.js.
export default defineConfig({
    plugins: [react()],
    build: {
        outDir: '../../public/assets',
        emptyOutDir: false,
        rollupOptions: {
            input: 'src/main.tsx',
            output: {
                entryFileNames: 'lineup-board.js',
                assetFileNames: 'lineup-board[extname]',
            },
        },
    },
});
