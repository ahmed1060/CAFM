import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";

export const usersRolesOptions: BaseSelectOptionsType[] = [
  { label: "Admin", value: "admin" },
  { label: "Site Manager", value: "site_manager" },
  { label: "Supervisor", value: "supervisor" },
  { label: "Technician", value: "technician" },
  { label: "Client", value: "client_user" },
];

export const usersStatusesOptions: BaseSelectOptionsType[] = [
  { label: "Active", value: 1 },
  { label: "Inactive", value: 2 },
  { label: "Suspended", value: 3 },
];

export enum UserRole {
  site_manager = "blue",
  super_admin = "orange",
  admin = "purple",
  supervisor = "cyan",
  technician = "green",
  client_user = "gray",
}

export const statusMap: Record<number, string> = {
  1: "Active",
  2: "Inactive",
  3: "Suspended",
};

export const statusColorMap: Record<number, string> = {
  1: "green",
  2: "gray",
  3: "orange",
};

export const UserRoles = [
  {
    value: "admin",
    label: "Admin",
    description: "Manage company operations and settings",
  },
  {
    value: "site_manager",
    label: "Site Manager",
    description: "Oversee site operations and teams",
  },
  {
    value: "supervisor",
    label: "Supervisor",
    description: "Manage technicians and work orders",
  },
  {
    value: "technician",
    label: "Technician",
    description: "Execute maintenance tasks",
  },
  {
    value: "client_user",
    label: "Client",
    description: "Submit and track requests only",
  },
];

export const StatusOptions = [
  {
    value: 1,
    label: "ACTIVE",
    description: "User can log in and access the system.",
    color: "green",
    dot: "#22c55e",
  },
  {
    value: 2,
    label: "INACTIVE",
    description: "Account is disabled. User cannot log in.",
    color: "gray",
    dot: "#94a3b8",
  },
  {
    value: 3,
    label: "SUSPENDED",
    description: "Account suspended pending review.",
    color: "red",
    dot: "#ef4444",
  },
];
