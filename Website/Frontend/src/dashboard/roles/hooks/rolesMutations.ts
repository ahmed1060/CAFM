import { useMutation, useQueryClient } from "@tanstack/react-query";
import rolesApi from "../api/roles.api";
import type { AssignRolePermissionsPayload } from "../types/roles.types";

export function useAssignRolePermissions(roleId: string | number | undefined) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (payload: AssignRolePermissionsPayload) => {
      if (roleId === undefined || roleId === "") {
        return Promise.reject(new Error("Missing role id"));
      }
      return rolesApi.assignRolePermissions(roleId, payload);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({
        queryKey: ["roles", roleId, "permissions"],
      });
    },
  });
}
