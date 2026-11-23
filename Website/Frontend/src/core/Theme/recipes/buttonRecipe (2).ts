import { defineRecipe } from "@chakra-ui/react";

export const buttonRecipe = defineRecipe({
  className: "base-button",
  base: {
    borderRadius: "lg",
    colorPalette: "brand",
  },
  variants: {
    variant: {
      solid: {
        className: "solid-button",
        bg: "colorPalette.600",
        color: "white",
        _hover: {
          bg: "colorPalette.700",
        },
      },
    },
  },
  defaultVariants: {
    variant: "solid",
  },
});
