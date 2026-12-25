import { labelled } from "@/core/utils/enumLabels";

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

/**
 * The incident types and the classification each one carries (CLS-05, IC-12), as on the server's
 * IncidentTypeEnum. "Other" carries none, so whoever reports it chooses one.
 */
export const incidentTypeClassification: Record<string, number | null> = {
  Slip: 1,
  Injury: 1,
  Accident: 1,
  Hazard: 1,
  "Safety Incident": 1,
  Leak: 2,
  "Equipment Failure": 2,
  Environmental: 3,
  Alarm: 4,
  "Process Deviation": 4,
  Fire: 5,
  "Property Damage": 5,
  Theft: 6,
  Security: 6,
  "Near Miss": 7,
  Other: null,
};

/** The translation key of a type from the list; an old free-text type has none. */
export const incidentTypeKey = (type?: string | null) =>
  type && type in incidentTypeClassification
    ? `incidents.types.${type.toLowerCase().replace(/\s+/g, "_")}`
    : null;

/** The types as options; one that only the server knows is added at the end (CLS-12). */
export const incidentTypeOptions = labelled(
  "incident_type",
  Object.keys(incidentTypeClassification).map((value) => ({ value, label: value })),
);

/** CLS-07: what kind of work a permit covers (WorkPermitWorkTypeEnum on the server). */
export const permitTypeOptions = labelled("work_permit_work_type", [
  { value: 1, label: "Hot Work" },
  { value: 2, label: "Confined Space Entry" },
  { value: 3, label: "Working at Heights" },
  { value: 4, label: "Electrical Work" },
  { value: 5, label: "Excavation" },
  { value: 6, label: "Chemical Handling" },
  { value: 7, label: "Heavy Lifting" },
  { value: 8, label: "General Maintenance" },
]);

export const safetyCategoryOptions = labelled("safety_category", [
  { value: 1, label: "Pre Work", color: "blue" },
  { value: 2, label: "Active Work", color: "green" },
  { value: 3, label: "Post Work", color: "orange" },
  { value: 4, label: "Equipment & Tools", color: "red" },
  { value: 5, label: "Safety Isolation", color: "purple" },
  { value: 6, label: "Emergency", color: "yellow" },
]);

export const incidentSeverityOptions = labelled("incident_severity", [
  { value: "1", label: "Minor" },
  { value: "2", label: "Moderate" },
  { value: "3", label: "Serious" },
  { value: "4", label: "Critical" },
]);

export const incidentStatusOptions = labelled("incident_status", [
  { value: "1", label: "Reported" },
  { value: "2", label: "Investigating" },
  { value: "3", label: "Resolved" },
  { value: "4", label: "Closed" },
]);

export const incidentClassificationOptions = labelled("incident_classification", [
  { value: "1", label: "Personnel" },
  { value: "2", label: "Equipment Asset" },
  { value: "3", label: "Environment" },
  { value: "4", label: "Process Deviation" },
  { value: "5", label: "Property Damage" },
  { value: "6", label: "Security" },
  { value: "7", label: "Near Miss" },
]);
