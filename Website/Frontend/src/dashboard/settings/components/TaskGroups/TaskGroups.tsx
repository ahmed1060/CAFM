import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import i18n from "@/core/lib/i18n";
import { VirtualizedList } from "@/core/utils/VirtualizedList";
import { Badge, Box, Button, Flex, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import { FaPlus } from "react-icons/fa6";
import { LuLayers } from "react-icons/lu";
import ActionButtons from "../AssetCategoriesHierarchy/ActionButtons";
import AddTaskGroup from "../AdditionButtonsBar/AddTaskGroup";
import DeleteTaskGroup from "./DeleteTaskGroup";
import EditTaskGroup from "./EditTaskGroup";
import ViewTaskGroup from "./ViewTaskGroup";
import { useGetTaskGroups } from "../../hooks/taskGroupsQueries";
import type { ChecklistTaskGroup } from "../../types/taskGroups.types";

export default function TaskGroups() {
  const { t } = useTranslation(["settings"]);
  const currentLanguage = (i18n.language as "en" | "ar") || "en";

  const canManage = usePermissions().checkPermission("settings.manage_task_groups");
  const [isAddOpen, setIsAddOpen] = useState(false);
  const [selectedForView, setSelectedForView] = useState<ChecklistTaskGroup | null>(null);
  const [selectedForEdit, setSelectedForEdit] = useState<ChecklistTaskGroup | null>(null);
  const [selectedForDelete, setSelectedForDelete] = useState<ChecklistTaskGroup | null>(null);

  const { data: taskGroups, isLoading } = useGetTaskGroups();

  const sortedGroups = useMemo(() => {
    if (!taskGroups) return [];
    return [...taskGroups].sort((a, b) => (a.order ?? 0) - (b.order ?? 0));
  }, [taskGroups]);

  return isLoading ? (
    <BaseLoader minH="200px" w="full" />
  ) : (
    <BaseCard
      mt={4}
      title={
        <HStack justify="space-between" align="center" w="full">
          <HStack gap={2}>
            <Icon as={LuLayers} size="md" color="brand.700" />
            <VStack align="start" gap={0}>
              <Text fontSize="md" fontWeight="bold">
                {t("settings:task_groups.title", {
                  defaultValue: "Checklist Task Groups",
                })}
              </Text>
              <Text fontSize="xs" color="gray.500">
                {t("settings:task_groups.description", {
                  defaultValue:
                    "Organize checklist tasks into structured groups and define their sequence order.",
                })}
              </Text>
            </VStack>
          </HStack>

          <PermissionGuard permission="settings.manage_task_groups">
            <Button
              size="xs"
              variant="outline"
              onClick={() => setIsAddOpen(true)}
            >
              <FaPlus />
              {t("settings:task_groups.create_button", {
                defaultValue: "Add Task Group",
              })}
            </Button>
          </PermissionGuard>
        </HStack>
      }
    >
      {sortedGroups.length === 0 ? (
        <Box textAlign="center" py={8} px={4} bg="gray.50" rounded="md" mt={2}>
          <Text fontSize="sm" fontWeight="semibold" color="gray.600">
            {t("settings:task_groups.empty_title", {
              defaultValue: "No task groups found",
            })}
          </Text>
          <Text fontSize="xs" color="gray.500" mt={1}>
            {t("settings:task_groups.empty_desc", {
              defaultValue:
                "Create your first task group to organize tasks in checklists.",
            })}
          </Text>
          <Button
            size="xs"
            variant="solid"
            mt={3}
            onClick={() => setIsAddOpen(true)}
          >
            <FaPlus />
            {t("settings:task_groups.create_button", {
              defaultValue: "Add Task Group",
            })}
          </Button>
        </Box>
      ) : (
        <VirtualizedList
          items={sortedGroups}
          height={400}
          itemHeight={60}
          renderItem={(group: ChecklistTaskGroup) => {
            const primaryName =
              group.name?.[currentLanguage] ||
              group.name?.en ||
              group.name?.ar ||
              "";
            const secondaryName =
              currentLanguage === "en" ? group.name?.ar : group.name?.en;

            return (
              <HStack
                key={group.id}
                alignItems="center"
                justifyContent="space-between"
                w="full"
                bg="gray.50"
                p={3}
                mt={3}
                rounded="md"
              >
                <HStack gap={3} ps={1}>
                  <Flex
                    rounded="full"
                    bg="brand.100"
                    w="10"
                    h="10"
                    align="center"
                    justify="center"
                  >
                    <Icon as={LuLayers} size="sm" color="brand.700" />
                  </Flex>
                  <VStack align="start" gap={0.5}>
                    <HStack gap={2}>
                      <Text
                        fontWeight="semibold"
                        fontSize="sm"
                        color="gray.800"
                      >
                        {primaryName}
                      </Text>
                      <Badge variant="subtle" colorPalette="blue" size="sm">
                        {t("settings:task_groups.order", {
                          defaultValue: "Order",
                        })}
                        : #{group.order ?? 1}
                      </Badge>
                      {group.tasks_count !== undefined && (
                        <Badge variant="outline" size="sm">
                          {group.tasks_count}{" "}
                          {t("settings:task_groups.tasks", {
                            defaultValue: "tasks",
                          })}
                        </Badge>
                      )}
                    </HStack>
                    {secondaryName && (
                      <Text fontSize="xs" color="gray.500">
                        {secondaryName}
                      </Text>
                    )}
                  </VStack>
                </HStack>

                <ActionButtons
                  onView={{
                    onClick: () => setSelectedForView(group),
                  }}
                  onEdit={canManage ? { onClick: () => setSelectedForEdit(group) } : undefined}
                  onDelete={canManage ? { onClick: () => setSelectedForDelete(group) } : undefined}
                />
              </HStack>
            );
          }}
        />
      )}

      {/* Modals */}
      <AddTaskGroup
        isOpen={isAddOpen}
        setIsOpen={setIsAddOpen}
        showButton={false}
      />

      <ViewTaskGroup
        isOpen={!!selectedForView}
        setIsOpen={(open) => !open && setSelectedForView(null)}
        groupId={selectedForView?.id || null}
      />

      <EditTaskGroup
        isOpen={!!selectedForEdit}
        setIsOpen={(open) => !open && setSelectedForEdit(null)}
        group={selectedForEdit}
      />

      <DeleteTaskGroup
        isOpen={!!selectedForDelete}
        setIsOpen={(open) => !open && setSelectedForDelete(null)}
        group={selectedForDelete}
      />
    </BaseCard>
  );
}
