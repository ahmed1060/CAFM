import { defineSlotRecipe } from "@chakra-ui/react";

export const sidebarRecipe = defineSlotRecipe({
  slots: ["container", "nav", "navItem", "footer"],

  base: {
    container: {
      width: "320px",
      height: "100vh",
      backgroundColor: "white",
      borderInlineEndWidth: "1px",
      borderColor: "gray.200",
      pos: "fixed",
      display: "flex",
      flexDirection: "column",
      transition: "all 0.3s ease",
      "@media screen and (max-width: 1024px)": {
        zIndex: 999999,
        width: "100%",
        height: "100%",
        transform: "translateX(-100%)",
        // Closed, it is out of the tab order and not read out (A11Y-04).
        visibility: "hidden",
        transition: "transform 0.3s ease, visibility 0.3s",
      },
      "&.open": {
        transform: "translateX(0)",
        visibility: "visible",
        // Visible at once, or the focus cannot move into it.
        transition: "transform 0.3s ease, visibility 0s",
      },
    },

    nav: {
      flex: "1",
      padding: "3",
      display: "flex",
      flexDirection: "column",
      gap: "1",
      height: "fit-content",
      maxHeight: "100vh",
      overflowY: "auto",
    },

    navItem: {
      display: "flex",
      alignItems: "center",
      gap: "2",
      padding: "2",
      px: "4",
      borderRadius: "md",
      cursor: "pointer",
      transition: "all 0.2s",
      _hover: {
        backgroundColor: "gray.100",
      },
      color: "gray.700",
      "&.active": {
        backgroundColor: "blue.100",
        color: "blue.700",
        "& *": {
          color: "blue.700",
        },
      },
    },

    footer: {
      padding: "4",
      borderTopWidth: "1px",
      borderInlineEndWidth: "1px",
      borderColor: "gray.200",
    },
  },

  variants: {
    theme: {
      light: {},

      dark: {
        container: {
          backgroundColor: "gray.900",
          borderColor: "gray.700",
        },

        header: {
          color: "white",
          borderColor: "gray.700",
        },

        navItem: {
          color: "gray.300",

          _hover: {
            backgroundColor: "gray.800",
          },

          "&.active": {
            backgroundColor: "blue.900",
            color: "#1447e6",
          },
        },

        navText: {
          color: "gray.200",
        },

        navIcon: {
          color: "gray.400",
        },

        footer: {
          color: "gray.300",
          borderColor: "gray.700",
        },

        headerText: {
          color: "gray.100",
        },

        footerText: {
          color: "gray.400",
        },
      },
    },
  },

  defaultVariants: {
    theme: "light",
  },
});
