import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseCheckbox from "@/core/components/ui/form/BaseCheckbox";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import type {
  ChecklistFormValues,
  ChecklistTaskFormValues,
} from "@/dashboard/ppms/types/ppms.types";
import { useGetTaskGroups } from "@/dashboard/settings/hooks/taskGroupsQueries";
import type { ChecklistTaskGroup } from "@/dashboard/settings/types/taskGroups.types";
import AddTaskGroup from "@/dashboard/settings/components/AdditionButtonsBar/AddTaskGroup";
import {
  Badge,
  Box,
  Button,
  Flex,
  Heading,
  HStack,
  Icon,
  Input,
  SimpleGrid,
  Text,
  Textarea,
  VStack,
} from "@chakra-ui/react";
import { useMemo, useRef, useState } from "react";
import { useFieldArray, useFormContext, useFormState } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { LuLayers, LuListChecks, LuPlus, LuSave } from "react-icons/lu";
import TaskItem from "./TaskItem";
import { VirtualizedList } from "@/core/utils/VirtualizedList";

export default function MaintenanceTasksSection() {
  const { t, i18n } = useTranslation("ppms");
  const currentLang = (i18n.language as "en" | "ar") || "en";
  const { control } = useFormContext<ChecklistFormValues>();
  const { errors } = useFormState({ control });
  const formRef = useRef<HTMLDivElement>(null);

  const { fields, append, remove, update } = useFieldArray({
    control,
    name: "tasks",
  });

  const { data: taskGroups, isLoading: loadingGroups } = useGetTaskGroups();

  // State management for adding / editing tasks
  const [taskNameEn, setTaskNameEn] = useState("");
  const [taskNameAr, setTaskNameAr] = useState("");
  const [taskDesc, setTaskDesc] = useState("");
  const [taskRequired, setTaskRequired] = useState(false);
  const [selectedGroupId, setSelectedGroupId] = useState<number | null>(null);
  const [groupError, setGroupError] = useState<string | null>(null);
  const [editingIndex, setEditingIndex] = useState<number | null>(null);

  const clearForm = () => {
    setTaskNameEn("");
    setTaskNameAr("");
    setTaskDesc("");
    setTaskRequired(false);
    setSelectedGroupId(null);
    setGroupError(null);
    setEditingIndex(null);
  };

  const groupOptions = useMemo(() => {
    if (!taskGroups) return [];
    const sorted = [...taskGroups].sort(
      (a, b) => (a.order ?? 0) - (b.order ?? 0),
    );
    return sorted.map((group) => ({
      label: `${group.name?.[currentLang] || group.name?.en || group.name?.ar} (#${group.order ?? 1})`,
      value: String(group.id),
    }));
  }, [taskGroups, currentLang]);

  const handleSaveTask = () => {
    if (!taskNameEn.trim()) return;

    if (!selectedGroupId) {
      setGroupError(
        t("tasks.group_required", { defaultValue: "Task group is required" }),
      );
      return;
    }

    const matchedGroup = taskGroups?.find(
      (g) => String(g.id) === String(selectedGroupId),
    );

    const taskValue: ChecklistTaskFormValues = {
      name: { en: taskNameEn.trim(), ar: taskNameAr.trim() || "" },
      description: taskDesc.trim() || "",
      required: taskRequired,
      task_group_id: Number(selectedGroupId),
      task_group: matchedGroup
        ? {
            id: matchedGroup.id,
            name: matchedGroup.name,
            order: matchedGroup.order,
          }
        : null,
    };

    if (editingIndex !== null) {
      update(editingIndex, taskValue);
    } else {
      append(taskValue);
    }

    clearForm();
  };

  const handleEditTask = (index: number) => {
    const task = fields[index];
    setTaskNameEn(task.name?.en || "");
    setTaskNameAr(task.name?.ar || "");
    setTaskDesc(task.description || "");
    setTaskRequired(!!task.required);
    setSelectedGroupId(
      task.task_group_id != null ? Number(task.task_group_id) : null,
    );
    setGroupError(null);
    setEditingIndex(index);
    formRef.current?.scrollIntoView({ behavior: "smooth" });
  };

  const handleSelectGroupForNewTask = (groupId: number | string | null) => {
    setSelectedGroupId(groupId != null ? Number(groupId) : null);
    setGroupError(null);
    formRef.current?.scrollIntoView({ behavior: "smooth" });
  };

  // Group tasks by task_group_id
  const groupedTasks = useMemo(() => {
    const groupsMap: Record<
      string,
      {
        id: string | number;
        group?: ChecklistTaskGroup;
        items: { task: ChecklistTaskFormValues; originalIndex: number }[];
      }
    > = {};

    const sortedGroups = taskGroups
      ? [...taskGroups].sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
      : [];

    sortedGroups.forEach((g) => {
      groupsMap[String(g.id)] = {
        id: g.id,
        group: g,
        items: [],
      };
    });

    const ungrouped: {
      task: ChecklistTaskFormValues;
      originalIndex: number;
    }[] = [];

    fields.forEach((field, originalIndex) => {
      const gid = field.task_group_id;
      if (gid && groupsMap[String(gid)]) {
        groupsMap[String(gid)].items.push({ task: field, originalIndex });
      } else if (gid) {
        if (!groupsMap[String(gid)]) {
          groupsMap[String(gid)] = {
            id: gid,
            group: field.task_group
              ? {
                  id: gid,
                  name: field.task_group.name,
                  order: field.task_group.order,
                }
              : undefined,
            items: [],
          };
        }
        groupsMap[String(gid)].items.push({ task: field, originalIndex });
      } else {
        ungrouped.push({ task: field, originalIndex });
      }
    });

    return {
      groups: Object.values(groupsMap),
      ungrouped,
    };
  }, [fields, taskGroups]);

  return (
    <BaseCard title={t("tasks.title")}>
      <Box pt="4" ref={formRef}>
        {/* Task input form */}
        <VStack
          alignItems="stretch"
          bg="gray.50"
          border="1px solid"
          borderColor="gray.200"
          p="4"
          rounded="lg"
          gap="4">
          {!loadingGroups && (!taskGroups || taskGroups.length === 0) && (
            <HStack
              justify="space-between"
              bg="orange.50"
              p={3}
              rounded="md"
              border="1px solid"
              borderColor="orange.200">
              <Text fontSize="xs" color="orange.800" fontWeight="medium">
                {t("tasks.no_groups_warning", {
                  defaultValue:
                    "No task groups found. Please create at least one task group to add tasks.",
                })}
              </Text>
              <PermissionGuard permission="settings.manage_task_groups">
                <AddTaskGroup />
              </PermissionGuard>
            </HStack>
          )}

          <SimpleGrid columns={{ base: 1, md: 3 }} gap={4}>
            <BaseField
              label={t("tasks.name_en")}
              error={(errors.tasks as any)?.message}>
              <Input
                value={taskNameEn}
                onChange={(e) => setTaskNameEn(e.target.value)}
                placeholder={t("tasks.name_placeholder_en")}
              />
            </BaseField>
            <BaseField label={t("tasks.name_ar")}>
              <Input
                value={taskNameAr}
                onChange={(e) => setTaskNameAr(e.target.value)}
                dir="rtl"
                placeholder={t("tasks.name_placeholder_ar")}
              />
            </BaseField>
            <BaseField
              label={`${t("tasks.task_group", { defaultValue: "Task Group" })} *`}
              error={groupError || undefined}>
              <BaseSelect
                autoSelectSingle
                options={groupOptions}
                loading={loadingGroups}
                placeholder={t("tasks.select_group", {
                  defaultValue: "Select Task Group",
                })}
                value={selectedGroupId != null ? [String(selectedGroupId)] : []}
                onValueChange={(details) => {
                  const val = details.value[0];
                  if (val && val !== "null") {
                    setSelectedGroupId(Number(val));
                    setGroupError(null);
                  } else {
                    setSelectedGroupId(null);
                  }
                }}
              />
            </BaseField>
          </SimpleGrid>

          <BaseField label={t("tasks.description")}>
            <Textarea
              value={taskDesc}
              onChange={(e) => setTaskDesc(e.target.value)}
              placeholder={t("tasks.description_placeholder")}
            />
          </BaseField>

          <HStack justifyContent="space-between">
            <BaseCheckbox
              checked={taskRequired}
              onCheckedChange={(details) => setTaskRequired(!!details.checked)}
              label={t("tasks.is_required")}
            />
            <HStack gap="2">
              {editingIndex !== null && (
                <Button
                  size="sm"
                  variant="outline"
                  onClick={clearForm}
                  type="button">
                  {t("actions.cancel")}
                </Button>
              )}
              <Button
                size="sm"
                onClick={handleSaveTask}
                type="button"
                disabled={!taskNameEn.trim() || !selectedGroupId}
                colorPalette={editingIndex !== null ? "blue" : "brand"}>
                {editingIndex !== null ? <LuSave /> : <LuPlus />}
                {editingIndex !== null
                  ? t("tasks.update_task", { defaultValue: "Update Task" })
                  : t("tasks.add_task")}
              </Button>
            </HStack>
          </HStack>
        </VStack>

        {/* Empty state */}
        {fields.length === 0 && (
          <Box p="4" pt="8" textAlign="center" color="gray.500" fontSize="sm">
            {t("tasks.no_tasks")}
          </Box>
        )}

        {/* Groups of Tasks list */}
        {fields.length > 0 && (
          <VStack alignItems="stretch" pt="6" gap={6}>
            <HStack justify="space-between" align="center">
              <Heading size="sm">
                {t("tasks.tasks_list")} ({fields.length})
              </Heading>
            </HStack>

            {/* Task Groups */}
            {/* {groupedTasks.groups.map( */}
            <VirtualizedList
              height="400px"
              itemHeight={60}
              items={groupedTasks.groups}
              renderItem={({ id: gid, group, items }) => {
                const groupName =
                  group?.name?.[currentLang] ||
                  group?.name?.en ||
                  group?.name?.ar ||
                  `${t("tasks.task_group")} #${group?.order ?? gid}`;

                if (items.length > 0)
                  return (
                    <>
                      <Box
                        top={0}
                        zIndex={1}
                        key={gid}
                        border="1px solid"
                        borderColor="gray.200"
                        rounded="lg"
                        overflow="hidden"
                        bg="white">
                        {/* Group Header */}
                        <HStack
                          justify="space-between"
                          p={3}
                          bg="gray.50"
                          borderBottom={items.length > 0 ? "1px solid" : "none"}
                          borderColor="gray.200">
                          <HStack gap={2}>
                            <Flex
                              rounded="full"
                              bg="brand.100"
                              w="7"
                              h="7"
                              align="center"
                              justify="center">
                              <Icon as={LuLayers} size="xs" color="brand.700" />
                            </Flex>
                            <Text
                              fontWeight="semibold"
                              fontSize="sm"
                              color="gray.800">
                              {groupName}
                            </Text>
                            {group?.order !== undefined && (
                              <Badge
                                variant="subtle"
                                colorPalette="blue"
                                size="sm">
                                #{group.order}
                              </Badge>
                            )}
                            <Badge variant="outline" size="sm">
                              {items.length}{" "}
                              {t("tasks.tasks_list", { defaultValue: "tasks" })}
                            </Badge>
                          </HStack>

                          <Button
                            size="xs"
                            variant="ghost"
                            colorPalette="brand"
                            type="button"
                            onClick={() => handleSelectGroupForNewTask(gid)}>
                            <LuPlus />
                            {t("tasks.add_task_to_group", {
                              defaultValue: "Add to group",
                            })}
                          </Button>
                        </HStack>

                        {/* Tasks in this group */}
                        {items.length > 0 ? (
                          <VStack align="stretch" p={3} gap={2}>
                            <VirtualizedList
                              height="400px"
                              itemHeight={60}
                              items={items}
                              renderItem={({ task, originalIndex }, idx) => (
                                <TaskItem
                                  key={
                                    fields[originalIndex]?.id || originalIndex
                                  }
                                  index={idx + 1}
                                  name={
                                    task.name?.[currentLang] ||
                                    task.name?.en ||
                                    task.name?.ar ||
                                    ""
                                  }
                                  description={task.description}
                                  required={task.required}
                                  onRemove={() => remove(originalIndex)}
                                  onEdit={() => handleEditTask(originalIndex)}
                                />
                              )}
                            />
                          </VStack>
                        ) : (
                          <Box
                            p={3}
                            textAlign="center"
                            color="gray.500"
                            fontSize="xs">
                            {t("tasks.no_tasks_in_group", {
                              defaultValue: "No tasks in this group yet.",
                            })}
                          </Box>
                        )}
                      </Box>
                    </>
                  );
              }}
            />

            {/* Ungrouped / General tasks */}
            {groupedTasks.ungrouped.length > 0 && (
              <Box
                border="1px solid"
                borderColor="gray.200"
                rounded="lg"
                overflow="hidden"
                bg="white">
                <HStack
                  justify="space-between"
                  p={3}
                  bg="gray.50"
                  borderBottom="1px solid"
                  borderColor="gray.200">
                  <HStack gap={2}>
                    <Flex
                      rounded="full"
                      bg="gray.200"
                      w="7"
                      h="7"
                      align="center"
                      justify="center">
                      <Icon as={LuListChecks} size="xs" color="gray.600" />
                    </Flex>
                    <Text fontWeight="semibold" fontSize="sm" color="gray.800">
                      {t("tasks.ungrouped_tasks", {
                        defaultValue: "General / Ungrouped Tasks",
                      })}
                    </Text>
                    <Badge variant="outline" size="sm">
                      {groupedTasks.ungrouped.length}{" "}
                      {t("tasks.tasks_list", { defaultValue: "tasks" })}
                    </Badge>
                  </HStack>
                  {/* 
                  <Button
                    size="xs"
                    variant="ghost"
                    colorPalette="brand"
                    type="button"
                    onClick={() => handleSelectGroupForNewTask(null)}>
                    <LuPlus />
                    {t("tasks.add_task", { defaultValue: "Add Task" })}
                  </Button> */}
                </HStack>

                <VStack align="stretch" p={3} gap={2}>
                  {groupedTasks.ungrouped.map(
                    ({ task, originalIndex }, idx) => (
                      <TaskItem
                        key={fields[originalIndex]?.id || originalIndex}
                        index={idx + 1}
                        name={
                          task.name?.[currentLang] ||
                          task.name?.en ||
                          task.name?.ar ||
                          ""
                        }
                        description={task.description}
                        required={task.required}
                        onRemove={() => remove(originalIndex)}
                        onEdit={() => handleEditTask(originalIndex)}
                      />
                    ),
                  )}
                </VStack>
              </Box>
            )}
          </VStack>
        )}
      </Box>
    </BaseCard>
  );
}
