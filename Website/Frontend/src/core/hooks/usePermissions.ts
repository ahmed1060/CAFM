import { useAuth } from "@/dashboard/auth/context/AuthProvider";

export const usePermissions = () => {
  const { permissions } = useAuth();
  const checkPermission = (permission: string) => {
    return permissions?.includes(permission);
  };
  return {
    permissions,
    checkPermission,
  };
};
