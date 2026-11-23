import TopBar from "@/core/components/layout/pages/Topbar";
import { Container } from "@chakra-ui/react";
import { Outlet } from "react-router";
import { TabBar } from "../components/TabBar";
import ExportXLSX from "../components/ExportXLSX";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";

function Settings() {
  const { user } = useAuth();
  const isSuperAdmin = user?.data?.role === "super_admin";

  return (
    <Container>
      <TopBar
        title={"Settings"}
        description={"Configure global system settings and preferences"}>
        {isSuperAdmin && <ExportXLSX />}
      </TopBar>
      <TabBar />
      <Outlet />
    </Container>
  );
}

export default Settings;
