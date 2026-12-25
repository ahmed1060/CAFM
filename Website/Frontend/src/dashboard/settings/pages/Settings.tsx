import { useTranslation } from "react-i18next";
import TopBar from "@/core/components/layout/pages/Topbar";
import { Container } from "@chakra-ui/react";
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
        title={t("page.title")}
        description={t("page.description")}>
        {isSuperAdmin && <ExportXLSX />}
      </TopBar>
      <TabBar />
      <Outlet />
    </Container>
  );
}

export default Settings;
