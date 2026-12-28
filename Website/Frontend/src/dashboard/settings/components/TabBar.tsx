import { HStack, Icon } from "@chakra-ui/react";
import type { ElementType } from "react";
import { useTranslation } from "react-i18next";
import { LuFolderTree, LuLayers, LuSettings, LuUsersRound } from "react-icons/lu";
import { NavLink } from "react-router-dom";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import type { Permission } from "@/core/permissions/permissions.generated";

const tabs: { to: string; label: string; icon: ElementType; permission: Permission }[] = [
  { to: "/settings/general", label: "tabs.general", icon: LuSettings, permission: "settings.general" },
  { to: "/settings/asset-categories", label: "tabs.asset_categories", icon: LuFolderTree, permission: "settings.configuration" },
  { to: "/settings/task-groups", label: "tabs.task_groups", icon: LuLayers, permission: "settings.configuration" },
  { to: "/settings/departments", label: "tabs.departments", icon: LuUsersRound, permission: "departments.view_list" },
];

/** One tab for each subject. */
export const TabBar = () => {
  const { t } = useTranslation("settings");
  return (
    <HStack as="nav" borderBottom="1px solid" borderColor="gray.200" fontSize="sm" mb={4} overflowX="auto">
      {tabs.map((tab) => (
        <PermissionGuard key={tab.to} permission={tab.permission}>
          <NavLink
            to={tab.to}
            style={({ isActive }) => ({
              display: "flex",
              alignItems: "center",
              gap: "8px",
              padding: "8px 16px",
              whiteSpace: "nowrap",
              color: isActive ? "var(--chakra-colors-brand-600)" : "inherit",
              borderBottom: isActive ? "2px solid var(--chakra-colors-brand-600)" : "2px solid transparent",
              textDecoration: "none",
            })}>
            <Icon as={tab.icon} />
            {t(tab.label)}
          </NavLink>
        </PermissionGuard>
      ))}
    </HStack>
  );
};
