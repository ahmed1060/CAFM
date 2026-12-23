// Rules of the work order parts picker, kept apart from the panel so they can be tested.
/** The unit the form takes when a part is picked: the part's own, else the default (never the last part's). */
export const unitForPickedPart = (part: { unit?: string | null } | null | undefined): string => part?.unit || "pcs";

/**
 * What the picker says when it has nothing to show: "no_list" when the machine has no parts list
 * (only when nothing is searched), "no_match" when a search found nothing, else nothing.
 */
export const pickerNotice = (search: string, shown: number, hasMachine: boolean): "no_list" | "no_machine" | "no_match" | null =>
  shown > 0 ? null : search !== "" ? "no_match" : hasMachine ? "no_list" : "no_machine";
