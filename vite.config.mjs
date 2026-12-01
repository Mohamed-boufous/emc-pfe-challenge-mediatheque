import { defineConfig } from 'vite';

export default defineConfig({
  publicDir: false,
  build: {
    outDir: 'public/build',
    rolldownOptions: {
      input: { app: 'assets/styles/app.css' },
      output: { assetFileNames: '[name][extname]' },
    },
  },
});
