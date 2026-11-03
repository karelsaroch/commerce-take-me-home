import { defineConfig } from 'orval';

export default defineConfig({
  'price-service': {
    input: { target: '../docs/price-service-openapi.yaml' },
    output: {
      mode: 'tags',
      target: './src/api/price-service/endpoints',
      schemas: './src/api/price-service/model',
      namingConvention: 'kebab-case',
      client: 'fetch',
      override: {
        mutator: {
          path: './src/lib/api/price-service-fetch.ts',
          name: 'priceServiceFetch'
        }
      }
    }
  },
  'price-service-zod': {
    input: { target: '../docs/price-service-openapi.yaml' },
    output: {
      mode: 'tags',
      target: './src/api/price-service/endpoints',
      namingConvention: 'kebab-case',
      client: 'zod',
      fileExtension: '.zod.ts'
    }
  }
});
