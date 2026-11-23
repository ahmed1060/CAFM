import {
  LuClock,
  LuTrendingUp,
  LuTrendingDown,
  LuTarget,
  LuCircleCheck,
} from "react-icons/lu";
import { TbAlertCircle } from "react-icons/tb";
import type { PriorityTypes } from "../types/analytics.types";

export const analyticsStats = [
  {
    mainColor: "blue",
    icon: LuTarget,
    value: 2456,
    valueSign: "",
    description: "Total Requests",
    period: "vs last period",
    trendIcon: LuTrendingUp,
    trendValue: "+12.5",
    trendSign: "%",
  },
  {
    mainColor: "green",
    icon: LuCircleCheck,
    value: 94.2,
    valueSign: "%",
    description: "Completion Rate",
    period: "vs last period",
    trendIcon: LuTrendingUp,
    trendValue: "+3.1",
    trendSign: "%",
  },
  {
    mainColor: "purple",
    icon: LuClock,
    value: 14,
    valueSign: "min",
    description: "Avg Response Time",
    period: "vs last period",
    trendIcon: LuTrendingDown,
    trendValue: "-2",
    trendSign: "%",
  },
  {
    mainColor: "orange",
    icon: TbAlertCircle,
    value: 91.8,
    valueSign: "%",
    description: "SLA Compliance",
    period: "vs last period",
    trendIcon: LuTrendingUp,
    trendValue: "+1.2",
    trendSign: "%",
  },
];
export const PriorityData: PriorityTypes[] = [
  { name: "Emergency", value: 12, color: "yellow.solid" },
  { name: "High", value: 28, color: "orange.solid" },
  { name: "Medium", value: 42, color: "red.solid" },
  { name: "Low", value: 18, color: "green.solid" },
];

export const siteComparisonData = [
  { site: "New Cairo", requests: 455, completed: 440 },
  { site: "6th October", requests: 430, completed: 325 },
  { site: "Sheikh Zayed", requests: 320, completed: 315 },
  { site: "NAC", requests: 330, completed: 335 },
  { site: "Alexandria", requests: 385, completed: 362 },
  { site: "Giza", requests: 340, completed: 325 },
];
export const resolutionTimeData = [
  { sign: "min", value: 8, average: `1-3 min` },
  { sign: "min", value: 4, average: `4-6 min` },
  { sign: "h", value: 7, average: `7-9 h` },
  { sign: "h", value: 10, average: `10-12 h` },
  { sign: "h", value: 13, average: `13-15 h` },
  { sign: "+h", value: 16, average: `16-18 h` },
];
export const usersRoles = [
  {
    label: "Site manager view",
    value: "site_manager",
  },
  {
    label: "Supervisor view",
    value: "supervisor",
  },
  {
    label: "Technician view",
    value: "technician",
  },
  {
    label: "Client user view",
    value: "client_user",
  },
];
