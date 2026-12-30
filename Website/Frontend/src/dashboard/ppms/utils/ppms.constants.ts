import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import type { IconType } from "react-icons";
import {
  LuCircleAlert,
  LuCircleCheck,
  LuCircleDot,
  LuCircleUser,
  LuClock,
  LuUserPlus,
} from "react-icons/lu";
import { labelled } from "@/core/utils/enumLabels";

export const ppmsStatusOptions: (BaseSelectOptionsType & { color: string })[] =
  labelled("ppm_plan_status", [
    { label: "Active", value: 1, color: "green" },
    { label: "Paused", value: 2, color: "yellow" },
    { label: "Completed", value: 3, color: "blue" },
    { label: "Draft", value: 4, color: "gray" },
  ]);

// A PPM isn't filtered by Responding, Pending Review or Reassigned: left out on purpose.
export const ppmsOverviewStatusOptions: (BaseSelectOptionsType & {
  color: string;
})[] = labelled("work_order_status", [
  { label: "Pending Assignment", value: 1, color: "cyan" },
  { label: "Assigned", value: 2, color: "blue" },
  { label: "In Progress", value: 4, color: "orange" },
  { label: "On Hold", value: 5, color: "purple" },
  { label: "Closed", value: 8, color: "green" },
  { label: "Overdue", value: 9, color: "red" },
], "label", { leaveOut: [3, 6, 7] });

export const ppmsFrequencyOptions: BaseSelectOptionsType[] = labelled("frequency", [
  { label: "Daily", value: 1 },
  { label: "Weekly", value: 2 },
  { label: "Monthly", value: 3 },
  { label: "Quarterly", value: 4 },
  { label: "Yearly", value: 5 },
]);

export const progressChangeValues = [
  { value: 100, color: "green" },
  { value: 90, color: "blue" },
  { value: 50, color: "orange" },
  { value: 0, color: "red" },
];
export const listBoxVariant = [
  { status: "required", bg: "blue", borderColor: "blue" },
  { status: "optional", bg: "gray", borderColor: "gray" },
  { status: "completed", bg: "green", borderColor: "green" },
];

export const ppmStatus: {
  status: string;
  value: number;
  color: string;
  icon: IconType;
}[] = labelled("work_order_status", [
  { status: "Pending Assignment", value: 1, color: "cyan", icon: LuCircleDot },
  { status: "Assigned", value: 2, color: "orange", icon: LuUserPlus },
  { status: "Responding", value: 3, color: "teal", icon: LuClock },
  { status: "In Progress", value: 4, color: "blue", icon: LuCircleAlert },
  { status: "On Hold", value: 5, color: "purple", icon: LuClock },
  { status: "Pending Review", value: 6, color: "yellow", icon: LuCircleAlert },
  { status: "Reassigned", value: 7, color: "pink", icon: LuCircleUser },
  { status: "Closed", value: 8, color: "green", icon: LuCircleCheck },
  { status: "Overdue", value: 9, color: "red", icon: LuClock },
], "status", { extra: { icon: LuCircleDot } });

export const ppmFrequency = labelled("frequency", [
  { label: "Daily", value: 1, color: "green" },
  { label: "Weekly", value: 2, color: "blue" },
  { label: "Monthly", value: 3, color: "yellow" },
  { label: "Quarterly", value: 4, color: "orange" },
  { label: "Yearly", value: 5, color: "red" },
]);
