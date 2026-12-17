import { Box, Heading, HStack, Icon, Text } from "@chakra-ui/react";
import { LuUsersRound } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import AddDepartment from "../components/AdditionButtonsBar/AddDepartment";
import UserDepartments from "../components/Departments.tsx/UserDepartments";

/**
 * Departments have their own tab, so a company admin can manage their company's departments
 * without the system configuration page (P1-30).
 */
function DepartmentsSettings() {
  const { t } = useTranslation("settings");

  return (
    <Box>
      <Heading>
        <HStack>
          <Icon as={LuUsersRound} />
          <Text fontSize="xl">{t("departments.page_title")}</Text>
        </HStack>
        <Text fontSize="xs" color="gray.500">
          {t("departments.page_description")}
        </Text>
      </Heading>
      <PermissionGuard permission="departments.create">
        <HStack as="section" mt={4}>
          <AddDepartment />
        </HStack>
      </PermissionGuard>
      <UserDepartments />
    </Box>
  );
}

export default DepartmentsSettings;
