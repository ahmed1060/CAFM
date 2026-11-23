import { useQuery } from "@tanstack/react-query";
import rolesApi from "../api/roles.api";
import permissionsApi from "../api/permissions.api";
import type { GeneralResponseType } from "@/core/types/types";
import type { Permission, Role } from "../types/roles.types";

export function useGetRoles() {
  return useQuery({
    queryKey: ["roles"],
    queryFn: () =>
      rolesApi.get<GeneralResponseType<{ data: Role[] }>>(""),
  });
}

export function useGetRolePermissions(roleId: string | number | undefined) {
  return useQuery({
    queryKey: ["roles", roleId, "permissions"],
    queryFn: () =>
      rolesApi.get<GeneralResponseType<Permission[]>>(`/${roleId}/permissions`),
    enabled: roleId !== undefined && roleId !== "",
  });
}

export function useGetPermissions() {
  return useQuery({
    queryKey: ["permissions"],
    queryFn: () => permissionsApi.get<GeneralResponseType<Permission[]>>(""),
  });
}
