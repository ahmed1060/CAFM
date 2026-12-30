import { useTranslation } from "react-i18next";
import { IoAlertCircleOutline } from "react-icons/io5";
import {
  LuChartColumn,
  LuGlobe,
  LuLayoutDashboard,
  LuWrench,
  LuClipboardList,
  LuFileText,
  LuShield,
  LuUsers,
  LuSettings,
  LuBuilding2,
  LuKeyRound,
  LuPackage,
  LuWarehouse,
} from "react-icons/lu";
import type { NavItem } from "../components/layout/Sidebar/Sidebar";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { useMemo } from "react";

export default function useSidebarItems() {
  const { t } = useTranslation("sidebar");
  const { permissions } = useAuth();

  const itemsList: NavItem[] = useMemo(
    () => [
      {
        id: "dashboard",
        path: "dashboard",
        label: t("dashboard"),
        icon: <LuLayoutDashboard />,
        permission: "dashboard.home.view",
      },
      {
        id: "analytics",
        path: "analytics",
        label: t("analytics"),
        icon: <LuChartColumn />,
        permission: "analytics.view",
      },

      {
        id: "clients",
        path: "clients",
        label: t("clients"),
        icon: <LuGlobe />,
        permission: "companies.view_list",
      },
      {
        id: "sites",
        path: "sites",
        label: t("sites"),
        icon: <LuBuilding2 />,
        permission: "sites.view_list",
      },

      {
        id: "assets",
        path: "assets",
        label: t("assets"),
        icon: <LuWrench />,
        permission: "assets.view_list",
      },
      {
        id: "parts-catalog",
        path: "parts-catalog",
        label: t("parts_catalog"),
        icon: <LuPackage />,
        permission: "spare_parts.manage",
      },
      {
        id: "warehouse",
        path: "warehouse",
        label: t("warehouse"),
        icon: <LuWarehouse />,
        permission: "warehouse.view",
      },
      {
        id: "open-ppms",
        path: "open-ppms",
        label: t("open_ppms"),
        icon: <LuFileText />,
        permission: "ppm.view_list",
      },
      {
        id: "ppm",
        path: "ppms",
        label: t("ppm"),
        icon: <LuClipboardList />,
        permission: "ppm.view_list",
      },
      {
        id: "safety",
        path: "safety",
        label: t("safety"),
        icon: <LuShield />,
        permission: "work_permits.view_list",
      },
      {
        id: "users",
        path: "users",
        label: t("users"),
        icon: <LuUsers />,
        permission: "users.view_list",
      },
      {
        id: "roles",
        path: "roles",
        label: t("roles"),
        icon: <LuKeyRound />,
        permission: "roles.view_permissions",
      },
      {
        id: "settings",
        path: "settings",
        label: t("settings"),
        icon: <LuSettings />,
        permission: "settings.view",
      },
      {
        id: "corrective-requests",
        path: "corrective-requests",
        label: t("corrective_requests"),
        icon: <IoAlertCircleOutline />,
        permission: "corrective_requests.view_list",
      },
    ],
    [t],
  );

  const filteredItemsList = useMemo(() => {
    return itemsList.filter((item) => {
      if (!item.permission) return true;
      return permissions?.includes(item.permission);
    });
  }, [itemsList, permissions]);

  return {
    itemsList: filteredItemsList,
  };
}
