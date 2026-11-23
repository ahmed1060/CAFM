import { createSystem, defaultConfig, defineConfig } from "@chakra-ui/react";
import { recipes } from "./recipes";
import { colors } from "./colors";
import { sidebarRecipe } from "./slotRecipes/sidebarRecipe";
const config = defineConfig({
  globalCss: {
    body: {
      bg: "bg.content",
    },
  },
  theme: {
    tokens: {
      colors,
    },
    semanticTokens: {
      colors: {
        bg: {
          content: {
            value: {
              base: "#F9FAFB",
              _dark: "#111827",
            },
          },
        },
      },
    },
    recipes,
    slotRecipes: {
      sidebar: sidebarRecipe,
    },
  },
});

const theme = createSystem(defaultConfig, config);
export default theme;
