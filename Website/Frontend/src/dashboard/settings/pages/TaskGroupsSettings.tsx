import { Box } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuLayers } from "react-icons/lu";
import SettingsHeading from "../components/SettingsHeading";
import TaskGroups from "../components/TaskGroups/TaskGroups";

/** The groups that checklist tasks are sorted into. */
export default function TaskGroupsSettings() {
  const { t } = useTranslation("settings");
  return (
    <Box>
      <SettingsHeading icon={LuLayers} title={t("tabs.task_groups")} description={t("task_groups.description")} />
      <TaskGroups />
    </Box>
  );
}
