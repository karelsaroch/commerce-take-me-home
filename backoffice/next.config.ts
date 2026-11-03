import type { NextConfig } from 'next';

const nextConfig: NextConfig = {
  reactCompiler: true,
  reactStrictMode: true,
  output: 'standalone',
  poweredByHeader: false
};

export default nextConfig;
