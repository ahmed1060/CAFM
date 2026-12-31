import type { TFunction } from "i18next";
import { formatDateTime } from "@/core/utils/dateTime";
import type { ActivityChange, ActivityLine } from "./types";

/** Who did it: a person, or the system with the name of its job (decision A6). */
export function performer(line: ActivityLine, t: TFunction): string {
  if (!line.performed_by.is_system) {
    return line.performed_by.name || line.performed_by.email || `#${line.performed_by.id}`;
  }
  const source = line.metadata?.source;
  return typeof source === "string" ? `${t("system")} (${source})` : t("system");
}

export function siteName(line: ActivityLine, language: string): string | null {
  const name = line.site_name;
  if (!name || typeof name === "string") return name;
  return (language === "ar" ? name.ar : name.en) || name.en || name.ar || null;
}

/** The permissions on a line by the names the Roles page gives them ("Users: View list"), not "users.view_list". */
export function permissionsInWords(line: ActivityLine, tRoles: TFunction<"roles">): ActivityLine {
  const inWords = (value: ActivityChange["from"]) =>
    Array.isArray(value)
      ? value.map((name) => {
          const group = name.split(".")[0];
          const heading = tRoles(`permission_groups.${group}`, { defaultValue: group });
          return group === name ? heading : `${heading}: ${tRoles(`permission_names.${name}`, { defaultValue: name })}`;
        })
      : value;
  const changes = line.changes.map((change) =>
    change.field === "permissions" ? { ...change, from: inWords(change.from), to: inWords(change.to) } : change,
  );
  return { ...line, changes };
}

/** One short sentence for the list: "Priority: Low → High". The arrow points the way the language is read. */
export function summary(line: ActivityLine, more: (count: number) => string): string {
  const [first, ...rest] = line.changes;
  if (!first) return "";
  const text = (value: string | string[] | null) => (Array.isArray(value) ? value.join(", ") : value && formatDateTime(value)) || "—";
  const isNew = line.changes.every((change) => change.from === null);
  const arrow = /\p{Script=Arabic}/u.test(first.label) ? "←" : "→";
  const change = `${first.label}: ${isNew ? "" : `${text(first.from)} ${arrow} `}${text(first.to)}`;
  return rest.length ? `${change} ${more(rest.length)}` : change;
}
