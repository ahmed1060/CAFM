import { HStack, Icon } from "@chakra-ui/react";
import { LuSettings, LuUsersRound } from "react-icons/lu";
import { GrSettingsOption } from "react-icons/gr";
import { NavLink } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";

export const TabBar = () => {
  const { t } = useTranslation("settings");
  return (
    <HStack
      as="nav"
      borderBottom="1px solid"
      borderColor="gray.200"
      fontSize="sm"
      overflowX="auto"
      whiteSpace="nowrap"
      mb={4}>
      <PermissionGuard permission="settings.general">
        <NavLink
          to="/settings/general"
          style={({ isActive }) => ({
            display: "flex",
            alignItems: "center",
            gap: "8px",
            padding: "8px 16px",
            color: isActive ? "var(--chakra-colors-brand-600)" : "inherit",
            borderBottom: isActive
              ? "2px solid var(--chakra-colors-brand-600)"
              : "2px solid transparent",
            textDecoration: "none",
          })}>
          <Icon as={LuSettings} />
          {t("tabs.general")}
        </NavLink>
      </PermissionGuard>
      <PermissionGuard permission="settings.configuration">
        <NavLink
          to="/settings/configuration"
          style={({ isActive }) => ({
            display: "flex",
            alignItems: "center",
            gap: "8px",
            padding: "8px 16px",
            color: isActive ? "var(--chakra-colors-brand-600)" : "inherit",
            borderBottom: isActive
              ? "2px solid var(--chakra-colors-brand-600)"
              : "2px solid transparent",
            textDecoration: "none",
          })}>
          <Icon as={GrSettingsOption} />
          {t("tabs.configuration")}
        </NavLink>
      </PermissionGuard>
      <PermissionGuard permission="departments.view_list">
        <NavLink
          to="/settings/departments"
          style={({ isActive }) => ({
            display: "flex",
            alignItems: "center",
            gap: "8px",
            padding: "8px 16px",
            color: isActive ? "var(--chakra-colors-brand-600)" : "inherit",
            borderBottom: isActive
              ? "2px solid var(--chakra-colors-brand-600)"
              : "2px solid transparent",
            textDecoration: "none",
          })}>
          <Icon as={LuUsersRound} />
          {t("tabs.departments")}
        </NavLink>
      </PermissionGuard>
    </HStack>
  );
};
