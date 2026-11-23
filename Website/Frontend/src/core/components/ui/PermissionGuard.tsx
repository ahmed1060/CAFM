import { useAuth } from "@/dashboard/auth/context/AuthProvider";

export const hasPermission = (
  permissions: string[] = [],
  required: string | string[],
) => {
  if (Array.isArray(required)) {
    return required.some((perm) => permissions.includes(perm));
  }
  return permissions.includes(required);
};

type PermissionGuardProps = {
  permission: string | string[];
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
