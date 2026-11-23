import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { Badge, Box, Button, HStack, SimpleGrid, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetTaskGroup } from "../../hooks/taskGroupsQueries";

interface ViewTaskGroupProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  groupId: string | number | null;
}

export default function ViewTaskGroup({
  isOpen,
  setIsOpen,
  groupId,
}: ViewTaskGroupProps) {
  const { t } = useTranslation(["settings"]);
  const { data: group, isLoading } = useGetTaskGroup(
    isOpen && groupId ? groupId : undefined
  );

  return (
    <BaseDialog
      title={t("settings:task_groups.details_title", {
        defaultValue: "Task Group Details",
      })}
      description={t("settings:task_groups.description", {
        defaultValue: "View task group details and sequence order.",
      })}
      open={isOpen}
      onOpenChange={(details) => setIsOpen(details.open)}
    >
      {isLoading ? (
        <BaseLoader minH="140px" />
      ) : group ? (
        <VStack align="stretch" gap={4} py={2}>
          <SimpleGrid columns={{ base: 1, sm: 2 }} gap={4}>
            <Box bg="gray.50" p={3} rounded="md">
              <Text fontSize="xs" color="gray.500" fontWeight="medium">
                {t("settings:task_groups.name_en", {
                  defaultValue: "Group Name (English)",
                })}
              </Text>
              <Text fontSize="sm" fontWeight="semibold" color="gray.800" mt={1}>
                {group.name?.en || "-"}
              </Text>
            </Box>

            <Box bg="gray.50" p={3} rounded="md">
              <Text fontSize="xs" color="gray.500" fontWeight="medium">
                {t("settings:task_groups.name_ar", {
                  defaultValue: "Group Name (Arabic)",
                })}
              </Text>
              <Text fontSize="sm" fontWeight="semibold" color="gray.800" mt={1}>
                {group.name?.ar || "-"}
              </Text>
            </Box>
          </SimpleGrid>

          <HStack justify="space-between" bg="gray.50" p={3} rounded="md">
            <Text fontSize="xs" color="gray.500" fontWeight="medium">
              {t("settings:task_groups.order", { defaultValue: "Order" })}
            </Text>
            <Badge variant="subtle" colorPalette="blue">
              #{group.order ?? 1}
            </Badge>
          </HStack>

          {group.tasks_count !== undefined && (
            <HStack justify="space-between" bg="gray.50" p={3} rounded="md">
              <Text fontSize="xs" color="gray.500" fontWeight="medium">
                {t("settings:task_groups.tasks_count", {
                  defaultValue: "Assigned Tasks",
                })}
              </Text>
              <Badge variant="outline">{group.tasks_count}</Badge>
            </HStack>
          )}

          <HStack justifyContent="flex-end" mt={4}>
            <Button
              variant="outline"
              size="sm"
              onClick={() => setIsOpen(false)}
            >
              {t("settings:forms.common.cancel", { defaultValue: "Close" })}
            </Button>
          </HStack>
        </VStack>
      ) : null}
    </BaseDialog>
  );
}
