import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tsconfigPaths from "vite-tsconfig-paths";

const REACT =
  /node_modules[\\/](react|react-dom|scheduler|react-router|react-router-dom|use-sync-external-store)[\\/]/;
const CHAKRA =
  /node_modules[\\/](@chakra-ui[\\/]react|@ark-ui|@zag-js|@emotion|@pandacss|@floating-ui|@internationalized|stylis)[\\/]/;

export default defineConfig({
  plugins: [
    react({
      babel: {
        plugins: [["babel-plugin-react-compiler"]],
      },
    }),
    tsconfigPaths(),
  ],
  build: {
    rollupOptions: {
      output: {
        // PERF-FE-01 (P1-40): no catch-all vendor chunk. React and Chakra, which every
        // page needs, get stable chunks; every other library (charts, export, maps...)
        // is split by Rollup and loads with the lazy routes that use it.
        manualChunks(id) {
          if (!id.includes("node_modules")) return undefined;
          if (REACT.test(id)) return "vendor-react";
          if (CHAKRA.test(id)) return "vendor-chakra";
          return undefined;
        },
      },
    },
  },
});
