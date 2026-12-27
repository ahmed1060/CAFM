import TopBar from "@/core/components/layout/pages/Topbar";
import { Container } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { Outlet } from "react-router";
import { TabBar } from "../components/TabBar";
import ExportXLSX from "../components/ExportXLSX";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";

function Settings() {
  const { t } = useTranslation("settings");
  const { user } = useAuth();
  const isSuperAdmin = user?.data?.role === "super_admin";

  return (
    <Container>
      <TopBar
        title={t("header.title")}
        description={t("header.description")}>
        {isSuperAdmin && <ExportXLSX />}
      </TopBar>
      <TabBar />
      <Outlet />
    </Container>
  );
}

export default Settings;
