import nextVitals from 'eslint-config-next/core-web-vitals';
import nextTs from 'eslint-config-next/typescript';
import { defineConfig, globalIgnores } from 'eslint/config';

const NO_MANUAL_MEMO = [
  {
    selector:
      "CallExpression[callee.name='useMemo'], CallExpression[callee.name='useCallback'], CallExpression[callee.name='memo']",
    message:
      'React Compiler is enabled and memoizes automatically. Remove useMemo, useCallback and memo.'
  }
];

const NO_LONG_DASH = [
  {
    selector: 'Literal[value=/[—–]/]',
    message: 'Use a hyphen, comma or full stop instead of an em or en dash.'
  },
  {
    selector: 'JSXText[value=/[—–]/]',
    message: 'Use a hyphen, comma or full stop instead of an em or en dash.'
  },
  {
    selector: 'TemplateElement[value.raw=/[—–]/]',
    message: 'Use a hyphen, comma or full stop instead of an em or en dash.'
  }
];

export default defineConfig([
  ...nextVitals,
  ...nextTs,
  {
    files: ['src/**/*.{ts,tsx}'],
    rules: {
      'no-restricted-imports': [
        'error',
        {
          patterns: [
            {
              group: ['../*'],
              message: 'Use @/ instead of relative parent imports.'
            }
          ]
        }
      ],
      'no-restricted-syntax': ['error', ...NO_MANUAL_MEMO, ...NO_LONG_DASH]
    }
  },
  globalIgnores([
    '.next/**',
    'out/**',
    'node_modules/**',
    '.yarn/**',
    'next-env.d.ts',
    'src/api/**'
  ])
]);
