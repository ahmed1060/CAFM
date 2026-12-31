import { Box } from "@chakra-ui/react";
import { Outlet } from "react-router";
import Toolbar from "./Toolbar";

export default function MainContent() {
  return (
    <Box
      as="main"
      id="main"
      tabIndex={-1}
      outline="none"
      w={{ base: "100%", lg: "calc(100% - 20em)" }}
      ms={{ base: "0", lg: "20em" }}
      pb="6"
    >
      <Toolbar />
      <Outlet />
    </Box>
  );
}
