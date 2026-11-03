import { defineConfig } from 'orval';

export default defineConfig({
  bff: {
    input: { target: '../docs/bff-openapi.yaml' },
    output: {
      mode: 'tags',
      target: './src/api/bff/endpoints',
      schemas: './src/api/bff/model',
      namingConvention: 'kebab-case',
      client: 'fetch',
      override: {
        mutator: {
          path: './src/lib/api/bff-fetch.ts',
          name: 'bffFetch'
        }
      }
    }
  },
  'bff-zod': {
    input: { target: '../docs/bff-openapi.yaml' },
    output: {
      mode: 'tags',
      target: './src/api/bff/endpoints',
      namingConvention: 'kebab-case',
      client: 'zod',
      fileExtension: '.zod.ts'
    }
  }
});
