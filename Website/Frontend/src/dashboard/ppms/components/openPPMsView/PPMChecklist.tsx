import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { Badge, Box, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuClipboardList } from "react-icons/lu";
import { useMemo } from "react";
import { useParams } from "react-router";
import { useTranslation } from "react-i18next";
import {
  useGetOpenPPM,
  useGetOpenPPMWorkeOrders,
} from "../../hooks/ppmsQueries";
import { buildTaskGroups, type Lang } from "./groupTasks";
import PPMTaskItem from "./PPMTaskItem";

export default function PPMChecklist() {
  const { t, i18n } = useTranslation("ppms");
  const lang = (i18n.language as Lang) || "en";
  const ppmId = Number(useParams().id);

  const { data: ppmData, isLoading: loadingPPM } = useGetOpenPPM(ppmId);
  const { data: woData, isLoading: loadingWO } =
    useGetOpenPPMWorkeOrders(ppmId);

  const ppm = ppmData?.data?.data;
  const workOrders = woData?.data?.data;

  const groups = useMemo(
    () =>
      buildTaskGroups({
        taskGroups: ppm?.task_groups,
        tasks:
          workOrders ||
          ppm?.tasks ||
          ppm?.checklists?.flatMap((c) => c.maintenance_tasks),
        lang,
        groupLabel: t("tasks.task_group", { defaultValue: "Group" }),
        ungroupedLabel: t("tasks.ungrouped_tasks", {
          defaultValue: "General Tasks",
        }),
      }),
    [ppm, workOrders, lang, t],
  );

  const totalCount = groups.reduce((sum, g) => sum + g.items.length, 0);

  return (
    <BaseCard
      rounded="xl"
      w="full"
      title={
        <HStack>
          <Icon size="md" as={LuClipboardList} />
          <Text>{t("view.ppm_checklist", { count: totalCount })}</Text>
        </HStack>
      }>
      {loadingPPM || loadingWO ? (
        <BaseLoader />
      ) : groups.length === 0 ? (
        <Box p={4} textAlign="center" color="gray.500" fontSize="sm">
          {t("tasks.no_tasks_defined", { defaultValue: "No tasks defined." })}
        </Box>
      ) : (
        <VStack align="stretch" gap={5} pt={4}>
          {groups.map((group) => (
            <VStack key={group.id} align="stretch" gap={3}>
              <HStack gap={2}>
                <Text fontWeight="semibold" fontSize="sm">
                  {group.name}
                </Text>
                <Badge variant="outline" size="sm">
                  {group.items.length}
                </Badge>
              </HStack>

              {group.items.map((task, index) => (
              
                <PPMTaskItem
                  key={task.id}
                  task={task}
                  lang={lang}
                  order={index}
                />
              ))}
            </VStack>
          ))}
        </VStack>
      )}
    </BaseCard>
  );
}
