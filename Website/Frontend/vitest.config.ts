import { defineConfig, mergeConfig } from "vitest/config";
import viteConfig from "./vite.config";

// P1-36: unit and component tests (Vitest + Testing Library), one per fixed web bug to start.
export default mergeConfig(
  viteConfig,
  defineConfig({
    test: {
      environment: "jsdom",
      include: ["src/**/*.test.{ts,tsx}"],
      restoreMocks: true,
    },
  }),
);
