import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { Box, Heading, HStack, Icon, Text } from "@chakra-ui/react";
import { GoGear } from "react-icons/go";
import SystemOverview from "../components/SystemOverview";
import AddCategory from "../components/AdditionButtonsBar/AddCategory";
import AddCategoryType from "../components/AdditionButtonsBar/AddCategoryType";
import AddSubcategory from "../components/AdditionButtonsBar/AddSubcategory";
import AddTaskGroup from "../components/AdditionButtonsBar/AddTaskGroup";
import AssetHierarchy from "../components/AssetCategoriesHierarchy/AssetHierarchy";
import TaskGroups from "../components/TaskGroups/TaskGroups";

import { useTranslation } from "react-i18next";

function SystemConfiguration() {
  const { t } = useTranslation("settings");

  return (
    <Box>
      <Heading>
        <HStack>
          <Icon as={GoGear} />
          <Text fontSize="xl">{t("header.title")}</Text>
        </HStack>
        <Text fontSize="xs" color="gray.500">
          {t("header.description")}
        </Text>
      </Heading>
      <SystemOverview />
      {/* categorys => types => subcategorys ACTIONS (departments have their own tab) */}
      <HStack as="section" mt={4} flexWrap="wrap">
        <PermissionGuard permission="settings.manage_categories">
          <AddCategory />
          <AddSubcategory />
          <AddCategoryType />
        </PermissionGuard>
        <PermissionGuard permission="settings.manage_task_groups">
          <AddTaskGroup />
        </PermissionGuard>
      </HStack>
      {/* categorys => types => subcategorys Section */}
      <AssetHierarchy />
      {/* Groups Section */}
      <TaskGroups />
    </Box>
  );
}

export default SystemConfiguration;
