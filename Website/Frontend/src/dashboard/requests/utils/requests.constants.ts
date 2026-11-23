import type { PriorityOption } from "../types/requests.types";

export const priorityOptions: PriorityOption[] = [
  {
    id: 1,
    value: 1,
    title: "Emergency",
    color: "red",
  },
  {
    id: 2,
    value: 2,
    title: "High",
    color: "orange",
  },
  {
    id: 3,
    value: 3,
    title: "Medium",
    color: "yellow",
  },
  {
    id: 4,
    value: 4,
    title: "Low",
    color: "green",
  },
];
export const workOrderTypes = [
  { label: "Maintenance", value: "1" },
  { label: "Cleaning", value: "2" },
  { label: "Pest Control", value: "3" },
  { label: "Landscape", value: "4" },
  { label: "Security", value: "5" },
  { label: "Transportation", value: "6" },
];

export const maintenanceCategories = [
  { label: "CIVIL", value: "1" },
  { label: "Electrical", value: "2" },
  { label: "Mechanical", value: "3" },
  { label: "Plumbing", value: "4" },
  { label: "Fire Fighting", value: "5" },
  { label: "Fire Alarm", value: "6" },
  { label: "HVAC", value: "7" },
];

export const getPriorityColor: Record<number, string> = {
  1: "red",
  2: "orange",
  3: "yellow",
  4: "green",
};

export const getStatusColor: Record<number, string> = {
  1: "green",
  2: "blue",
  3: "orange",
  4: "gray",
  5: "yellow",
  6: "purple",
  7: "pink",
  8: "red",
};

export const workOrderTypesMap: Record<number, string> = {
  1: "Maintenance",
  2: "Cleaning",
  3: "Pest Control",
  4: "Landscape",
  5: "Security",
  6: "Transportation",
};

export const filterButtons = [
  { label: "pending_assignment", value: 1, path: "pending_assignment" },
  { label: "open_requests", value: 2, path: "open_requests" },
  { label: "inprogress", value: 4, path: "inprogress" },
  { label: "pending_review", value: 6, path: "pending_review" },
  { label: "reassigned", value: 7, path: "reassigned" },
  { label: "on_hold", value: 5, path: "on_hold" },
  { label: "closed", value: 8, path: "closed" },
  { label: "overdue", value: 9, path: "overdue" },
];
