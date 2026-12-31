import { useMutation, useQueryClient } from "@tanstack/react-query";
import usersApi from "../api/users.api";
import type {
  CreateUserPayload,
  UpdateUserPayload,
} from "../types/users.types";
import { useTranslation } from "react-i18next";

export function useCreateUser() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: CreateUserPayload) => usersApi.createUser(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["users"] });
      queryClient.invalidateQueries({ queryKey: ["users-stats"] });
    },
  });
}
export function useUpdateUser(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: UpdateUserPayload) =>
      usersApi.updateUser(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["users"] });
      queryClient.invalidateQueries({
        queryKey: ["user-data", id],
      });

      queryClient.invalidateQueries({ queryKey: ["users-stats"] });
    },
  });
}

export function useUpdateUserStatus(id: string | number) {
  const queryClient = useQueryClient();
  const { i18n } = useTranslation();
  return useMutation({
    mutationFn: (status: number) => usersApi.updateUserStatus(id, status),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["users"] });
      queryClient.invalidateQueries({
        queryKey: ["user-data", id, i18n.language],
      });
      queryClient.invalidateQueries({ queryKey: ["users-stats"] });
    },
  });
}

export function useUnlockSignIn(id: string | number) {
  return useMutation({ mutationFn: () => usersApi.unlockSignIn(id) });
}

export function useSaveExtraPermissions(id: string | number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ names, reason }: { names: string[]; reason: string }) => usersApi.saveExtraPermissions(id, names, reason),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["user-permissions", String(id)] });
      queryClient.invalidateQueries({ queryKey: ["activity-log"] });
    },
  });
}

export function useDeleteUser() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: number) => {
      return usersApi.delete(`/${id}`);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["users"] });
    },
  });
}
