import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import tsconfigPaths from "vite-tsconfig-paths";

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
        manualChunks(id) {
          if (id.includes("node_modules")) {
            if (id.includes("recharts") || id.includes("@chakra-ui/charts")) {
              return "vendor-visuals";
            }
            if (id.includes("react-icons")) {
              return "vendor-icons";
            }

            return "vendor-main";
          }
        },
      },
    },
  },
});
