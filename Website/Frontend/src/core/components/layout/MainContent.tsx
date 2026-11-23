import { Box } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { Outlet } from "react-router";
import Toolbar from "./Toolbar";

export default function MainContent() {
  const { i18n } = useTranslation();
  return (
    <Box
      w={{ base: "100%", lg: "calc(100% - 20em)" }}
      ml={{ base: "0", lg: i18n.language === "ar" ? "0" : "20em" }}
      mr={{ base: "0", lg: i18n.language === "ar" ? "20em" : "0" }}
      pb="6"
    >
      <Toolbar />
      <Outlet />
    </Box>
  );
}
