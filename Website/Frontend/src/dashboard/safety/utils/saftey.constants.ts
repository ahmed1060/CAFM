export const severityMap: Record<number, { name: string; color: string }> = {
  1: { name: "minor", color: "yellow" },
  2: { name: "moderate", color: "orange" },
  3: { name: "serious", color: "red" },
  4: { name: "critical", color: "purple" },
};

export const statusMap: Record<number, { name: string; color: string }> = {
  1: { name: "reported", color: "gray" },
  2: { name: "investigating", color: "orange" },
  3: { name: "resolved", color: "green" },
  4: { name: "closed", color: "blue" },
};

export const classificationMap: Record<
  number,
  { name: string; color: string }
> = {
  1: { name: "personnel", color: "blue" },
  2: { name: "equipment_asset", color: "orange" },
  3: { name: "environment", color: "green" },
  4: { name: "process_deviation", color: "red" },
  5: { name: "property_damage", color: "teal" },
  6: { name: "security", color: "purple" },
  7: { name: "near_miss", color: "yellow" },
};

export const safetyCategoryOptions = [
  { value: 1, label: "pre_work", color: "blue" },
  { value: 2, label: "active_work", color: "green" },
  { value: 3, label: "post_work", color: "orange" },
  { value: 4, label: "equipment_tools", color: "red" },
  { value: 5, label: "safety_isolation", color: "purple" },
  { value: 6, label: "emergency", color: "yellow" },
];

/** CLS-07: what kind of work a permit covers (WorkPermitWorkTypeEnum on the server). */
export const permitTypeOptions = [
  { value: 1, label: "hot_work" },
  { value: 2, label: "confined_space_entry" },
  { value: 3, label: "working_at_heights" },
  { value: 4, label: "electrical_work" },
  { value: 5, label: "excavation" },
  { value: 6, label: "chemical_handling" },
  { value: 7, label: "heavy_lifting" },
  { value: 8, label: "general_maintenance" },
];
