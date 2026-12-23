/* eslint-disable react-refresh/only-export-components -- hasPermission is shared with hooks; a full reload on edit is fine */
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import type { Permission } from "@/core/permissions/permissions.generated";

export const hasPermission = (
  permissions: string[] = [],
  required: Permission | Permission[],
) => {
  if (Array.isArray(required)) {
    return required.some((perm) => permissions.includes(perm));
  }
  return permissions.includes(required);
};

type PermissionGuardProps = {
  permission: Permission | Permission[];
  children: React.ReactNode;
};

export const PermissionGuard = ({
  permission,
  children,
}: PermissionGuardProps) => {
  const { permissions = [], isLoading } = useAuth();

  if (isLoading) return null;

  if (!hasPermission(permissions, permission)) return null;

  return <>{children}</>;
};
