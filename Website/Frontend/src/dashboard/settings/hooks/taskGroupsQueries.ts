import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import checklistTaskGroupsApi from "../api/taskGroups.api";
import type { ChecklistTaskGroup } from "../types/taskGroups.types";

export function useGetTaskGroups() {
  const { i18n } = useTranslation();
  return useQuery<ChecklistTaskGroup[]>({
    queryKey: ["checklist-task-groups", i18n.language],
    queryFn: async () => {
      const res = await checklistTaskGroupsApi.get<any>("");
      const raw = res?.data;
      if (Array.isArray(raw)) {
        return raw;
      }
      if (Array.isArray(raw?.data)) {
        return raw.data;
      }
      return [];
    },
  });
}

export function useGetTaskGroup(id: string | number | undefined) {
  return useQuery<ChecklistTaskGroup>({
    queryKey: ["checklist-task-groups", id],
    queryFn: async () => {
      const res = await checklistTaskGroupsApi.get<any>(`/${id}`);
      const raw = res?.data;
      if (raw?.data) {
        return raw.data;
      }
      return raw;
    },
    enabled: id !== undefined && id !== "",
  });
}
