import type { PriorityOption } from "../types/requests.types";
import { labelled } from "@/core/utils/enumLabels";

export const priorityOptions: PriorityOption[] = labelled("work_order_priority", [
  { value: 1, title: "Emergency", color: "red" },
  { value: 2, title: "High", color: "orange" },
  { value: 3, title: "Medium", color: "yellow" },
  { value: 4, title: "Low", color: "green" },
], "title");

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
