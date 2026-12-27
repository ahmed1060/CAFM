import { Box } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuUsersRound } from "react-icons/lu";
import DepartmentsList from "../components/DepartmentsList/DepartmentsList";
import SettingsHeading from "../components/SettingsHeading";

/**
 * Departments have their own tab, so a company admin can manage their company's departments
 * without the super admin's settings (P1-30).
 */
export default function DepartmentsSettings() {
  const { t } = useTranslation("settings");
  return (
    <Box>
      <SettingsHeading
        icon={LuUsersRound}
        title={t("departments.page_title")}
        description={t("departments.page_description")}
      />
      <DepartmentsList />
    </Box>
  );
}
