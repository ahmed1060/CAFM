import { Box, Heading, HStack, Icon, Text } from "@chakra-ui/react";
import { GoGear } from "react-icons/go";
import SystemOverview from "../components/SystemOverview";
import AddCategory from "../components/AdditionButtonsBar/AddCategory";
import AddCategoryType from "../components/AdditionButtonsBar/AddCategoryType";
import AddSubcategory from "../components/AdditionButtonsBar/AddSubcategory";
import AddDepartment from "../components/AdditionButtonsBar/AddDepartment";
import AddTaskGroup from "../components/AdditionButtonsBar/AddTaskGroup";
import AssetHierarchy from "../components/AssetCategoriesHierarchy/AssetHierarchy";
import UserDepartments from "../components/Departments.tsx/UserDepartments";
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
      {/* categorys => types => subcategorys && department ACTIONS */}
      <HStack as="section" mt={4}>
        <AddCategory />
        <AddSubcategory />
        <AddCategoryType />
        <AddDepartment />
        <AddTaskGroup />
      </HStack>
      {/* categorys => types => subcategorys Section */}
      <AssetHierarchy />
      {/* departments Section */}
      <UserDepartments />
      {/* Groups Section */}
      <TaskGroups />
    </Box>
  );
}

export default SystemConfiguration;
