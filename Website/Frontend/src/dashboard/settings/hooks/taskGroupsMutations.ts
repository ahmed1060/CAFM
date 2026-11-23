import { useMutation, useQueryClient } from "@tanstack/react-query";
import checklistTaskGroupsApi from "../api/taskGroups.api";
import type {
  CreateTaskGroupPayload,
  UpdateTaskGroupPayload,
} from "../types/taskGroups.types";

export function useAddTaskGroup() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: CreateTaskGroupPayload) =>
      checklistTaskGroupsApi.post("", payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklist-task-groups"] });
    },
  });
}

export function useUpdateTaskGroup(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: UpdateTaskGroupPayload) =>
      checklistTaskGroupsApi.put(`/${id}`, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklist-task-groups"] });
    },
  });
}

export function useDeleteTaskGroup(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: () => checklistTaskGroupsApi.delete(`/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["checklist-task-groups"] });
    },
  });
}
