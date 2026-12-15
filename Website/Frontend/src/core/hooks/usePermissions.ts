import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import type { Permission } from "@/core/permissions/permissions.generated";

export const usePermissions = () => {
  const { permissions } = useAuth();
  const checkPermission = (permission: Permission) => {
    return permissions?.includes(permission);
  };
  return {
    permissions,
    checkPermission,
  };
};
