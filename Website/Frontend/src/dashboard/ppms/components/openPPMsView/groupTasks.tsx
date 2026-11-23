import type { WorkOrderTasksType } from "../../types/ppms.types";

export type Lang = "en" | "ar";

export type TaskGroupView = {
  id: string;
  name: string;
  order: number;
  items: WorkOrderTasksType[];
};

type Localized = string | { en?: string; ar?: string } | null | undefined;

export const getLocalizedText = (value: Localized, lang: Lang): string =>
  typeof value === "object" && value
    ? value[lang] || value.en || value.ar || ""
    : (value ?? "");

const getTaskGroupId = (task: WorkOrderTasksType): string | null => {
  const id = task.task_group_id ?? task.task_group?.id;
  return id != null ? String(id) : null;
};

type BuildArgs = {
  taskGroups?: any[]; // ppmDetails.task_groups
  tasks?: WorkOrderTasksType[]; // flat task list
  lang: Lang;
  groupLabel: string; // t("tasks.task_group")
  ungroupedLabel: string; // t("tasks.ungrouped_tasks")
};

export function buildTaskGroups({
  taskGroups = [],
  tasks = [],
  lang,
  groupLabel,
  ungroupedLabel,
}: BuildArgs): TaskGroupView[] {
  const groups = new Map<string, TaskGroupView>();
  const ungrouped: WorkOrderTasksType[] = [];

  // 1. Groups defined on the PPM (tasks may be embedded)
  taskGroups.forEach((grp, idx) => {
    const id = String(grp.id ?? `grp_${idx}`);
    const order = grp.order ?? idx;
    groups.set(id, {
      id,
      order,
      name: getLocalizedText(grp.name, lang) || `${groupLabel} #${order + 1}`,
      items: [...(grp.tasks ?? grp.maintenance_tasks ?? [])],
    });
  });

  // 2. If no embedded tasks, distribute the flat task list
  const hasEmbeddedTasks = [...groups.values()].some((g) => g.items.length);

  if (!hasEmbeddedTasks) {
    tasks.forEach((task) => {
      const gid = getTaskGroupId(task);
      if (!gid) return ungrouped.push(task);

      if (!groups.has(gid)) {
        const order = task.task_group?.order ?? 999;
        groups.set(gid, {
          id: gid,
          order,
          name:
            getLocalizedText(task.task_group?.name, lang) ||
            `${groupLabel} #${gid}`,
          items: [],
        });
      }
      groups.get(gid)!.items.push(task);
    });
  }

  const result = [...groups.values()].sort((a, b) => a.order - b.order);

  if (ungrouped.length) {
    result.push({
      id: "ungrouped",
      name: ungroupedLabel,
      order: 999,
      items: ungrouped,
    });
  }

  return result;
}
