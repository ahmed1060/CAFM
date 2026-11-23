export interface Role {
  id: number;
  name: string;
  guard_name: string;
  can_sync_permissions: boolean;
}

export interface Permission {
  id: number;
  name: string;
  guard_name: string;
  group: string;
}

export type AssignRolePermissionsPayload = {
  permission_names: string[];
};
