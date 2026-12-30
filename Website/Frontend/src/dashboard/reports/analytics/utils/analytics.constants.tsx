import { LuClock, LuTarget, LuCircleCheck } from "react-icons/lu";
import { TbAlertCircle } from "react-icons/tb";

/** How each card of the overview looks; the numbers and names come from the page. */
export const analyticsStats = [
  { mainColor: "blue", icon: LuTarget, valueSign: "" },
  { mainColor: "green", icon: LuCircleCheck, valueSign: "%" },
  { mainColor: "purple", icon: LuClock, valueSign: "min" },
  { mainColor: "orange", icon: TbAlertCircle, valueSign: "%" },
];
