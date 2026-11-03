const config = {
  singleAttributePerLine: true,
  singleQuote: true,
  jsxSingleQuote: true,
  semi: true,
  trailingComma: 'none',
  tabWidth: 2,
  printWidth: 80,
  plugins: [
    '@trivago/prettier-plugin-sort-imports',
    'prettier-plugin-tailwindcss'
  ],
  importOrderSeparation: true,
  importOrderSortSpecifiers: true,
  tailwindStylesheet: './src/app/globals.css'
};

export default config;
