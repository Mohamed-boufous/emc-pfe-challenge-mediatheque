import { defineConfig } from 'vite';

export default defineConfig({
  base: '/build/',
  publicDir: false,
  build: {
    outDir: 'public/build',
    rolldownOptions: {
      input: {
        app: 'assets/styles/app.css',
        admin: 'assets/styles/admin.css',
      },
      output: { assetFileNames: '[name][extname]' },
    },
  },
});
