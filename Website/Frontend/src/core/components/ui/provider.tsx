"use client";

import { ChakraProvider, LocaleProvider } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { ColorModeProvider, type ColorModeProviderProps } from "./color-mode";
import theme from "@/core/Theme/theme";
import { Toaster } from "./toaster";

export function Provider(props: ColorModeProviderProps) {
  const { i18n } = useTranslation();
  return (
    <ChakraProvider value={theme}>
      {/* Menus, tabs and dialogs take their direction and arrow keys from here (A11Y-05). */}
      <LocaleProvider locale={i18n.language === "ar" ? "ar-EG-u-nu-latn" : "en-US"}>
        <ColorModeProvider {...props} />
        <Toaster />
      </LocaleProvider>
    </ChakraProvider>
  );
}
