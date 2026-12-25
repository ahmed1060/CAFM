import {
  LuFileText,
  LuTrendingDown,
  LuTrendingUp,
  LuFolderOpen,
} from "react-icons/lu";
import { MdOutlineCheckCircle } from "react-icons/md";
import { AiOutlineCloseCircle } from "react-icons/ai";

export const cardContent = [
  {
    bGLayer: 900,
    bgColor: "brand.700",
    title: "Open PPMS",
    subtitle: "Pending PPM Tasks",
    trend: "+12 vs last month",
    value: 145,
    mainIcon: <LuFileText />,
    trendIcon: <LuTrendingUp />,
  },
  {
    bGLayer: 900,
    bgColor: "orange.600",
    title: "Open Corrective",
    subtitle: "Pending Requests",
    trend: "-8 vs last month",
    value: 89,
    mainIcon: <LuFolderOpen />,
    trendIcon: <LuTrendingDown />,
  },
  {
    bGLayer: 900,
    bgColor: "green.600",
    title: "Completed",
    subtitle: "This Month",
    trend: "+156 vs last month",
    value: 1287,
    mainIcon: <MdOutlineCheckCircle />,
    trendIcon: <LuTrendingUp />,
  },
  {
    bGLayer: 900,
    bgColor: "red.600",
    title: "SLA Breaches",
    subtitle: "Requires Attention",
    trend: "+5 vs last month",
    value: 31,
    mainIcon: <AiOutlineCloseCircle />,
    trendIcon: <LuTrendingUp />,
  },

  {
    bGLayer: 60,
    bgColor: "blue.600",
    title: "Active Assets",
    subtitle: "Total Assets",
    trend: "+23 vs last month",
    value: 2458,

    mainIcon: <LuTrendingUp />,
    trendIcon: <LuTrendingUp />,
  },

  {
    bGLayer: 156,
    bgColor: "purple.600",
    title: "Active Users",
    subtitle: "Platform Users",
    trend: "+8 vs last month",
    value: 156,
    mainIcon: <LuTrendingUp />,
    trendIcon: <LuTrendingUp />,
  },
];

export const LineChartData = [
  { month: "Jan", actual: 87, target: 90 },
  { month: "Feb", actual: 88, target: 90 },
  { month: "Mar", actual: 92, target: 90 },
  { month: "Apr", actual: 88, target: 90 },
  { month: "May", actual: 91, target: 90 },
  { month: "Jun", actual: 94, target: 90 },
  { month: "Jul", actual: 93, target: 90 },
  { month: "Aug", actual: 95, target: 90 },
  { month: "Sep", actual: 92, target: 90 },
  { month: "Oct", actual: 96, target: 90 },
  { month: "Nov", actual: 94, target: 90 },
  { month: "Dec", actual: 97, target: 90 },
];
type SourceType = {
  name: string;
  value: number;
  color: string;
};
export const SourceData: SourceType[] = [
  { name: "mac", value: 600, color: "green.solid" },
  { name: "windows", value: 400, color: "blue.solid" },
];
export const UrgencyData: SourceType[] = [
  { name: "windows", value: 25, color: "yellow.solid" },
  { name: "windows", value: 35, color: "orange.solid" },
  { name: "windows", value: 15, color: "red.solid" },
  { name: "windows", value: 25, color: "green.solid" },
];
