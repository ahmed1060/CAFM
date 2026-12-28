import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import i18n from "@/core/lib/i18n";
import { Box, Button, HStack, Table, Text } from "@chakra-ui/react";
import { useMemo, useState } from "react";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import { LuPlus } from "react-icons/lu";
import ActionButtons from "../ActionButtons";
import { matchesName } from "../AssetCategories/categoryNodes";
import SettingsSearch from "../SettingsSearch";
import AddTaskGroup from "./AddTaskGroup";
import DeleteTaskGroup from "./DeleteTaskGroup";
import EditTaskGroup from "./EditTaskGroup";
import ViewTaskGroup from "./ViewTaskGroup";
import { useGetTaskGroups } from "../../hooks/taskGroupsQueries";
import type { ChecklistTaskGroup } from "../../types/taskGroups.types";

export default function TaskGroups() {
  const { t } = useTranslation(["settings"]);
  const currentLanguage = (i18n.language as "en" | "ar") || "en";

  const canManage = usePermissions().checkPermission("settings.manage_task_groups");
  const [search, setSearch] = useState("");
  const [isAddOpen, setIsAddOpen] = useState(false);
  const [selectedForView, setSelectedForView] = useState<ChecklistTaskGroup | null>(null);
  const [selectedForEdit, setSelectedForEdit] = useState<ChecklistTaskGroup | null>(null);
  const [selectedForDelete, setSelectedForDelete] = useState<ChecklistTaskGroup | null>(null);

  const { data: taskGroups, isLoading } = useGetTaskGroups();

  const shownGroups = useMemo(
    () =>
      (taskGroups ?? [])
        .filter((group) => matchesName(group.name, search))
        .sort((a, b) => (a.order ?? 0) - (b.order ?? 0)),
    [taskGroups, search],
  );

  return (
    <BaseCard>
      <HStack justify="space-between" gap={3} flexWrap="wrap" py={4}>
        <SettingsSearch value={search} onChange={setSearch} label={t("settings:task_groups.search")} />
        <PermissionGuard permission="settings.manage_task_groups">
          <Button size="sm" onClick={() => setIsAddOpen(true)}>
            <LuPlus />
            {t("settings:task_groups.create_button")}
          </Button>
        </PermissionGuard>
      </HStack>

      {isLoading ? (
        <BaseLoader minH="200px" w="full" />
      ) : shownGroups.length === 0 ? (
        <Box textAlign="center" py={8}>
          <Text fontSize="sm" color="fg.muted">
            {search.trim() !== ""
              ? t("settings:list.no_match", { search: search.trim() })
              : t("settings:task_groups.empty_desc")}
          </Text>
        </Box>
      ) : (
        <Table.ScrollArea borderWidth="1px" borderColor="border.muted" rounded="md">
          <Table.Root size="sm" minW="480px">
            <Table.Header>
              <Table.Row>
                <Table.ColumnHeader w="90px">{t("settings:task_groups.order")}</Table.ColumnHeader>
                <Table.ColumnHeader>{t("settings:task_groups.group")}</Table.ColumnHeader>
                <Table.ColumnHeader w="120px">{t("settings:task_groups.tasks_column")}</Table.ColumnHeader>
                <Table.ColumnHeader w="130px" />
              </Table.Row>
            </Table.Header>
            <Table.Body>
              {shownGroups.map((group) => {
                const name = group.name?.[currentLanguage] || group.name?.en || group.name?.ar || "";
                return (
                  <Table.Row key={group.id}>
                    <Table.Cell>{group.order ?? 1}</Table.Cell>
                    <Table.Cell fontWeight="semibold">{name}</Table.Cell>
                    <Table.Cell>{group.tasks_count ?? "—"}</Table.Cell>
                    <Table.Cell>
                      <HStack justify="flex-end">
                        <ActionButtons
                          name={name}
                          onView={{ onClick: () => setSelectedForView(group) }}
                          onEdit={canManage ? { onClick: () => setSelectedForEdit(group) } : undefined}
                          onDelete={canManage ? { onClick: () => setSelectedForDelete(group) } : undefined}
                        />
                      </HStack>
                    </Table.Cell>
                  </Table.Row>
                );
              })}
            </Table.Body>
          </Table.Root>
        </Table.ScrollArea>
      )}

      {/* Modals */}
      <AddTaskGroup isOpen={isAddOpen} setIsOpen={setIsAddOpen} showButton={false} />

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
