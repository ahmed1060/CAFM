import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { labelled } from "@/core/utils/enumLabels";

export const usersRolesOptions: BaseSelectOptionsType[] = [
  { label: "Admin", value: "admin" },
  { label: "Site Manager", value: "site_manager" },
  { label: "Supervisor", value: "supervisor" },
  { label: "Store Keeper", value: "store_keeper" },
  { label: "Technician", value: "technician" },
  { label: "Client", value: "client_user" },
];

export const usersStatusesOptions: BaseSelectOptionsType[] = labelled("user_status", [
  { label: "Active", value: 1 },
  { label: "Inactive", value: 2 },
  { label: "Suspended", value: 3 },
]);

export enum UserRole {
  site_manager = "blue",
  super_admin = "orange",
  admin = "purple",
  supervisor = "cyan",
  store_keeper = "yellow",
  technician = "green",
  client_user = "gray",
}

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
    value: "store_keeper",
    label: "Store Keeper",
    description: "Keep the spare parts of a site: count, receive and issue",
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

// `key` names the description in users.json (edit_user.status.<key>_desc).
export const StatusOptions = labelled("user_status", [
  {
    value: 1,
    key: "active",
    label: "Active",
    description: "User can log in and access the system.",
    color: "green",
    dot: "#22c55e",
  },
  {
    value: 2,
    key: "inactive",
    label: "Inactive",
    description: "Account is disabled. User cannot log in.",
    color: "gray",
    dot: "#94a3b8",
  },
  {
    value: 3,
    key: "suspended",
    label: "Suspended",
    description: "Account suspended pending review.",
    color: "red",
    dot: "#ef4444",
  },
], "label", { extra: { key: "", description: "", dot: "#94a3b8" } });
